<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RateLimitService;
use App\Support\AuthOutcome;
use App\Support\ClientIp;
use App\Support\Normalizer;
use App\Support\PasswordRule;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SuccessionService
{
    private const CONFIRMED_KEY = 'succession_confirmed';
    private const STAGED_KEY = 'staged_new_admin';

    public function __construct(
        private RateLimitService $limiter,
        private SessionService $sessions,
        private AuditLogService $audit,
    ) {
    }

    /**
     * Part A: password confirmation (Modal 1).
     */
    public function confirmPassword(User $user, string $password, Request $request): AuthOutcome
    {
        $keys = $this->limiter->keys('succ-pwd', Normalizer::emailHash($user->email), ClientIp::get($request));

        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        return $this->withLock($user, function () use ($user, $password, $keys): AuthOutcome {
            if (! Hash::check($password, $user->password)) {
                $this->limiter->hit($keys);

                return AuthOutcome::WrongPassword;
            }

            $this->limiter->clear($keys);

            $this->sessions->putEncrypted(self::CONFIRMED_KEY, [
                'user_id' => $user->id,
                'expires_at' => now()->addSeconds((int) config('parish.session_window_seconds')),
            ]);
            session()->forget(self::STAGED_KEY);

            return AuthOutcome::Ok;
        });
    }

    /**
     * Part B: staging lang. WALANG isine-save sa database.
     * Ang hindi pasadong data ay nagtatapon ng ValidationException (pagkatapos mag-hit ng limiter).
     */
    public function stageNewAdmin(User $user, array $data, Request $request): AuthOutcome
    {
        // Step 1: window guard.
        if (! $this->hasValidConfirmation()) {
            session()->forget(self::CONFIRMED_KEY);

            return AuthOutcome::Error;
        }

        $keys = $this->limiter->keys('succ-reg', Normalizer::emailHash($user->email), ClientIp::get($request));

        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        return $this->withLock($user, function () use ($user, $data, $keys): AuthOutcome {
            $clean = [
                'firstname' => trim((string) ($data['firstname'] ?? '')),
                'lastname' => trim((string) ($data['lastname'] ?? '')),
                'email' => Normalizer::normalizeEmail((string) ($data['email'] ?? '')),
                'password' => (string) ($data['password'] ?? ''),
            ];

            $validator = Validator::make($clean, [
                'firstname' => ['required', 'string', 'max:200'],
                'lastname' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'string', PasswordRule::make()],
            ]);

            if ($validator->fails()) {
                $this->limiter->hit($keys);

                throw new ValidationException($validator);
            }

            // Step 3: i-hash bago ilagay sa session (hindi plain-text).
            $this->sessions->putEncrypted(self::STAGED_KEY, [
                'user_id' => $user->id,
                'firstname' => $clean['firstname'],
                'lastname' => $clean['lastname'],
                'email' => $clean['email'],
                'password_hash' => Hash::make($clean['password']),
                'expires_at' => now()->addSeconds((int) config('parish.session_window_seconds')),
            ]);
            session()->forget(self::CONFIRMED_KEY);

            return AuthOutcome::Ok;
        });
    }

    /**
     * Part C: agreement at commit.
     * ValidationFailed = walang valid na staged_new_admin (window guard o duplicate click).
     */
    public function commit(User $user, Request $request): AuthOutcome
    {
        // Step 1: window guard.
        if (! $this->hasValidStaged()) {
            session()->forget(self::STAGED_KEY);

            return AuthOutcome::ValidationFailed;
        }

        return $this->withLock($user, function () use ($user, $request): AuthOutcome {
            // Step 2: pull sa loob ng lock (anti duplicate submission).
            $staged = $this->sessions->getEncrypted(self::STAGED_KEY);
            session()->forget(self::STAGED_KEY);

            if ($staged === null
                || (int) ($staged['user_id'] ?? 0) !== $user->id
                || ! isset($staged['firstname'], $staged['lastname'], $staged['email'], $staged['password_hash'])) {
                return AuthOutcome::ValidationFailed;
            }

            // Step 3: commit. null = success; string = dahilan ng pagtanggi.
            try {
                $failure = DB::transaction(function () use ($user, $staged, $request): ?string {
                    $acting = User::lockForUpdate()->find($user->id);

                    if ($acting === null || ! $acting->isActiveAndVerified()) {
                        return 'acting_admin_ineligible';
                    }

                    $email = Normalizer::normalizeEmail((string) $staged['email']);

                    if (User::where('email', $email)->exists()) {
                        return 'staged_email_taken';
                    }

                    User::create([
                        'firstname' => $staged['firstname'],
                        'lastname' => $staged['lastname'],
                        'email' => $email,
                        'password' => $staged['password_hash'], // hashed na; hindi nire-rehash ng cast
                        'status' => User::STATUS_PENDING,
                        'email_verified_at' => null,
                    ]);

                    $acting->update(['status' => User::STATUS_FORMER]);

                    $this->audit->log($acting, 'admin succession', 'users', $request);

                    return null;
                });
            } catch (QueryException $e) {
                $this->logQueryFailure($e, $user->id);

                return AuthOutcome::Error;
            }

            if ($failure !== null) {
                Log::warning('Admin succession rejected.', ['user_id' => $user->id, 'reason' => $failure]);

                return AuthOutcome::Error;
            }

            // Step 4: pagkatapos ng commit.
            $this->sessions->wipeUserSessions($user->id);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Auth::guard('web')->logout();

            return AuthOutcome::Ok;
        });
    }

    /**
     * Part D: cancel.
     */
    public function cancel(): void
    {
        session()->forget([self::CONFIRMED_KEY, self::STAGED_KEY]);
    }

    public function hasValidConfirmation(): bool
    {
        $data = $this->sessions->getEncrypted(self::CONFIRMED_KEY);

        return $data !== null && (int) ($data['user_id'] ?? 0) === (int) Auth::id();
    }

    public function hasValidStaged(): bool
    {
        $data = $this->sessions->getEncrypted(self::STAGED_KEY);

        return $data !== null && (int) ($data['user_id'] ?? 0) === (int) Auth::id();
    }

    /**
     * HUWAG i-log ang $e->getMessage(): kasama roon ang SQL at bindings (email, password hash).
     * Ang 1062 (duplicate entry) ay may email sa driver message, kaya itinatago.
     */
    private function logQueryFailure(QueryException $e, int $user_id): void
    {
        $driver_code = (int) ($e->errorInfo[1] ?? 0);

        Log::error('Admin succession query failed.', [
            'user_id' => $user_id,
            'sql_state' => $e->errorInfo[0] ?? null,
            'driver_code' => $driver_code,
            'driver_message' => $driver_code === 1062
                ? 'Duplicate entry (value hidden).'
                : ($e->errorInfo[2] ?? null),
        ]);
    }

    private function withLock(User $user, Closure $callback): AuthOutcome
    {
        try {
            return Cache::lock("admin-succession:{$user->id}", (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), $callback);
        } catch (LockTimeoutException) {
            Log::warning('Admin succession lock timeout.', ['user_id' => $user->id]);

            return AuthOutcome::Error;
        }
    }
}
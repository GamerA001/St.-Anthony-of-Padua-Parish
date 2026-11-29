<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RateLimitService;
use App\Support\AuthOutcome;
use App\Support\ClientIp;
use App\Support\PasswordRule;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    private const HANDOVER_KEY = 'password_reset_handover';

    public function __construct(
        private RateLimitService $limiter,
        private SessionService $sessions,
        private AuditLogService $audit,
    ) {
    }

    public function setHandover(User $user, string $email_hash): void
    {
        $this->sessions->putEncrypted(self::HANDOVER_KEY, [
            'user_id' => $user->id,
            'purpose' => 'password_reset',
            'email_hash' => $email_hash,
            'expires_at' => now()->addSeconds((int) config('parish.session_window_seconds')),
        ]);
    }

    public function getHandover(): ?array
    {
        $handover = $this->sessions->getEncrypted(self::HANDOVER_KEY);

        if ($handover === null
            || ($handover['purpose'] ?? null) !== 'password_reset'
            || ! isset($handover['user_id'], $handover['email_hash'])) {
            return null;
        }

        return $handover;
    }

    public function forgetHandover(): void
    {
        session()->forget(self::HANDOVER_KEY);
    }

    /**
     * Flow 4 Part B Steps 2 hanggang 5. Ang hindi pasadong password ay nagtatapon ng
     * ValidationException (pagkatapos mag-hit ng limiter), kaya redirect na may errors.
     */
    public function resetPassword(string $password, string $password_confirmation, Request $request): AuthOutcome
    {
        $handover = $this->getHandover();

        if ($handover === null) {
            return AuthOutcome::Error;
        }

        $user_id = (int) $handover['user_id'];
        $email_hash = (string) $handover['email_hash'];
        $keys = $this->limiter->keys('pwd-reset', $email_hash, ClientIp::get($request));

        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        try {
            return Cache::lock("pwd-rst:{$user_id}", (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), function () use (
                    $password, $password_confirmation, $user_id, $keys, $request
                ): AuthOutcome {
                    $validator = Validator::make(
                        ['password' => $password, 'password_confirmation' => $password_confirmation],
                        ['password' => ['required', 'string', PasswordRule::make(), 'confirmed']]
                    );

                    if ($validator->fails()) {
                        $this->limiter->hit($keys);

                        throw new ValidationException($validator);
                    }

                    $updated = DB::transaction(function () use ($user_id, $password, $request): bool {
                        $user = User::lockForUpdate()->find($user_id);

                        if ($user === null || ! $user->isActiveAndVerified()) {
                            return false;
                        }

                        $user->password = Hash::make($password);
                        $user->save();

                        $this->sessions->wipeUserSessions($user->id);
                        $this->audit->log($user, 'password reset', 'users', $request);

                        return true;
                    });

                    $this->forgetHandover();

                    if (! $updated) {
                        return AuthOutcome::Error;
                    }

                    $this->limiter->clear($keys);

                    return AuthOutcome::Ok;
                });
        } catch (LockTimeoutException) {
            return AuthOutcome::Error;
        }
    }
}
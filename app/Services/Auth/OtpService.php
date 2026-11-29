<?php

namespace App\Services\Auth;

use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\RateLimitService;
use App\Support\AuthOutcome;
use App\Support\ClientIp;
use App\Support\Normalizer;
use Closure;
use DomainException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OtpService
{
    public const PURPOSE_EMAIL_VERIFICATION = 'email_verification';
    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    private const PURPOSES = [self::PURPOSE_EMAIL_VERIFICATION, self::PURPOSE_PASSWORD_RESET];

    public function __construct(
        private RateLimitService $limiter,
        private SessionService $sessions,
        private EmailVerificationService $email_verification,
        private PasswordResetService $password_reset,
    ) {
    }

    /**
     * Flow 1 (initial request).
     */
    public function requestOtp(
        string $purpose,
        string $email,
        Request $request,
        ?User $auth_user = null,
        ?string $new_email = null
    ): AuthOutcome {
        if (! in_array($purpose, self::PURPOSES, true)) {
            return AuthOutcome::Error;
        }

        $email = Normalizer::normalizeEmail($email);
        $email_hash = Normalizer::emailHash($email);

        return $this->issue(
            $purpose,
            $email_hash,
            $request,
            false,
            $auth_user,
            $new_email,
            fn (): ?User => User::where('email', $email)->first()
        );
    }

    /**
     * Flow 1 (resend). Lahat ng kailangan ay galing sa encrypted otp_session.
     */
    public function resendOtp(Request $request): AuthOutcome
    {
        $session = $this->sessions->getEncrypted('otp_session');

        if ($session === null
            || ! in_array($session['purpose'] ?? null, self::PURPOSES, true)
            || ! isset($session['email_hash'])) {
            return AuthOutcome::Error;
        }

        $user_id = $session['user_id'] ?? null;
        $new_email = (isset($session['new_email']) && is_string($session['new_email']))
            ? $session['new_email']
            : null;

        return $this->issue(
            $session['purpose'],
            (string) $session['email_hash'],
            $request,
            true,
            $request->user(),
            $new_email,
            fn (): ?User => $user_id === null ? null : User::find($user_id)
        );
    }

    /**
     * Flow 2 Steps 1 hanggang 3. Ang Guards A at B ay nasa OtpController.
     * Sakop na ngayon ang change-email path (Flow 3 Path B).
     */
    public function verifyOtp(string $code, Request $request): AuthOutcome
    {
        $session = $this->sessions->getEncrypted('otp_session');

        if ($session === null
            || ! in_array($session['purpose'] ?? null, self::PURPOSES, true)
            || ! isset($session['email_hash'])) {
            return AuthOutcome::Error;
        }

        $purpose = (string) $session['purpose'];
        $email_hash = (string) $session['email_hash'];
        $keys = $this->limiter->keys('otp-verify', $email_hash, ClientIp::get($request));

        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        if (preg_match('/^\d{6}$/', $code) !== 1) {
            $this->limiter->hit($keys);

            return AuthOutcome::OtpInvalid;
        }

        // Decoy: walang database query.
        if (($session['is_decoy'] ?? false) === true) {
            $this->limiter->hit($keys);

            return AuthOutcome::OtpInvalid;
        }

        // Change-email path: may new_email sa otp_session.
        $new_email = (isset($session['new_email']) && is_string($session['new_email']) && $session['new_email'] !== '')
            ? $session['new_email']
            : null;

        $user_id = (int) $session['user_id'];
        $otp_id = (int) $session['otp_id'];

        try {
            return Cache::lock("otp-ver:{$user_id}", (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), function () use (
                    $code, $purpose, $email_hash, $keys, $user_id, $otp_id, $new_email, $request
                ): AuthOutcome {
                    $otp = OtpCode::query()
                        ->where('id', $otp_id)
                        ->where('user_id', $user_id)
                        ->where('purpose', $purpose) // strict purpose binding
                        ->where('is_used', false)
                        ->where('expires_at', '>', now())
                        ->first();

                    if ($otp === null) {
                        OtpCode::where('id', $otp_id)
                            ->where('user_id', $user_id)
                            ->where('expires_at', '<=', now())
                            ->delete();

                        $this->limiter->hit($keys);

                        return AuthOutcome::OtpInvalid;
                    }

                    if (! Hash::check($code, $otp->code_hash)) {
                        $otp->increment('attempts');
                        $this->limiter->hit($keys);

                        return AuthOutcome::OtpInvalid;
                    }

                    // Step 3: consume.
                    try {
                        $user = DB::transaction(function () use ($user_id, $purpose, $otp, $new_email, $request): ?User {
                            $user = User::lockForUpdate()->find($user_id);

                            if ($user === null || ! $this->isEligible($purpose, $user, $new_email !== null)) {
                                return null;
                            }

                            $otp->delete(); // strict single-use

                            if ($purpose === self::PURPOSE_EMAIL_VERIFICATION) {
                                if ($new_email !== null) {
                                    $this->email_verification->completeChangeEmail($user, $new_email, $request);
                                } else {
                                    $this->email_verification->completeForcedVerification($user, $request);
                                }
                            }

                            return $user;
                        });
                    } catch (DomainException|QueryException) {
                        return AuthOutcome::Error;
                    }

                    if ($user === null) {
                        return AuthOutcome::OtpInvalid;
                    }

                    if ($purpose === self::PURPOSE_PASSWORD_RESET) {
                        $this->password_reset->setHandover($user, $email_hash);
                    }

                    session()->forget('otp_session');
                    $this->limiter->clear($keys);
                    $this->limiter->resetLadder($keys);

                    return AuthOutcome::Ok;
                });
        } catch (LockTimeoutException) {
            return AuthOutcome::Error;
        }
    }

    public function isEligible(string $purpose, ?User $user, bool $is_change_email = false): bool
    {
        if ($user === null) {
            return false;
        }

        return match ($purpose) {
            self::PURPOSE_EMAIL_VERIFICATION => $is_change_email
                ? $user->status === User::STATUS_ACTIVE && $user->email_verified_at !== null
                : in_array($user->status, [User::STATUS_PENDING, User::STATUS_ACTIVE], true)
                    && $user->email_verified_at === null,
            self::PURPOSE_PASSWORD_RESET => $user->isActiveAndVerified(),
            default => false,
        };
    }

    public function generateCode(): string
    {
        return (string) random_int(100000, 999999);
    }

    /**
     * Synchronous. false kapag nag-fail ang SMTP. Hindi nilo-log ang code.
     */
    public function sendOtpMail(string $to_email, string $code, string $purpose): bool
    {
        try {
            Mail::to($to_email)->send(new OtpMail($code, $purpose));

            return true;
        } catch (Throwable $e) {
            Log::warning('OTP mail failed to send.', ['exception' => $e::class]);

            return false;
        }
    }

    public function makeDecoySession(string $purpose, string $email_hash): void
    {
        $this->sessions->putEncrypted('otp_session', [
            'user_id' => null,
            'otp_id' => null,
            'purpose' => $purpose,
            'email_hash' => $email_hash,
            'new_email' => null,
            'expires_at' => now()->addSeconds((int) config('parish.session_window_seconds')),
            'is_decoy' => true,
        ]);

        $this->startCooldown($email_hash);
    }

    public function cooldownActive(string $email_hash): bool
    {
        return Cache::has("otp-cooldown:{$email_hash}");
    }

    public function startCooldown(string $email_hash): void
    {
        Cache::put("otp-cooldown:{$email_hash}", true, (int) config('parish.otp_cooldown_seconds'));
    }

    /**
     * Flow 1 Steps 1 hanggang 4 (shared ng initial at resend).
     */
    private function issue(
        string $purpose,
        string $email_hash,
        Request $request,
        bool $is_resend,
        ?User $auth_user,
        ?string $new_email,
        Closure $find_user
    ): AuthOutcome {
        $keys = $this->limiter->keys('otp-request', $email_hash, ClientIp::get($request));

        // Check 1: resend cooldown (hindi nag-i-increment ng counter).
        if ($is_resend && $this->cooldownActive($email_hash)) {
            return AuthOutcome::Cooldown;
        }

        // Check 2: 3-layer limiter.
        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        $this->limiter->hit($keys);

        try {
            return Cache::lock("otp-req:{$email_hash}", (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), function () use (
                    $purpose, $email_hash, $auth_user, $new_email, $find_user
                ): AuthOutcome {
                    $user = $find_user();

                    if (! $this->isRequestEligible($purpose, $user, $auth_user, $new_email)) {
                        $this->makeDecoySession($purpose, $email_hash);

                        return AuthOutcome::OtpStarted;
                    }

                    return $this->sendAndStore($user, $purpose, $email_hash, $new_email);
                });
        } catch (LockTimeoutException) {
            return AuthOutcome::Error;
        }
    }

    private function isRequestEligible(string $purpose, ?User $user, ?User $auth_user, ?string $new_email): bool
    {
        $is_change_email = $new_email !== null;

        if ($is_change_email && $purpose !== self::PURPOSE_EMAIL_VERIFICATION) {
            return false;
        }

        if (! $this->isEligible($purpose, $user, $is_change_email)) {
            return false;
        }

        if (! $is_change_email) {
            return true;
        }

        return $auth_user !== null
            && $user !== null
            && $auth_user->is($user)
            && filter_var($new_email, FILTER_VALIDATE_EMAIL) !== false
            && ! User::where('email', Normalizer::normalizeEmail($new_email))
                ->where('id', '!=', $user->id)
                ->exists();
    }

    private function sendAndStore(User $user, string $purpose, string $email_hash, ?string $new_email): AuthOutcome
    {
        $code = $this->generateCode();
        $target = $new_email !== null ? Normalizer::normalizeEmail($new_email) : $user->email;

        if (! $this->sendOtpMail($target, $code, $purpose)) {
            // Walang gagalawin: mananatili ang lumang valid OTP at otp_session.
            return AuthOutcome::SmtpFailed;
        }

        $otp = DB::transaction(function () use ($user, $purpose, $code): OtpCode {
            OtpCode::where('user_id', $user->id)->where('purpose', $purpose)->delete();

            return OtpCode::create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addSeconds((int) config('parish.otp_ttl_seconds')),
                'is_used' => false,
            ]);
        });

        $this->sessions->putEncrypted('otp_session', [
            'user_id' => $user->id,
            'otp_id' => $otp->id,
            'purpose' => $purpose,
            'email_hash' => $email_hash,
            'new_email' => $new_email !== null ? Normalizer::normalizeEmail($new_email) : null,
            'expires_at' => now()->addSeconds((int) config('parish.session_window_seconds')),
            'is_decoy' => false,
        ]);

        $this->startCooldown($email_hash);

        return AuthOutcome::OtpStarted;
    }
}
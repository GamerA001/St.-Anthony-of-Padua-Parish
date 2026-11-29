<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RateLimitService;
use App\Support\AuthOutcome;
use App\Support\ClientIp;
use App\Support\Normalizer;
use DomainException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class EmailVerificationService
{
    public function __construct(
        private AuditLogService $audit,
        private RateLimitService $limiter,
        private SessionService $sessions,
    ) {
    }

    /**
     * Flow 3 Path B Steps 1 at 2: change email ng naka-login na admin.
     * HINDI ina-update ang users.email hangga't hindi na-verify ang OTP.
     */
    public function startChangeEmail(User $user, string $new_email, string $current_password, Request $request): AuthOutcome
    {
        $keys = $this->limiter->keys('change-email', Normalizer::emailHash($user->email), ClientIp::get($request));

        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        try {
            return Cache::lock("change-email:{$user->id}", (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), function () use (
                    $user, $new_email, $current_password, $keys, $request
                ): AuthOutcome {
                    if (! Hash::check($current_password, $user->password)) {
                        $this->limiter->hit($keys);

                        return AuthOutcome::WrongPassword;
                    }

                    // app() para iwas circular dependency: kailangan ng OtpService ang service na ito.
                    return app(OtpService::class)->requestOtp(
                        OtpService::PURPOSE_EMAIL_VERIFICATION,
                        $user->email,
                        $request,
                        $user,
                        $new_email
                    );
                });
        } catch (LockTimeoutException) {
            return AuthOutcome::Error;
        }
    }

    /**
     * Flow 3 Step 3 (Path A). Tinatawag sa loob ng DB::transaction ng OtpService::verifyOtp.
     */
    public function completeForcedVerification(User $user, Request $request): void
    {
        $user->update([
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        $this->audit->log($user, 'email verified', 'users', $request);
    }

    /**
     * Flow 3 Step 3 (Path B). Tinatawag sa loob ng DB::transaction ng OtpService::verifyOtp.
     * Ang lahat ng posibleng failure ay nauuna sa logout, kaya walang logout kapag nag-rollback.
     *
     * @throws DomainException kapag hindi na unique ang new_email
     */
    public function completeChangeEmail(User $user, string $new_email, Request $request): void
    {
        $new_email = Normalizer::normalizeEmail($new_email);

        if (User::where('email', $new_email)->where('id', '!=', $user->id)->exists()) {
            throw new DomainException('The new email is no longer available.');
        }

        $user->update([
            'email' => $new_email,
            'email_verified_at' => now(),
        ]);

        $this->audit->log($user, 'email verified', 'users', $request);
        $this->audit->log($user, 'change email', 'users', $request);

        $this->sessions->wipeUserSessions($user->id);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::guard('web')->logout();
    }
}
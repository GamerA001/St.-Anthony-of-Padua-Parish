<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RateLimitService;
use App\Support\AuthOutcome;
use App\Support\ClientIp;
use App\Support\Normalizer;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginService
{
    public function __construct(
        private RateLimitService $limiter,
        private SessionService $sessions,
        private AuditLogService $audit,
        private OtpService $otp,
    ) {
    }

    /**
     * Flow 0 Steps 1 hanggang 5.
     */
    public function attempt(string $email, string $password, Request $request): AuthOutcome
    {
        $email = Normalizer::normalizeEmail($email);
        $email_hash = Normalizer::emailHash($email);
        $keys = $this->limiter->keys('login', $email_hash, ClientIp::get($request));

        // Step 1
        if ($this->limiter->isLocked($keys)) {
            return AuthOutcome::Throttled;
        }

        $unverified_user = null;

        try {
            // Step 2
            $outcome = Cache::lock("login:{$email_hash}", (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), function () use (
                    $email, $password, $keys, $request, &$unverified_user
                ): AuthOutcome {
                    $user = User::where('email', $email)->first();

                    // Step 3: iisang response para sa decoy, non-existing, at former.
                    if ($user === null || $user->status === User::STATUS_FORMER) {
                        Hash::check($password, $this->dummyHash());
                        $this->limiter->hit($keys);

                        return AuthOutcome::BadCredentials;
                    }

                    if (! Hash::check($password, $user->password)) {
                        $this->limiter->hit($keys);

                        return AuthOutcome::BadCredentials;
                    }

                    // Step 4: tamang credentials pero unverified (hindi hina-hit ang limiter).
                    if ($user->email_verified_at === null) {
                        $unverified_user = $user;

                        return AuthOutcome::OtpStarted;
                    }

                    // Hindi eligible (hindi active) kahit verified: ituring na ineligible.
                    if (! $user->isActiveAndVerified()) {
                        $this->limiter->hit($keys);

                        return AuthOutcome::BadCredentials;
                    }

                    // Step 5
                    $this->completeLogin($user, $request);

                    return AuthOutcome::Ok;
                });
        } catch (LockTimeoutException) {
            return AuthOutcome::Error;
        }

        // Step 4 (pagkatapos ma-release ang login lock): Flow 1.
        if ($outcome === AuthOutcome::OtpStarted && $unverified_user instanceof User) {
            return $this->otp->requestOtp(
                OtpService::PURPOSE_EMAIL_VERIFICATION,
                $unverified_user->email,
                $request
            );
        }

        return $outcome;
    }

    /**
     * Step 5: successful login ng eligible user.
     */
    public function completeLogin(User $user, Request $request): void
    {
        Auth::guard('web')->login($user, false); // walang remember me
        $request->session()->regenerate();

        // Single Active Session Policy.
        $this->sessions->wipeUserSessions($user->id, $request->session()->getId());

        $keys = $this->limiter->keys(
            'login',
            Normalizer::emailHash($user->email),
            ClientIp::get($request)
        );
        $this->limiter->clear($keys);
        $this->limiter->resetLadder($keys);

        $this->audit->log($user, 'login success', 'users', $request);
    }

    /**
     * Naka-cache ang dummy bcrypt hash para pantay ang response time ng Hash::check.
     */
    private function dummyHash(): string
    {
        return (string) Cache::rememberForever('login_dummy_hash', fn (): string => Hash::make(Str::random(40)));
    }
}
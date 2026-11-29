<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\Auth\OtpService;
use App\Services\Auth\PasswordResetService;
use App\Services\Auth\SessionService;
use App\Support\AuthOutcome;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function __construct(
        private OtpService $otp,
        private PasswordResetService $password_reset,
        private SessionService $sessions,
    ) {
    }

    public function show(): View|RedirectResponse
    {
        $redirect = $this->guard();

        if ($redirect !== null) {
            return $redirect;
        }

        return view('auth.verify_otp');
    }

    public function store(VerifyOtpRequest $request): RedirectResponse
    {
        $redirect = $this->guard();

        if ($redirect !== null) {
            return $redirect;
        }

        // Kunin ang purpose bago ma-forget ang otp_session.
        $purpose = $this->sessions->getEncrypted('otp_session')['purpose'] ?? null;

        $outcome = $this->otp->verifyOtp((string) ($request->validated('code') ?? ''), $request);

        return match ($outcome) {
            AuthOutcome::Ok => $purpose === OtpService::PURPOSE_PASSWORD_RESET
                ? redirect()->route('password.reset')
                : redirect()->route('login')->with(Messages::FLASH_SUCCESS, Messages::VERIFIED),
            AuthOutcome::OtpInvalid => $this->failed(Messages::OTP_INVALID),
            AuthOutcome::Throttled => $this->failed(Messages::THROTTLE),
            default => $this->failed(Messages::ERROR),
        };
    }

    public function resend(Request $request): RedirectResponse
    {
        $redirect = $this->guard();

        if ($redirect !== null) {
            return $redirect;
        }

        $outcome = $this->otp->resendOtp($request);

        return match ($outcome) {
            AuthOutcome::OtpStarted => redirect()->route('verification.otp')
                ->with(Messages::FLASH_SUCCESS, Messages::OTP_SENT),
            AuthOutcome::Cooldown => $this->failed(Messages::COOLDOWN),
            AuthOutcome::Throttled => $this->failed(Messages::THROTTLE),
            AuthOutcome::SmtpFailed => $this->failed(Messages::SMTP_FAIL),
            default => redirect()->route('login')->with(Messages::FLASH_ERROR, Messages::ERROR),
        };
    }

    /**
     * Guard A: may active na handover, ibalik sa /reset-password.
     * Guard B: walang valid na otp_session, ibalik sa /login.
     */
    private function guard(): ?RedirectResponse
    {
        if ($this->password_reset->getHandover() !== null) {
            return redirect()->route('password.reset')
                ->with(Messages::FLASH_ERROR, Messages::ERROR);
        }

        if ($this->sessions->getEncrypted('otp_session') === null) {
            session()->forget('otp_session');

            return redirect()->route('login')
                ->with(Messages::FLASH_ERROR, Messages::ERROR);
        }

        return null;
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('verification.otp')
            ->with(Messages::FLASH_ERROR, $message);
    }
}
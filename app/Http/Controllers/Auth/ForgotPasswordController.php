<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\OtpService;
use App\Support\AuthOutcome;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.forgot_password');
    }

    public function store(ForgotPasswordRequest $request, OtpService $otp): RedirectResponse
    {
        $outcome = $otp->requestOtp(
            OtpService::PURPOSE_PASSWORD_RESET,
            (string) $request->validated('email'),
            $request
        );

        // Eligible man o decoy: pareho ang redirect at message (anti-enumeration).
        return match ($outcome) {
            AuthOutcome::OtpStarted => redirect()->route('verification.otp')
                ->with(Messages::FLASH_SUCCESS, Messages::OTP_SENT),
            AuthOutcome::SmtpFailed => $this->failed($request, Messages::SMTP_FAIL),
            AuthOutcome::Throttled => $this->failed($request, Messages::THROTTLE),
            default => $this->failed($request, Messages::ERROR),
        };
    }

    private function failed(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('password.request')
            ->withInput($request->only('email'))
            ->with(Messages::FLASH_ERROR, $message);
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeEmailRequest;
use App\Services\Auth\EmailVerificationService;
use App\Support\AuthOutcome;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show (Request $request): View
    {
        $open_modal = session('succession_modal');
        $expires_at = session('succession_expires_at');

        return view ('admin.settings', [
            'user' => $request->user(),
            'open_modal' => in_array($open_modal, ['password', 'register', 'agreement'], true) ? $open_modal : null,
            'remaining_seconds' => is_numeric($expires_at)
                ? max(0, (int) $expires_at - now()->getTimestamp())
                : null,
            'succession_error' => session('succession_error'),
        ]);
    }

    public function changeEmail(ChangeEmailRequest $request, EmailVerificationService $email_verification): RedirectResponse
    {
        $outcome = $email_verification->startChangeEmail(
            $request->user(),
            (string) $request->validated('new_email'),
            (string) $request->validated('current_password'),
            $request
        );

        return match ($outcome)
        {
            AuthOutcome::OtpStarted => redirect()->route('verification.otp')
                ->with(Messages::FLASH_SUCCESS, Messages::OTP_SENT),
            AuthOutcome::WrongPassword => $this->failed($request, Messages::WRONG_PASSWORD),
            AuthOutcome::Throttled => $this->failed($request, Messages::THROTTLE),
            AuthOutcome::SmtpFailed => $this->failed($request, Messages::SMTP_FAIL),
            default => $this->failed($request, Messages::ERROR),
        };
    }

    private function failed(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('admin.settings')
            ->withInput($request->only('new_email'))
            ->with(Messages::FLASH_ERROR, $message);
    }
}

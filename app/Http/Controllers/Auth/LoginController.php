<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use App\Support\AuthOutcome;
use App\Support\Messages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login): RedirectResponse
    {
        $outcome = $login->attempt(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            $request
        );

        return match ($outcome) {
            AuthOutcome::Ok => redirect()->route('admin.dashboard')
                ->with(Messages::FLASH_SUCCESS, Messages::LOGIN_OK),
            AuthOutcome::OtpStarted => redirect()->route('verification.otp')
                ->with(Messages::FLASH_SUCCESS, Messages::OTP_SENT),
            AuthOutcome::BadCredentials => $this->failed($request, Messages::BAD_CREDENTIALS),
            AuthOutcome::Throttled => $this->failed($request, Messages::THROTTLE),
            AuthOutcome::SmtpFailed => $this->failed($request, Messages::SMTP_FAIL),
            default => $this->failed($request, Messages::ERROR),
        };
    }

    private function failed(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('login')
            ->withInput($request->only('email'))
            ->with(Messages::FLASH_ERROR, $message);
    }
}
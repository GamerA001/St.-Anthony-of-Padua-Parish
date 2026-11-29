<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use App\Support\AuthOutcome;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ResetPasswordController extends Controller
{
    public function __construct(private PasswordResetService $password_reset)
    {
    }

    public function show(): View|RedirectResponse
    {
        $redirect = $this->guard();

        if ($redirect !== null) {
            return $redirect;
        }

        return view('auth.reset_password');
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $redirect = $this->guard();

        if ($redirect !== null) {
            return $redirect;
        }

        $outcome = $this->password_reset->resetPassword(
            (string) ($request->validated('password') ?? ''),
            (string) ($request->validated('password_confirmation') ?? ''),
            $request
        );

        return match ($outcome) {
            AuthOutcome::Ok => redirect()->route('login')
                ->with(Messages::FLASH_SUCCESS, Messages::RESET_OK),
            AuthOutcome::Throttled => redirect()->route('password.reset')
                ->with(Messages::FLASH_ERROR, Messages::THROTTLE),
            default => redirect()->route('login')
                ->with(Messages::FLASH_ERROR, Messages::ERROR),
        };
    }

    /**
     * Handover guard: walang valid na handover session, redirect /login.
     */
    private function guard(): ?RedirectResponse
    {
        if ($this->password_reset->getHandover() === null) {
            $this->password_reset->forgetHandover();

            return redirect()->route('login')
                ->with(Messages::FLASH_ERROR, Messages::ERROR);
        }

        return null;
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SuccessionStageRequest;
use App\Services\Auth\SessionService;
use App\Services\Auth\SuccessionService;
use App\Support\AuthOutcome;
use App\Support\Messages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SuccessionController extends Controller
{
    public function __construct(
        private SuccessionService $succession,
        private SessionService $sessions,
    ) {
    }

    public function confirmPassword(Request $request): RedirectResponse
    {
        $password = $request->input('password');

        $outcome = $this->succession->confirmPassword(
            $request->user(),
            is_string($password) ? substr($password, 0, 255) : '',
            $request
        );

        return match ($outcome) {
            AuthOutcome::Ok => $this->toSettings('register'),
            AuthOutcome::WrongPassword => $this->toSettings('password', Messages::WRONG_PASSWORD),
            AuthOutcome::Throttled => $this->toSettings('password', Messages::THROTTLE),
            default => $this->toSettings('password', Messages::ERROR),
        };
    }

    public function stage(SuccessionStageRequest $request): RedirectResponse
    {
        // Window expired: ibalik sa Modal 1 (kailangan ulit ng password confirmation).
        if (! $this->succession->hasValidConfirmation()) {
            return $this->toSettings('password');
        }

        try {
            $outcome = $this->succession->stageNewAdmin($request->user(), $request->validated(), $request);
        } catch (ValidationException $e) {
            return $this->toSettings('register')
                ->withErrors($e->errors(), 'succession')
                ->withInput($request->only(['firstname', 'lastname', 'email']));
        }

        return match ($outcome) {
            AuthOutcome::Ok => $this->toSettings('agreement'),
            AuthOutcome::Throttled => $this->toSettings('register', Messages::THROTTLE),
            default => $this->succession->hasValidConfirmation()
                ? $this->toSettings('register', Messages::ERROR)
                : $this->toSettings('password'),
        };
    }

    public function agree(Request $request): RedirectResponse
    {
        if (! $this->succession->hasValidStaged()) {
            session()->forget('staged_new_admin');

            return $this->cancelled();
        }

        if (! $request->boolean('agree')) {
            return $this->toSettings('agreement', Messages::ERROR);
        }

        $outcome = $this->succession->commit($request->user(), $request);

        return match ($outcome) {
            AuthOutcome::Ok => redirect()->route('login')
                ->with(Messages::FLASH_ERROR, Messages::REMOVED),
            AuthOutcome::ValidationFailed => $this->cancelled(),
            default => redirect()->route('admin.settings')
                ->with(Messages::FLASH_ERROR, Messages::ERROR),
        };
    }

    public function cancel(): RedirectResponse
    {
        $this->succession->cancel();

        return $this->cancelled();
    }

    private function cancelled(): RedirectResponse
    {
        return redirect()->route('admin.settings')
            ->with(Messages::FLASH_SUCCESS, Messages::REG_CANCELLED);
    }

    /**
     * Ibabalik sa settings at sasabihin kung aling modal ang bubuksan. Ang natitirang oras
     * ng timer ay kinukuha sa totoong expires_at ng session window (UX lang ito).
     */
    private function toSettings(string $modal, ?string $error = null): RedirectResponse
    {
        $redirect = redirect()->route('admin.settings')->with('succession_modal', $modal);

        $key = match ($modal) {
            'register' => 'succession_confirmed',
            'agreement' => 'staged_new_admin',
            default => null,
        };

        $data = $key !== null ? $this->sessions->getEncrypted($key) : null;

        if ($data !== null) {
            $redirect->with('succession_expires_at', (int) $data['expires_at']);
        }

        if ($error !== null) {
            $redirect->with('succession_error', $error);
        }

        return $redirect;
    }
}
@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <h1 class="h4 mb-4">Settings</h1>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Account</h2>
                    <dl class="mb-0">
                        <dt>Name</dt>
                        <dd>{{ $user->firstname }} {{ $user->lastname }}</dd>
                        <dt>Email</dt>
                        <dd class="mb-0">{{ $user->email }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Change email</h2>
                    <p class="text-muted">We will send a code to the new email. Your email only changes after you verify it, and you will be logged out.</p>

                    <form method="POST" action="{{ route('admin.settings.change_email') }}" data-single-submit novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="new_email" class="form-label">New email</label>
                            <input type="email" id="new_email" name="new_email" value="{{ old('new_email') }}"
                                   class="form-control @error('new_email') is-invalid @enderror"
                                   autocomplete="off" required>
                            @error('new_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current password</label>
                            <input type="password" id="current_password" name="current_password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   autocomplete="current-password" required>
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary" data-submit-lock>Send code</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card shadow-sm border-danger">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">Change admin</h2>
                        <p class="text-muted mb-0">Pass your authority to a new admin. Your account will be removed and you will lose access.</p>
                    </div>
                    <button type="button" class="btn btn-outline-danger"
                            data-bs-toggle="modal" data-bs-target="#successionPasswordModal">
                        Change admin
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div data-succession data-open-modal="{{ $open_modal }}">
        <form id="succession-cancel-form" method="POST" action="{{ route('admin.settings.succession.cancel') }}" data-single-submit>
            @csrf
        </form>

        <button type="button" class="d-none" tabindex="-1" aria-hidden="true"
                data-succession-open="password" data-bs-toggle="modal" data-bs-target="#successionPasswordModal"></button>
        <button type="button" class="d-none" tabindex="-1" aria-hidden="true"
                data-succession-open="register" data-bs-toggle="modal" data-bs-target="#successionRegisterModal"></button>
        <button type="button" class="d-none" tabindex="-1" aria-hidden="true"
                data-succession-open="agreement" data-bs-toggle="modal" data-bs-target="#successionAgreementModal"></button>

        {{-- Modal 1: password confirmation --}}
        <x-modal id="successionPasswordModal" title="Confirm your password">
            @if ($open_modal === 'password' && $succession_error)
                <div class="alert alert-danger">{{ $succession_error }}</div>
            @endif

            <form id="succession-password-form" method="POST"
                  action="{{ route('admin.settings.succession.confirm_password') }}" data-single-submit novalidate>
                @csrf
                <p class="text-muted">Enter your current password to continue.</p>
                <label for="succession_password" class="form-label">Password</label>
                <input type="password" id="succession_password" name="password" class="form-control"
                       autocomplete="current-password" required>
            </form>

            <x-slot:footer>
                <button type="submit" form="succession-cancel-form" class="btn btn-outline-secondary" data-submit-lock>Cancel</button>
                <button type="submit" form="succession-password-form" class="btn btn-primary" data-submit-lock>Confirm</button>
            </x-slot:footer>
        </x-modal>

        {{-- Modal 2: registration of the new admin (staging lang) --}}
        <x-modal id="successionRegisterModal" title="Register the new admin" :static="true">
            <div data-timer data-on-expire="reopen-password"
                 @if ($open_modal === 'register' && $remaining_seconds !== null) data-remaining-seconds="{{ $remaining_seconds }}" @endif
                 class="small text-muted mb-3">
                Time left: <span data-timer-label>--:--</span>
            </div>

            @if ($open_modal === 'register' && $succession_error)
                <div class="alert alert-danger">{{ $succession_error }}</div>
            @endif

            <form id="succession-register-form" method="POST"
                  action="{{ route('admin.settings.succession.stage') }}" data-single-submit novalidate>
                @csrf

                <div class="mb-3">
                    <label for="reg_first_name" class="form-label">First name</label>
                    <input type="text" id="reg_first_name" name="firstname" value="{{ old('firstname') }}" maxlength="200"
                           class="form-control @if ($errors->succession->has('firstname')) is-invalid @endif" required>
                    @if ($errors->succession->has('firstname'))
                        <div class="invalid-feedback">{{ $errors->succession->first('firstname') }}</div>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="reg_last_name" class="form-label">Last name</label>
                    <input type="text" id="reg_last_name" name="lastname" value="{{ old('lastname') }}" maxlength="150"
                           class="form-control @if ($errors->succession->has('lastname')) is-invalid @endif" required>
                    @if ($errors->succession->has('lastname'))
                        <div class="invalid-feedback">{{ $errors->succession->first('lastname') }}</div>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="reg_email" class="form-label">Email</label>
                    <input type="email" id="reg_email" name="email" value="{{ old('email') }}" autocomplete="off"
                           class="form-control @if ($errors->succession->has('email')) is-invalid @endif" required>
                    @if ($errors->succession->has('email'))
                        <div class="invalid-feedback">{{ $errors->succession->first('email') }}</div>
                    @endif
                </div>

                <div class="mb-0">
                    <label for="reg_password" class="form-label">Password</label>
                    <input type="password" id="reg_password" name="password" autocomplete="new-password"
                           class="form-control @if ($errors->succession->has('password')) is-invalid @endif" required>
                    @if ($errors->succession->has('password'))
                        <div class="invalid-feedback">{{ $errors->succession->first('password') }}</div>
                    @endif
                    <div class="form-text">At least 10 characters, with uppercase, lowercase, a number, and a symbol.</div>
                </div>
            </form>

            <button type="button" class="d-none" data-bs-dismiss="modal" data-modal-close tabindex="-1" aria-hidden="true"></button>

            <x-slot:footer>
                <button type="submit" form="succession-cancel-form" class="btn btn-outline-secondary" data-submit-lock>Cancel</button>
                <button type="submit" form="succession-register-form" class="btn btn-primary" data-submit-lock>Continue</button>
            </x-slot:footer>
        </x-modal>

        {{-- Modal 3: agreement --}}
        <x-modal id="successionAgreementModal" title="Terms and policy" :static="true">
            <div data-timer data-on-expire="cancel"
                 @if ($open_modal === 'agreement' && $remaining_seconds !== null) data-remaining-seconds="{{ $remaining_seconds }}" @endif
                 class="small text-muted mb-3">
                Time left: <span data-timer-label>--:--</span>
            </div>

            @if ($open_modal === 'agreement' && $succession_error)
                <div class="alert alert-danger">{{ $succession_error }}</div>
            @endif

            <form id="succession-agree-form" method="POST"
                  action="{{ route('admin.settings.succession.agree') }}" data-single-submit novalidate>
                @csrf
                <ul>
                    <li>The new admin account will be created as pending and must verify its email on first login.</li>
                    <li>Your account will be marked as former and you will be logged out immediately.</li>
                    <li>You will no longer have access to this system. This cannot be undone from the website.</li>
                </ul>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="agree" name="agree" value="1" required>
                    <label class="form-check-label" for="agree">I understand and agree.</label>
                </div>
            </form>

            <button type="button" class="d-none" data-bs-dismiss="modal" data-modal-close tabindex="-1" aria-hidden="true"></button>

            <x-slot:footer>
                <button type="submit" form="succession-cancel-form" class="btn btn-outline-secondary" data-submit-lock>Cancel</button>
                <button type="submit" form="succession-agree-form" class="btn btn-danger" data-submit-lock>Agree and pass authority</button>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
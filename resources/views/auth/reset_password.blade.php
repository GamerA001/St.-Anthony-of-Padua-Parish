@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <h2 class="h5 mb-3">Reset password</h2>
    <p class="text-muted">At least 10 characters, with uppercase, lowercase, a number, and a symbol.</p>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="password" class="form-label">New password</label>
            <input type="password" id="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   autocomplete="new-password" required autofocus>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm new password</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="form-control" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Reset password</button>
    </form>
@endsection
@extends('layouts.guest')

@section('title', 'Verify code')

@section('content')
    <h2 class="h5 mb-3">Enter your code</h2>
    <p class="text-muted">Type the 6-digit code we sent to your email.</p>

    <form method="POST" action="{{ route('verification.otp.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="code" class="form-label">6-digit code</label>
            <input type="text" id="code" name="code"
                   class="form-control text-center fs-4 @error('code') is-invalid @enderror"
                   inputmode="numeric" pattern="[0-9]*" maxlength="6"
                   autocomplete="one-time-code" required autofocus>
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Verify</button>
    </form>

    <form method="POST" action="{{ route('verification.otp.resend') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="btn btn-link p-0">Resend code</button>
    </form>

    <div class="text-center mt-2">
        <a href="{{ route('login') }}">Back to login</a>
    </div>
@endsection
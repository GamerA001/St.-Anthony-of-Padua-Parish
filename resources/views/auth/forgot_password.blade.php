@extends('layouts.guest')

@section('title', 'Forgot password')

@section('content')
    <h2 class="h5 mb-3">Forgot password</h2>
    <p class="text-muted">Enter your email and we will send you a code.</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   autocomplete="email" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Send code</button>
    </form>

    <div class="text-center mt-3">
        <a href="{{ route('login') }}">Back to login</a>
    </div>
@endsection
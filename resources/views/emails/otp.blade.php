<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #212529;">
    <h2>{{ config('app.name') }}</h2>

    @if ($purpose === 'password_reset')
        <p>Use this code to reset your password:</p>
    @else
        <p>Use this code to verify your email:</p>
    @endif

    <p style="font-size: 28px; font-weight: bold; letter-spacing: 6px;">{{ $code }}</p>

    <p>This code expires in {{ $minutes }} minutes and can only be used once. If you did not request it, you can ignore this email.</p>
</body>
</html>
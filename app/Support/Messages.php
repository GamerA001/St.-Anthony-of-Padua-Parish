<?php

namespace App\Support;

final class Messages
{
    // Session flash keys (shared flash partial sa batch 2)
    public const FLASH_SUCCESS = 'success';
    public const FLASH_ERROR = 'error';
    
    public const OTP_SENT = "We've sent an OTP code to your email, please check your inbox.";
    public const OTP_INVALID = 'Invalid or incorrect code, please try again.';
    public const SMTP_FAIL = 'Unable to send code to your email, please try again.';
    public const THROTTLE = 'Too many attempts, please try again later.';
    // public const THROTTLE = 'Lockout ka boi!, Mamaya mo na ulit ako i-spam.';
    public const COOLDOWN = 'Please wait for a while before resending again.';
    // public const COOLDOWN = 'Padeeh, kalmahan mo nagloloading pa ako dine!';
    public const ERROR = 'Something went wrong, please try again.';
    // public const BAD_CREDENTIALS = 'Mali password mo buseng! Ulitin mo.';
    public const BAD_CREDENTIALS = 'Incorrect credentials, please try again.';
    public const LOGIN_OK = 'Successfully logged in!';
    public const VERIFIED = 'Email verified successfully! Please log in now.';
    public const RESET_OK = 'Successfully password reset, please log in again.';
    public const WRONG_PASSWORD = 'Incorrect password, please try again.';
    public const REG_CANCELLED = 'Registration cancelled successfully!';
    public const REMOVED = 'Your account has been removed, you have no longer access.';
    public const INACTIVITY = 'You have been logged out due to inactivity.';
}

<?php

namespace App\Support;

enum AuthOutcome
{
    case Ok;
    case Throttled;
    case BadCredentials;
    case OtpStarted;
    case SmtpFailed;
    case Cooldown;
    case OtpInvalid;
    case WrongPassword;
    case ValidationFailed;
    case Error;
}

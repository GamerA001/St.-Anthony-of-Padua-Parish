<?php

namespace App\Mail;

use App\Services\Auth\OtpService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Hindi ShouldQueue: synchronous ang pagpapadala para agad malaman kung nag-fail.
class OtpMail extends Mailable
{
    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->purpose === OtpService::PURPOSE_PASSWORD_RESET
            ? 'Your password reset code'
            : 'Your email verification code';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            with: ['minutes' => intdiv((int) config('parish.otp_ttl_seconds'), 60)],
        );
    }
}
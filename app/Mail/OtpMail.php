<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    public function __construct(
        public string $name,
        public string $code,
        public int $minutes,
        public string $purpose = 'login',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "MEDIORA: your verification code is {$this->code}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            text: 'emails.otp-text',
            with: [
                'heading' => $this->purpose === 'register' ? 'Confirm your email' : 'Confirm it is you',
                'intro' => $this->purpose === 'register'
                    ? 'Welcome to MEDIORA. Enter this code to finish creating your patient account.'
                    : 'Someone is signing in to your MEDIORA account. Enter this code to continue.',
            ],
        );
    }
}

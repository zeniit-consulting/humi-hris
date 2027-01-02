<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PortalPasswordResetMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $resetUrl,
        public readonly ?string $employeeCode = null,
        public readonly int $expiresInMinutes = 60,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reset Kata Sandi HSS (Humi Self-service)');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.portal-password-reset');
    }
}

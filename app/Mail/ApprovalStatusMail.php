<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApprovalStatusMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $employeeName,
        public readonly string $requestType,
        public readonly int $requestId,
        public readonly string $event,
        public readonly int $stage = 0,
        public readonly ?string $reason = null,
        public readonly ?string $companyName = null,
    ) {}

    public function statusLabel(): string
    {
        return match ($this->event) {
            'submitted' => 'Pengajuan Terkirim',
            'approved' => 'Pengajuan Disetujui',
            'rejected' => 'Pengajuan Ditolak',
            'advanced' => 'Disetujui Tahap '.$this->stage.' — Menunggu Persetujuan Berikutnya',
            default => 'Pembaruan Status Pengajuan',
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->statusLabel().' — '.$this->requestType.' #'.$this->requestId);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.approval-status', with: ['statusLabel' => $this->statusLabel()]);
    }
}

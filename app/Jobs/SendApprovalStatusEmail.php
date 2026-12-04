<?php

namespace App\Jobs;

use App\Mail\ApprovalStatusMail;
use App\Models\CompanySetting;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;

class SendApprovalStatusEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 0;

    public int $maxExceptions = 5;

    public function __construct(
        public readonly int $ownerId,
        public readonly string $email,
        public readonly string $employeeName,
        public readonly string $requestType,
        public readonly int $requestId,
        public readonly string $event,
        public readonly int $stage = 0,
        public readonly ?string $reason = null,
    ) {
        $this->onQueue('emails');
    }

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addDay();
    }

    public function middleware(): array
    {
        return [(new RateLimited('transactional-email'))->releaseAfter(30)];
    }

    public function backoff(): array
    {
        return [60, 180, 600];
    }

    public function handle(): void
    {
        $setting = CompanySetting::withoutGlobalScopes()
            ->where('user_id', $this->ownerId)
            ->first(['approval_email_notifications_enabled', 'name']);

        if (! $setting?->approval_email_notifications_enabled) {
            return;
        }

        Mail::to($this->email)->send(new ApprovalStatusMail(
            $this->employeeName,
            $this->requestType,
            $this->requestId,
            $this->event,
            $this->stage,
            $this->reason,
            $setting->name ?: null,
        ));
    }
}

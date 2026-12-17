<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\FcmNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendCustomEmployeePush implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ownerId, public int $recipientId, public string $title, public string $message) {}

    public function handle(FcmNotificationService $push): void
    {
        $user = User::query()->where('parent_user_id', $this->ownerId)->find($this->recipientId);
        if ($user) {
            $push->sendToUser($user, $this->title, $this->message, '/portal');
        }
    }
}

<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    public function sendToUser(User $user, string $title, string $body, string $url = '/portal'): void
    {
        // Primary unified pipeline: FCM devices + WebPushSubscription via FcmNotificationService.
        app(FcmNotificationService::class)->sendToUser($user, $title, $body, $url);

        $subscriptions = PushSubscription::query()->where('user_id', $user->id)->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $fcmSubs = $subscriptions->where('content_encoding', 'fcm');
        if ($fcmSubs->isNotEmpty()) {
            $fcm = app(FcmNotificationService::class);
            foreach ($fcmSubs as $sub) {
                if ($sub->public_key) {
                    $fcm->sendToToken($sub->public_key, $title, $body, $url);
                }
            }
        }

        $webPushSubs = $subscriptions->where('content_encoding', '!=', 'fcm');
        if ($webPushSubs->isEmpty()) {
            return;
        }

        $publicKey = config('services.web_push.public_key') ?: config('services.webpush.public_key');
        $privateKey = config('services.web_push.private_key') ?: config('services.webpush.private_key');
        $subject = config('services.web_push.subject') ?: config('app.url');
        if (! $publicKey || ! $privateKey) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => $subject,
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ], JSON_THROW_ON_ERROR);

        foreach ($webPushSubs as $sub) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aesgcm',
                ]),
                $payload,
            );
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::query()->where('endpoint', $report->getEndpoint())->delete();
            }
        }
    }
}

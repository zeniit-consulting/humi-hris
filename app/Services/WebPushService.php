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
        $publicKey = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');
        if (! $publicKey || ! $privateKey) {
            return;
        }

        $subscriptions = PushSubscription::query()->where('user_id', $user->id)->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $fcmSubs = $subscriptions->where('content_encoding', 'fcm');
        if ($fcmSubs->isNotEmpty()) {
            $credentialsPath = env('FIREBASE_CREDENTIALS', 'storage/app/firebase-credentials.json');
            if (! str_starts_with($credentialsPath, '/')) {
                $credentialsPath = base_path($credentialsPath);
            }
            if (is_file($credentialsPath)) {
                $messaging = (new \Kreait\Firebase\Factory())
                    ->withServiceAccount($credentialsPath)
                    ->createMessaging();
                foreach ($fcmSubs as $sub) {
                    if (! $sub->public_key) {
                        continue;
                    }
                    try {
                        $message = \Kreait\Firebase\Messaging\CloudMessage::new()
                            ->toToken($sub->public_key)
                            ->withNotification(\Kreait\Firebase\Messaging\Notification::create($title, $body))
                            ->withData(['url' => $url]);
                        $messaging->send($message);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
            }
        }

        $webPushSubs = $subscriptions->where('content_encoding', '!=', 'fcm');
        if ($webPushSubs->isEmpty()) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('app.url'),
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

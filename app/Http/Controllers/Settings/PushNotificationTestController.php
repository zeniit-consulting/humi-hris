<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\DeviceFcmToken;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PushNotificationTestController extends Controller
{
    public function send(Request $request, WebPushService $webPush): RedirectResponse
    {
        $sub = PushSubscription::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->first()
            ?? PushSubscription::query()->latest()->first();

        if ($sub && $sub->user) {
            $webPush->sendToUser(
                $sub->user,
                'Test Notifikasi Humi',
                'Notifikasi push dari server berhasil dikirim.',
                '/portal',
            );

            return back()->with('status', "Test notifikasi push dikirim ke {$sub->user->name}.");
        }

        $fcm = DeviceFcmToken::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->first()
            ?? DeviceFcmToken::query()->latest()->first();

        if (! $fcm || ! $fcm->token) {
            return back()->with('error', 'Belum ada perangkat yang terdaftar pada push_subscriptions maupun device_fcm_tokens.');
        }

        $credentialsPath = env('FIREBASE_CREDENTIALS', 'storage/app/firebase-credentials.json');
        if (! str_starts_with($credentialsPath, '/')) {
            $credentialsPath = base_path($credentialsPath);
        }

        if (! is_file($credentialsPath)) {
            return back()->with('error', 'File FIREBASE_CREDENTIALS tidak ditemukan.');
        }

        $messaging = (new \Kreait\Firebase\Factory())
            ->withServiceAccount($credentialsPath)
            ->createMessaging();

        $message = \Kreait\Firebase\Messaging\CloudMessage::withTarget('token', $fcm->token)
            ->withNotification(\Kreait\Firebase\Messaging\Notification::create(
                'Test Notifikasi Humi',
                'Notifikasi push dari server berhasil dikirim.',
            ))
            ->withData(['url' => '/portal']);

        $messaging->send($message);

        return back()->with('status', 'Test notifikasi FCM berhasil dikirim.');
    }
}

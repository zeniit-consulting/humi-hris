<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $fcm = DB::table('fcm_device_tokens')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->first()
            ?? DB::table('fcm_device_tokens')->latest('id')->first();

        if (! $fcm || empty($fcm->token)) {
            return back()->with('error', 'Belum ada perangkat yang terdaftar pada push_subscriptions maupun fcm_device_tokens.');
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

        $message = \Kreait\Firebase\Messaging\CloudMessage::new()
            ->toToken($fcm->token)
            ->withNotification(\Kreait\Firebase\Messaging\Notification::create(
                'Test Notifikasi Humi',
                'Notifikasi push dari server berhasil dikirim.',
            ))
            ->withData(['url' => '/portal']);

        $messaging->send($message);

        return back()->with('status', 'Test notifikasi FCM berhasil dikirim.');
    }
}

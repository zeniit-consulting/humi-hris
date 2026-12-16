<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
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

        if (! $sub || ! $sub->user) {
            return back()->with('error', 'Belum ada perangkat yang terdaftar pada push_subscriptions.');
        }

        $webPush->sendToUser(
            $sub->user,
            'Test Notifikasi Humi',
            'Notifikasi push dari server berhasil dikirim.',
            '/portal',
        );

        return back()->with('status', "Test notifikasi push dikirim ke {$sub->user->name}.");
    }
}

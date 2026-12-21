<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\FcmDeviceToken;
use App\Models\PushSubscription;
use App\Models\WebPushSubscription;
use App\Services\FcmNotificationService;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PushNotificationTestController extends Controller
{
    public function send(Request $request, FcmNotificationService $fcm, WebPushService $legacyWebPush): RedirectResponse
    {
        $title = 'Test Notifikasi Humi';
        $body = 'Notifikasi push dari server berhasil dikirim.';
        $url = '/portal';

        $targetUser = $request->user();
        $hasOwnDevice = FcmDeviceToken::query()->where('user_id', $targetUser->id)->exists()
            || WebPushSubscription::query()->where('user_id', $targetUser->id)->exists()
            || PushSubscription::query()->where('user_id', $targetUser->id)->exists();

        if (! $hasOwnDevice) {
            $ownerId = $targetUser->accountOwnerId();
            $fallbackUserId = FcmDeviceToken::query()
                ->whereHas('user', fn ($q) => $q->where('id', $ownerId)->orWhere('parent_user_id', $ownerId))
                ->latest('id')
                ->value('user_id')
                ?? WebPushSubscription::query()
                    ->whereHas('user', fn ($q) => $q->where('id', $ownerId)->orWhere('parent_user_id', $ownerId))
                    ->latest('id')
                    ->value('user_id')
                ?? PushSubscription::query()
                    ->whereHas('user', fn ($q) => $q->where('id', $ownerId)->orWhere('parent_user_id', $ownerId))
                    ->latest('id')
                    ->value('user_id');

            if (! $fallbackUserId) {
                return back()->with('error', 'Belum ada perangkat yang terdaftar untuk notifikasi push pada akun perusahaan ini.');
            }

            $targetUser = \App\Models\User::query()->findOrFail($fallbackUserId);
        }

        $sent = $fcm->sendToUser($targetUser, $title, $body, $url);
        if ($sent === 0 && PushSubscription::query()->where('user_id', $targetUser->id)->exists()) {
            $legacyWebPush->sendToUser($targetUser, $title, $body, $url);
        }

        return back()->with('status', "Test notifikasi push dikirim ke {$targetUser->name}.");
    }
}

const FIREBASE_CONFIG = {
    apiKey: import.meta.env.VITE_FIREBASE_API_KEY,
    authDomain: import.meta.env.VITE_FIREBASE_AUTH_DOMAIN,
    projectId: import.meta.env.VITE_FIREBASE_PROJECT_ID,
    storageBucket: import.meta.env.VITE_FIREBASE_STORAGE_BUCKET,
    messagingSenderId: import.meta.env.VITE_FIREBASE_MESSAGING_SENDER_ID,
    appId: import.meta.env.VITE_FIREBASE_APP_ID,
};

const VAPID_KEY = import.meta.env.VITE_FCM_VAPID_KEY;

export async function enableFcmNotifications(): Promise<{ ok: boolean; message: string }> {
    if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator)) {
        return { ok: false, message: 'Browser tidak mendukung notifikasi push.' };
    }

    if (!FIREBASE_CONFIG.apiKey || !FIREBASE_CONFIG.projectId || !FIREBASE_CONFIG.appId || !VAPID_KEY) {
        return { ok: false, message: 'Konfigurasi notifikasi push belum lengkap.' };
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        return { ok: false, message: 'Izin notifikasi ditolak.' };
    }

    const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');

    const [{ initializeApp, getApps }, { getMessaging, getToken }] = await Promise.all([
        import(/* @vite-ignore */ 'https://www.gstatic.com/firebasejs/12.16.0/firebase-app.js'),
        import(/* @vite-ignore */ 'https://www.gstatic.com/firebasejs/12.16.0/firebase-messaging.js'),
    ]);

    const app = getApps().length > 0 ? getApps()[0] : initializeApp(FIREBASE_CONFIG);
    const messaging = getMessaging(app);
    const token = await getToken(messaging, {
        vapidKey: VAPID_KEY,
        serviceWorkerRegistration: registration,
    });

    if (!token) {
        return { ok: false, message: 'Gagal mendapatkan token FCM.' };
    }

    const csrfToken =
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

    const response = await fetch('/portal/api/push-subscriptions', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
            endpoint: `https://fcm.googleapis.com/fcm/send/${token}`,
            keys: { p256dh: token, auth: 'fcm' },
            contentEncoding: 'fcm',
        }),
    });

    if (!response.ok) {
        return { ok: false, message: 'Gagal menyimpan langganan notifikasi.' };
    }

    return { ok: true, message: 'Notifikasi push berhasil diaktifkan.' };
}

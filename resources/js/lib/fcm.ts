const FIREBASE_CONFIG = {
    apiKey: 'AIzaSyDzERu7eaLTcQM_z-RuJli7cPQndhKzZAw',
    authDomain: 'humi-zeni-99.firebaseapp.com',
    projectId: 'humi-zeni-99',
    storageBucket: 'humi-zeni-99.firebasestorage.app',
    messagingSenderId: '558907440899',
    appId: '1:558907440899:web:567d95eee570b192447336',
    measurementId: 'G-T0XZ2ZE59G',
};

const VAPID_KEY =
    'BNAaE7mZFpPVYNtT100UIba8e-XSpdR3hncoNzAf5fAqC3v69TZSzjdPDAE2pOKBEN0ljCM5WA-JBxfV04pED5g';

export async function enableFcmNotifications(): Promise<{ ok: boolean; message: string }> {
    if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator)) {
        return { ok: false, message: 'Browser tidak mendukung notifikasi push.' };
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        return { ok: false, message: 'Izin notifikasi ditolak.' };
    }

    const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');

    const [{ initializeApp, getApps }, { getMessaging, getToken }] = await Promise.all([
        import(/* @vite-ignore */ 'https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js'),
        import(/* @vite-ignore */ 'https://www.gstatic.com/firebasejs/13.5.1/firebase-messaging.js'),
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

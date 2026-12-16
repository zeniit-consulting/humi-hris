importScripts('https://www.gstatic.com/firebasejs/13.5.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/13.5.1/firebase-messaging-compat.js');

firebase.initializeApp({
    apiKey: 'AIzaSyDzERu7eaLTcQM_z-RuJli7cPQndhKzZAw',
    authDomain: 'humi-zeni-99.firebaseapp.com',
    projectId: 'humi-zeni-99',
    storageBucket: 'humi-zeni-99.firebasestorage.app',
    messagingSenderId: '558907440899',
    appId: '1:558907440899:web:567d95eee570b192447336',
    measurementId: 'G-T0XZ2ZE59G',
});

const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
    const title = payload.notification?.title || 'Humi Self Service';
    const options = {
        body: payload.notification?.body || '',
        icon: '/favicon.ico',
        badge: '/favicon.ico',
        data: { url: payload.data?.url || '/portal' },
    };
    self.registration.showNotification(title, options);
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/portal';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                if (client.url.includes(targetUrl) && 'focus' in client) {
                    return client.focus();
                }
            }
            return clients.openWindow(targetUrl);
        }),
    );
});

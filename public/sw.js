// SIPADI Service Worker (PWA & Web Push Support)
const CACHE_NAME = 'sipadi-pwa-v2';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

// Pass-through network fetch handler
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET' || !event.request.url.startsWith('http')) {
        return;
    }
    event.respondWith(
        fetch(event.request).catch(() => caches.match(event.request))
    );
});

// Push notification event listener
self.addEventListener('push', (event) => {
    if (!event.data) return;
    try {
        const payload = event.data.json();
        const title = payload.title || 'SIPADI Notifikasi';
        const options = {
            body: payload.body || 'Ada dokumen atau disposisi baru yang membutuhkan perhatian Anda.',
            icon: '/images/APK/android-icon-192x192.png',
            badge: '/images/APK/favicon-32x32.png',
            vibrate: [100, 50, 100],
            data: {
                url: payload.url || '/'
            }
        };
        event.waitUntil(self.registration.showNotification(title, options));
    } catch (e) {
        event.waitUntil(
            self.registration.showNotification('SIPADI Notifikasi', {
                body: event.data.text(),
                icon: '/images/APK/android-icon-192x192.png'
            })
        );
    }
});

// Klik notifikasi membuka halaman terkait
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (let i = 0; i < clientList.length; i++) {
                const client = clientList[i];
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});

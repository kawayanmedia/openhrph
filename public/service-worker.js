/* eslint-disable no-restricted-globals */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};

    try {
        data = event.data ? event.data.json() : {};
    } catch (error) {
        data = { title: 'Employee Portal', body: event.data ? event.data.text() : '' };
    }

    const title = data.title || 'Employee Portal';

    event.waitUntil(self.registration.showNotification(title, {
        body: data.body || '',
        icon: data.icon || '/favicon.ico',
        badge: data.badge || '/favicon.ico',
        tag: data.tag || 'portal-notification',
        data: { url: data.url || '/portal/dashboard' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = event.notification.data?.url || '/portal/dashboard';

    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
        for (const client of clientList) {
            if (client.url === target && 'focus' in client) {
                return client.focus();
            }
        }

        return self.clients.openWindow(target);
    }));
});

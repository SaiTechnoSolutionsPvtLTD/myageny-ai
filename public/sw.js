self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(clients.claim());
});

self.addEventListener('push', function (event) {
    if (!event.data) {
        return;
    }

    let payload = {};
    try {
        payload = event.data.json();
    } catch (e) {
        payload = {
            title: 'MyAgenci Notification',
            body: event.data.text()
        };
    }

    const title = payload.title || 'MyAgenci Notification';
    const options = {
        body: payload.body || 'You have a new update.',
        icon: payload.icon || '/images/de5a089ae19a67b2b6f7f59203abf1b0ba0f9474.png',
        badge: payload.badge || '/images/de5a089ae19a67b2b6f7f59203abf1b0ba0f9474.png',
        tag: payload.tag || ('myagenci-' + Date.now()),
        renotify: true,
        data: payload.data || { url: '/' }
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            for (let i = 0; i < windowClients.length; i++) {
                const client = windowClients[i];
                if ('focus' in client) {
                    client.focus();
                    if ('navigate' in client && targetUrl) {
                        client.navigate(targetUrl);
                    }
                    return;
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});

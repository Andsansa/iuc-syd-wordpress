self.addEventListener('install', function (event) {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

// för när vi gör äkta webb-push med server
self.addEventListener('push', function (event) {
    var data = {};

    if (event.data) {
        try {
            data = event.data.json();
        } catch (err) {
            data = { title: event.data.text() };
        }
    }

    event.waitUntil(
        self.registration.showNotification(data.title || 'IUC Syd Medlemsportal', {
            body: data.body || '',
            data: { url: data.url || '/' }
        })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    var url = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windows) {
            for (var i = 0; i < windows.length; i++) {
                if ('focus' in windows[i]) {
                    windows[i].navigate(url);
                    return windows[i].focus();
                }
            }
            return self.clients.openWindow(url);
        })
    );
});

(function () {
    'use strict';

    if (!('serviceWorker' in navigator)) {
        return;
    }

    var notified = {};

    try {
        notified = JSON.parse(window.localStorage.getItem('iuc-push-notified') || '{}');
    } catch (err) {}

    function remember(id) {
        notified[id] = 1;
        try {
            window.localStorage.setItem('iuc-push-notified', JSON.stringify(notified));
        } catch (err) {}
    }

    function api(path, options) {
        options = options || {};
        options.headers = options.headers || {};
        options.headers['X-WP-Nonce'] = IUC_PUSH.nonce;
        options.credentials = 'same-origin';

        return fetch(IUC_PUSH.restUrl + path, options).then(function (response) {
            return response.json();
        });
    }

    function showNotification(notice) {
        if (!('Notification' in window) || Notification.permission !== 'granted') {
            return;
        }

        try {
            var n = new Notification(notice.title, {
                body: notice.body,
                tag: 'iuc-notice-' + notice.id
            });
            n.onclick = function () {
                window.focus();
                n.close();
            };
        } catch (err) {}
    }

    function check() {
        api('/notices/unread').then(function (data) {
            (data.notices || []).forEach(function (notice) {
                if (notified[notice.id]) {
                    return;
                }
                remember(notice.id);
                showNotification(notice);
            });
        }).catch(function () {});
    }

    navigator.serviceWorker.register(IUC_PUSH.swUrl).catch(function () {});

    if ('Notification' in window && Notification.permission === 'granted') {
        check();
        setInterval(check, 60000);
    }

    // Opt-in knapp för notis
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.iuc-notif__enable');

        if (!button) {
            return;
        }

        event.preventDefault();

        Notification.requestPermission().then(function (permission) {
            button.hidden = true;

            if (permission !== 'granted') {
                return;
            }

            check();
            setInterval(check, 60000);

            // för när vi gör äkta webb-push med server
            if (IUC_PUSH.vapidKey) {
                navigator.serviceWorker.ready.then(function (reg) {
                    reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: IUC_PUSH.vapidKey
                    }).then(function (sub) {
                        return api('/push/subscribe', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(sub.toJSON())
                        });
                    }).catch(function () {});
                });
            }
        });
    });

    // visar optin knapp för notis
    document.addEventListener('DOMContentLoaded', function () {
        var button = document.querySelector('.iuc-notif__enable');

        if (button && 'Notification' in window && Notification.permission === 'default') {
            button.hidden = false;
        }
    });
})();

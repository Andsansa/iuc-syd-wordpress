(function () {
    'use strict';

    var root = document.getElementById('iuc-notif');

    if (!root) {
        return;
    }

    var bell    = root.querySelector('.iuc-notif__bell');
    var badge   = root.querySelector('.iuc-notif__badge');
    var panel   = root.querySelector('.iuc-notif__panel');
    var list    = root.querySelector('.iuc-notif__list');
    var emptyEl = root.querySelector('.iuc-notif__empty');

    function api(path, options) {
        options = options || {};
        options.headers = options.headers || {};
        options.headers['X-WP-Nonce'] = IUC_NOTICES.nonce;
        options.credentials = 'same-origin';

        return fetch(IUC_NOTICES.restUrl + path, options).then(function (response) {
            return response.json();
        });
    }

    function setBadge(count) {
        badge.textContent = count > 9 ? '9+' : String(count);
        badge.hidden = count === 0;
    }

    function render(items) {
        list.innerHTML = '';
        emptyEl.hidden = items.length > 0;

        items.forEach(function (notice) {
            var item = document.createElement('div');
            item.className = 'iuc-notif__item iuc-notif__item--' + notice.type;

            var title = document.createElement('strong');
            title.textContent = notice.title;

            var body = document.createElement('p');
            body.textContent = notice.body;

            item.appendChild(title);
            item.appendChild(body);
            list.appendChild(item);
        });
    }

    function refresh() {
        api('/notices/unread').then(function (data) {
            setBadge(data.count || 0);
            render(data.notices || []);
        }).catch(function () {});
    }

    bell.addEventListener('click', function () {
        var willOpen = panel.hidden;

        panel.hidden = !willOpen;
        bell.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

        if (willOpen) {
            refresh();
            api('/notices/seen', { method: 'POST' });
        }
    });

    refresh();
    setInterval(refresh, 60000);

    // Stäng-knappar i listan för shortcode [iuc_notices]
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.iuc-notice__dismiss');

        if (!button) {
            return;
        }

        event.preventDefault();

        api('/notices/dismiss', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: button.getAttribute('data-notice-id') })
        }).then(function () {
            var card = button.closest('.iuc-notice');
            if (card) {
                card.remove();
            }
            refresh();
        }).catch(function () {});
    });
})();

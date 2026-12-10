(function () {
    'use strict';

    var STORAGE_KEY = 'iuc-theme';

    function current() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function apply(theme) {
        document.documentElement.setAttribute('data-theme', theme);

        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch (err) {}

        var buttons = document.querySelectorAll('.iuc-theme-toggle');

        for (var i = 0; i < buttons.length; i++) {
            buttons[i].setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        }
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.iuc-theme-toggle');

        if (!button) {
            return;
        }

        apply(current() === 'dark' ? 'light' : 'dark');
    });
})();
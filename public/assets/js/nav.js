(function () {
    'use strict';

    var toggle = document.getElementById('nav-toggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('nav-backdrop');
    if (!toggle || !sidebar) {
        return;
    }

    function setOpen(open) {
        sidebar.classList.toggle('is-open', open);
        backdrop.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggle.addEventListener('click', function () { setOpen(!sidebar.classList.contains('is-open')); });
    backdrop.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
            toggle.focus();
        }
    });
}());

(function () {
    'use strict';

    var sidebar = document.getElementById('sidebar');
    if (!sidebar || !window.sessionStorage) {
        return;
    }

    var KEY = 'lc-sidebar-scroll';
    var saved = sessionStorage.getItem(KEY);
    if (saved !== null) {
        sidebar.scrollTop = parseInt(saved, 10) || 0;
    }

    var timer = null;
    sidebar.addEventListener('scroll', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            sessionStorage.setItem(KEY, String(sidebar.scrollTop));
        }, 80);
    });
}());

(function () {
    'use strict';

    var badges = document.querySelectorAll('[data-notif-count]');
    if (badges.length === 0) {
        return;
    }

    function refresh() {
        fetch('/notifications/badge', { credentials: 'same-origin' })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) {
                if (!data) {
                    return;
                }
                badges.forEach(function (badge) {
                    badge.textContent = data.unread > 0 ? String(data.unread) : '';
                    badge.hidden = data.unread === 0;
                });
            })
            .catch(function () {});
    }

    refresh();
    setInterval(refresh, 60000);
}());

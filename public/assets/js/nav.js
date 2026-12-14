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

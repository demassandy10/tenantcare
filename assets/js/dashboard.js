'use strict';

const sidebar = document.getElementById('sidebar');
const button = document.querySelector('.menu-toggle');
const mobile = window.matchMedia('(max-width: 52rem)');

function setSidebar(open) {
    sidebar.hidden = !open;
    button.setAttribute('aria-expanded', String(open));
}

const menuAkun = document.getElementById('menu-akun');
if (menuAkun) {
    document.addEventListener('click', event => {
        if (menuAkun.open && !menuAkun.contains(event.target)) {
            menuAkun.open = false;
        }
    });
    menuAkun.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menuAkun.open) {
            menuAkun.open = false;
            menuAkun.querySelector('summary').focus();
        }
    });
}

if (sidebar && button) {
    function syncSidebar() {
        button.hidden = !mobile.matches;
        setSidebar(!mobile.matches);
    }

    syncSidebar();
    mobile.addEventListener('change', syncSidebar);
    button.addEventListener('click', () => {
        const open = sidebar.hidden;
        setSidebar(open);
        if (open) {
            sidebar.querySelector('a')?.focus();
        }
    });
    sidebar.addEventListener('keydown', (event) => {
        if (mobile.matches && event.key === 'Escape') {
            setSidebar(false);
            button.focus();
        }
    });
}

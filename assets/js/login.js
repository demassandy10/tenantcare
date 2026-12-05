'use strict';

const passwordInput = document.getElementById('password');
const toggle = document.getElementById('toggle-password');

if (passwordInput && toggle) {
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const visible = passwordInput.type === 'password';
        passwordInput.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
    });
}

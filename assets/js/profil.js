'use strict';

for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(toggle.getAttribute('aria-controls'));
    const label = toggle.getAttribute('aria-label').replace(/^Tampilkan /, '');
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const verba = field.type === 'password' ? 'Sembunyikan' : 'Tampilkan';
        field.type = field.type === 'password' ? 'text' : 'password';
        toggle.textContent = verba;
        toggle.setAttribute('aria-label', verba + ' ' + label);
    });
}
const passwordBaru = document.getElementById('password_baru');
if (passwordBaru) {
    const meter = document.getElementById('kekuatan-password');
    const label = document.getElementById('label-kekuatan');
    document.getElementById('indikator-password').hidden = false;
    passwordBaru.addEventListener('input', () => {
        const value = passwordBaru.value;
        const ragam = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^a-zA-Z0-9]/].filter(regex => regex.test(value)).length;
        const panjang = [...value].length;
        const skor = panjang < 8 ? Math.min(panjang, 1) : Math.min(4, 1 + (panjang >= 12 ? 1 : 0) + Math.floor(ragam / 2));
        meter.value = skor;
        label.textContent = ['Belum diisi', 'Lemah', 'Cukup', 'Baik', 'Kuat'][skor];
    });
}

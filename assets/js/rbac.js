'use strict';

const matriks = document.getElementById('matriks-izin');
if (matriks) {
    const input = document.getElementById('cari-izin');
    const jumlah = document.getElementById('jumlah-izin');
    const grup = matriks.querySelectorAll('[data-grup-izin]');

    function perbaruiJumlah() {
        jumlah.textContent = matriks.querySelectorAll('input[type="checkbox"]:checked').length + ' permission dipilih';
    }

    input.hidden = false;
    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        for (const bagian of grup) {
            const namaModul = bagian.querySelector('legend').textContent.toLowerCase();
            const items = bagian.querySelectorAll('[data-izin]');
            for (const item of items) {
                item.hidden = !namaModul.includes(q) && !item.textContent.toLowerCase().includes(q);
            }
            bagian.hidden = !bagian.querySelector('[data-izin]:not([hidden])');
        }
    });
    matriks.addEventListener('change', perbaruiJumlah);
    for (const tombol of matriks.querySelectorAll('[data-pilih]')) {
        tombol.hidden = false;
        tombol.addEventListener('click', () => {
            const target = tombol.dataset.pilih === 'modul' ? tombol.closest('fieldset') : matriks;
            for (const kotak of target.querySelectorAll('input[type="checkbox"]:not(:disabled)')) {
                kotak.checked = tombol.dataset.pilih !== 'kosong';
            }
            perbaruiJumlah();
        });
    }
}

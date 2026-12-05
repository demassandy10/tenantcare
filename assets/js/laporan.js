'use strict';

const periodeLaporan = document.getElementById('periode-laporan');
if (periodeLaporan) {
    const form = periodeLaporan.form;
    for (const name of ['awal', 'akhir']) {
        form.elements.namedItem(name).addEventListener('input', () => {
            periodeLaporan.value = 'manual';
        });
    }
}

document.getElementById('cetak-laporan')?.addEventListener('click', () => window.print());

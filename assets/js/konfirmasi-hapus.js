'use strict';

const dialogHapus = document.getElementById('dialog-hapus');

if (dialogHapus && typeof dialogHapus.showModal === 'function') {
    const message = dialogHapus.querySelector('[data-pesan-hapus]');
    const form = dialogHapus.querySelector('form');
    document.querySelectorAll('[data-aksi-hapus]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            message.textContent = link.dataset.pesanHapus;
            form.action = link.dataset.aksiHapus;
            dialogHapus.showModal();
        });
    });
    dialogHapus.querySelector('[data-batal-hapus]').addEventListener('click', () => dialogHapus.close());
}

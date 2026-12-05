'use strict';

const opsiPenolakan = document.getElementById('opsi-penolakan');

if (opsiPenolakan && typeof HTMLDialogElement !== 'undefined'
    && typeof HTMLDialogElement.prototype.showModal === 'function') {
    const isi = opsiPenolakan.querySelector('.isi-penolakan');
    const dialog = document.createElement('dialog');
    dialog.setAttribute('aria-labelledby', 'judul-penolakan');
    dialog.append(isi);
    const batal = document.createElement('button');
    batal.type = 'button';
    batal.className = 'action';
    batal.textContent = 'Batal';
    isi.querySelector('.form-actions').prepend(batal);
    const buka = document.createElement('button');
    buka.type = 'button';
    buka.className = 'action danger';
    buka.textContent = 'Tolak Pengaduan';
    opsiPenolakan.replaceWith(buka, dialog);
    buka.addEventListener('click', () => dialog.showModal());
    batal.addEventListener('click', () => dialog.close());
}

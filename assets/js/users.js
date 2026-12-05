'use strict';

const roleSelect = document.getElementById('role-pengguna');
const unitField = document.getElementById('bidang-unit');
const unitSelect = document.getElementById('unit-pengguna');

if (roleSelect && unitField && unitSelect) {
    function syncUnit() {
        const required = roleSelect.selectedOptions[0]?.dataset.unit === 'wajib';
        unitField.hidden = !required;
        unitSelect.disabled = !required;
        unitSelect.required = required;
    }

    syncUnit();
    roleSelect.addEventListener('change', syncUnit);
}


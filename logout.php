<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Gunakan formulir keluar.');
}

if (!csrfValid($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulir tidak valid atau sudah kedaluwarsa.');
}

try {
    $pengguna = wajibMasuk();
    catatAutentikasi(koneksiDatabase(), (int) $pengguna['id_user'], 'Logout berhasil');
} catch (Throwable) {
    error_log('TenantCare: aktivitas logout tidak dapat dicatat.');
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        akhiriSesi();
    }
}

arahkan('login.php');

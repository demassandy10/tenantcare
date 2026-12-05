<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

define('TENANTCARE_USERS', true);
define('TENANTCARE_DASHBOARD', true);
require_once __DIR__ . '/modules/users/data.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/users/view.php';

$aksi = nilaiForm($_GET, 'aksi');
$aksi = $aksi === '' ? 'index' : $aksi;
$izinAksi = [
    'index' => 'read', 'detail' => 'read', 'create' => 'create',
    'edit' => 'update', 'confirm' => 'delete', 'delete' => 'delete',
];
if (!isset($izinAksi[$aksi])) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

try {
    $pengguna = wajibMasuk();
    $db = koneksiDatabase();
    $aktor = (int) $pengguna['id_user'];
    $permissions = getUserPermissions($db, $aktor);
} catch (Throwable) {
    layananSementaraTidakTersedia();
}
requirePermission($permissions, 'users.' . $izinAksi[$aksi]);

$metode = $_SERVER['REQUEST_METHOD'];
$metodeValid = match ($aksi) {
    'delete' => ['POST'],
    'create', 'edit' => ['GET', 'POST'],
    default => ['GET'],
};
if (!in_array($metode, $metodeValid, true)) {
    header('Allow: ' . implode(', ', $metodeValid));
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

if ($metode === 'POST' && !csrfValid($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulir tidak valid atau sudah kedaluwarsa.');
}
$id = idPositif($_GET['id'] ?? null);
if (in_array($aksi, ['detail', 'edit', 'confirm', 'delete'], true) && $id === null) {
    http_response_code(404);
    exit('Pengguna tidak ditemukan.');
}

$kembali = hasPermission($permissions, 'users.read') ? 'users.php' : 'dashboard.php';
$pesan = null;
$target = null;
try {
    if ($metode === 'POST') {
        try {
            $_SESSION['notifikasi'] = [
                'jenis' => 'sukses',
                'pesan' => ubahDataPengguna($db, $aktor, $izinAksi[$aksi], $aksi === 'create' ? null : $id, $_POST),
            ];
            arahkan($kembali);
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], 'users.' . $izinAksi[$aksi]);
            }
            if ($e->getCode() === 404) {
                http_response_code(404);
                exit('Pengguna tidak ditemukan.');
            }
            if ($aksi === 'delete') {
                $_SESSION['notifikasi'] = ['jenis' => 'gagal', 'pesan' => $e->getMessage()];
                arahkan($kembali);
            }
            http_response_code(422);
            $pesan = $e->getMessage();
        }
    }

    if (in_array($aksi, ['edit', 'detail', 'confirm'], true)) {
        $target = cariPengguna($db, $id);
        if ($target === null) {
            http_response_code(404);
            exit('Pengguna tidak ditemukan.');
        }
    }

    $config = require __DIR__ . '/config/app.php';
    $judul = match ($aksi) {
        'create' => 'Tambah Pengguna',
        'edit' => 'Edit Pengguna',
        'detail' => 'Detail Pengguna',
        'confirm' => 'Hapus Pengguna',
        default => 'Data Pengguna',
    };
    if ($aksi === 'index') {
        $roles = $db->query('SELECT id_role, nama_role FROM roles ORDER BY nama_role')->fetchAll(PDO::FETCH_KEY_PAIR);
        $status = nilaiForm($_GET, 'status');
        $filter = [
            'q' => mb_substr(nilaiForm($_GET, 'q'), 0, 100),
            'role' => idPositif($_GET['role'] ?? null),
            'status' => in_array($status, ['Aktif', 'Nonaktif'], true) ? $status : '',
            'page' => idPositif($_GET['page'] ?? null) ?? 1,
        ];
        $daftar = daftarPengguna($db, $filter);
        $konten = static fn () => tampilDaftarPengguna($daftar, $filter, $roles, $permissions, $aktor);
    } elseif ($aksi === 'create' || $aksi === 'edit') {
        $izinRole = izinPerRole($db);
        if ($target !== null && !bolehKelolaRole($permissions, $izinRole[$target['id_role']] ?? [], $target['nama_role'])) {
            requirePermission([], 'users.update');
        }
        $roles = $db->query('SELECT id_role, nama_role FROM roles ORDER BY nama_role')->fetchAll(PDO::FETCH_KEY_PAIR);
        $roles = array_filter($roles, static fn ($nama, $key) => bolehKelolaRole($permissions, $izinRole[$key] ?? [], $nama)
            && ($target === null || (int) $target['id_user'] !== $aktor || (int) $target['id_role'] === (int) $key), ARRAY_FILTER_USE_BOTH);
        $unit = $db->query('SELECT id_unit, nomor_unit FROM unit ORDER BY nomor_unit')->fetchAll(PDO::FETCH_KEY_PAIR);
        $nilai = $metode === 'POST' ? dataFormPengguna($_POST) : ($target ?? ['status_akun' => 'Aktif']);
        $konten = static fn () => tampilFormPengguna($nilai, $roles, $unit, $id, $aksi, $pesan, $kembali);
    } elseif ($aksi === 'confirm') {
        $izinRole = izinPerRole($db);
        if (!bolehKelolaRole($permissions, $izinRole[$target['id_role']] ?? [], $target['nama_role'])) {
            requirePermission([], 'users.delete');
        }
        $konten = static fn () => tampilKonfirmasiPengguna($target, $kembali);
    } else {
        $konten = static fn () => tampilDetailPengguna($target, $permissions);
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Data pengguna sedang tidak tersedia. Silakan coba lagi.');
}

renderLayout($config, $pengguna, $permissions, $judul, $konten, 'users');

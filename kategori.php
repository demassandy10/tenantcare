<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

define('TENANTCARE_KATEGORI', true);
define('TENANTCARE_DASHBOARD', true);
require_once __DIR__ . '/modules/kategori/data.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/kategori/view.php';

$aksi = nilaiForm($_GET, 'aksi') ?: 'index';
$izinAksi = ['index' => 'read', 'detail' => 'read', 'create' => 'create',
    'edit' => 'update', 'confirm' => 'delete', 'delete' => 'delete'];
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
requirePermission($permissions, 'kategori.' . $izinAksi[$aksi]);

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
    exit('Kategori tidak ditemukan.');
}

$kembali = hasPermission($permissions, 'kategori.read') ? 'kategori.php' : 'dashboard.php';
$pesan = null;
$target = null;
try {
    if ($metode === 'POST') {
        try {
            $_SESSION['notifikasi'] = [
                'jenis' => 'sukses',
                'pesan' => ubahDataKategori($db, $aktor, $izinAksi[$aksi], $aksi === 'create' ? null : $id, $_POST),
            ];
            arahkan($kembali);
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], 'kategori.' . $izinAksi[$aksi]);
            }
            if ($e->getCode() === 404) {
                http_response_code(404);
                exit('Kategori tidak ditemukan.');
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
        $target = cariKategori($db, $id);
        if ($target === null) {
            http_response_code(404);
            exit('Kategori tidak ditemukan.');
        }
    }

    $judul = match ($aksi) {
        'create' => 'Tambah Kategori',
        'edit' => 'Edit Kategori',
        'detail' => 'Detail Kategori',
        'confirm' => 'Hapus Kategori',
        default => 'Kategori Pengaduan',
    };
    if ($aksi === 'index') {
        $q = mb_substr(nilaiForm($_GET, 'q'), 0, 80);
        $page = idPositif($_GET['page'] ?? null) ?? 1;
        $daftar = daftarKategori($db, $q, $page, $aktor, $permissions);
        $konten = static fn () => tampilDaftarKategori($daftar, $q, $permissions);
    } elseif ($aksi === 'create' || $aksi === 'edit') {
        $nilai = $metode === 'POST' ? dataFormKategori($_POST) : ($target ?? []);
        $konten = static fn () => tampilFormKategori($nilai, $id, $aksi, $pesan, $kembali);
    } elseif ($aksi === 'confirm') {
        $konten = static fn () => tampilKonfirmasiKategori($target, $kembali);
    } else {
        $detail = detailKategori($db, $target, $aktor, $permissions);
        $konten = static fn () => tampilDetailKategori($detail, $permissions);
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Data kategori sedang tidak tersedia. Silakan coba lagi.');
}

$config = require __DIR__ . '/config/app.php';
renderLayout($config, $pengguna, $permissions, $judul, $konten, 'kategori');

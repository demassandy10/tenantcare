<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

define('TENANTCARE_UNIT', true);
define('TENANTCARE_DASHBOARD', true);
require_once __DIR__ . '/modules/unit/data.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/unit/view.php';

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
requirePermission($permissions, 'unit.' . $izinAksi[$aksi]);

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
    exit('Unit hunian tidak ditemukan.');
}

$kembali = hasPermission($permissions, 'unit.read') ? 'unit.php' : 'dashboard.php';
$pesan = null;
$target = null;
try {
    if ($metode === 'POST') {
        try {
            $_SESSION['notifikasi'] = [
                'jenis' => 'sukses',
                'pesan' => ubahDataUnit($db, $aktor, $izinAksi[$aksi], $aksi === 'create' ? null : $id, $_POST),
            ];
            arahkan($kembali);
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], 'unit.' . $izinAksi[$aksi]);
            }
            if ($e->getCode() === 404) {
                http_response_code(404);
                exit('Unit hunian tidak ditemukan.');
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
        $target = cariUnit($db, $id);
        if ($target === null) {
            http_response_code(404);
            exit('Unit hunian tidak ditemukan.');
        }
    }

    $judul = match ($aksi) {
        'create' => 'Tambah Unit Hunian',
        'edit' => 'Edit Unit Hunian',
        'detail' => 'Detail Unit Hunian',
        'confirm' => 'Hapus Unit Hunian',
        default => 'Data Unit Hunian',
    };
    if ($aksi === 'index') {
        $hunian = nilaiForm($_GET, 'hunian');
        $filter = [
            'q' => mb_substr(nilaiForm($_GET, 'q'), 0, 20),
            'blok' => mb_substr(nilaiForm($_GET, 'blok'), 0, 30),
            'lantai' => lantaiValid(nilaiForm($_GET, 'lantai')),
            'hunian' => in_array($hunian, ['berpenghuni', 'kosong'], true) ? $hunian : '',
            'page' => idPositif($_GET['page'] ?? null) ?? 1,
        ];
        $daftar = daftarUnit($db, $filter);
        $blok = $db->query('SELECT DISTINCT blok FROM unit ORDER BY blok')->fetchAll(PDO::FETCH_COLUMN);
        $lantai = $db->query('SELECT DISTINCT lantai FROM unit ORDER BY lantai')->fetchAll(PDO::FETCH_COLUMN);
        $konten = static fn () => tampilDaftarUnit($daftar, $filter, $blok, $lantai, $permissions);
    } elseif ($aksi === 'create' || $aksi === 'edit') {
        $nilai = $metode === 'POST' ? dataFormUnit($_POST) : ($target ?? []);
        $konten = static fn () => tampilFormUnit($nilai, $id, $aksi, $pesan, $kembali);
    } elseif ($aksi === 'confirm') {
        $konten = static fn () => tampilKonfirmasiUnit($target, $kembali);
    } else {
        $detail = detailUnit($db, $target, $aktor, $permissions);
        $konten = static fn () => tampilDetailUnit($detail, $permissions);
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Data unit sedang tidak tersedia. Silakan coba lagi.');
}

$config = require __DIR__ . '/config/app.php';
renderLayout($config, $pengguna, $permissions, $judul, $konten, 'unit');

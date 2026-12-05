<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

define('TENANTCARE_PENGADUAN', true);
define('TENANTCARE_DASHBOARD', true);
require_once __DIR__ . '/modules/pengaduan/data.php';
require_once __DIR__ . '/modules/pengaduan/penanganan.php';
require_once __DIR__ . '/modules/kategori/data.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/pengaduan/view.php';

$aksi = nilaiForm($_GET, 'aksi') ?: 'index';
$izinAksi = ['index' => 'read', 'riwayat' => 'read', 'detail' => 'read', 'create' => 'create',
    'edit' => 'update', 'confirm' => 'delete', 'delete' => 'delete'];
$aksiPenanganan = isset(IZIN_PENANGANAN[$aksi]);
if (!isset($izinAksi[$aksi]) && !$aksiPenanganan) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

try {
    $pengguna = wajibMasuk();
    $aktor = (int) $pengguna['id_user'];
    $db = koneksiDatabase();
    $db->exec("SET time_zone = '+07:00'");
    $permissions = getUserPermissions($db, $aktor);
} catch (Throwable) {
    layananSementaraTidakTersedia();
}
$izinWajib = $aksiPenanganan ? 'pengaduan.read' : 'pengaduan.' . $izinAksi[$aksi];
requirePermission($permissions, $izinWajib);
if ($aksiPenanganan && !hasAllPermissions($permissions, ...IZIN_PENANGANAN[$aksi])) {
    requirePermission([], $izinWajib);
}
if ($aksi === 'riwayat') {
    requirePermission($permissions, 'pengaduan.view_assigned');
}
$scope = cakupanPengaduan($permissions);
if ($aksi !== 'create' && $scope === null) {
    requirePermission([], 'pengaduan.read');
}

$metode = $_SERVER['REQUEST_METHOD'];
$metodeValid = $aksiPenanganan ? ['POST'] : match ($aksi) {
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
if (($aksiPenanganan || in_array($aksi, ['detail', 'edit', 'confirm', 'delete'], true)) && $id === null) {
    http_response_code(404);
    exit('ID pengaduan tidak valid.');
}

$kembali = $scope === null ? 'dashboard.php' : 'pengaduan.php';
$target = null;
$pesan = null;
try {
    if ($aksiPenanganan) {
        $tujuan = 'pengaduan.php?aksi=detail&id=' . $id;
        $permintaan = gunakanTokenPenanganan($_POST['permintaan'] ?? null, $aksi, $id);
        if ($permintaan === null) {
            http_response_code(409);
            exit('Formulir ini sudah digunakan atau kedaluwarsa. Muat ulang detail pengaduan.');
        }
        try {
            $hasil = simpanPenanganan($db, $aksi, $id, $aktor, $_POST, $permintaan);
            $_SESSION['notifikasi'] = ['jenis' => 'sukses', 'pesan' => $hasil];
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], $izinWajib);
            }
            $_SESSION['notifikasi'] = ['jenis' => 'gagal', 'pesan' => $e->getMessage()];
        }
        arahkan($tujuan);
    }

    if ($metode === 'POST') {
        try {
            $_SESSION['notifikasi'] = ['jenis' => 'sukses',
                'pesan' => ubahDataPengaduan($db, $aktor, $izinAksi[$aksi], $aksi === 'create' ? null : $id, $_POST)];
            arahkan($kembali);
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], $izinWajib);
            }
            if ($aksi === 'delete') {
                $_SESSION['notifikasi'] = ['jenis' => 'gagal', 'pesan' => $e->getMessage()];
                arahkan($kembali);
            }
            http_response_code(422);
            $pesan = $e->getMessage();
        }
    }

    if (in_array($aksi, ['detail', 'edit', 'confirm'], true)) {
        $target = cariPengaduan($db, $id, $permissions, $aktor);
        if ($target === null || ($aksi !== 'detail' && !bolehMutasiPengaduan($permissions, $aktor, $target, $izinAksi[$aksi]))) {
            requirePermission([], $izinWajib);
        }
        if ($aksi !== 'detail' && !pengaduanBelumDitangani($target)) {
            $_SESSION['notifikasi'] = ['jenis' => 'gagal', 'pesan' => $pesan
                ?? 'Pengaduan hanya dapat diubah atau dihapus sebelum ditugaskan atau ditangani.'];
            arahkan($kembali);
        }
    }

    $judul = match ($aksi) {
        'riwayat' => 'Riwayat Penanganan',
        'create' => 'Buat Pengaduan',
        'edit' => 'Edit Pengaduan',
        'detail' => 'Detail Pengaduan',
        'confirm' => 'Hapus Pengaduan',
        default => match ($scope) {
            'semua' => 'Data Pengaduan',
            'milik' => 'Pengaduan Saya',
            'tugas' => 'Tugas Pengaduan',
            default => 'Pengaduan',
        },
    };
    if ($aksi === 'index' || $aksi === 'riwayat') {
        $status = nilaiForm($_GET, 'status');
        $prioritas = nilaiForm($_GET, 'prioritas');
        $awal = nilaiForm($_GET, 'awal');
        $akhir = nilaiForm($_GET, 'akhir');
        $filter = [
            'q' => mb_substr(nilaiForm($_GET, 'q'), 0, 150),
            'kategori' => idPositif($_GET['kategori'] ?? null),
            'status' => in_array($status, STATUS_PENGADUAN, true) ? $status : '',
            'prioritas' => in_array($prioritas, PRIORITAS_PENGADUAN, true) ? $prioritas : '',
            'awal' => tanggalPengaduanValid($awal),
            'akhir' => tanggalPengaduanValid($akhir),
            'page' => idPositif($_GET['page'] ?? null) ?? 1,
        ];
        if (($awal !== '' && $filter['awal'] === null) || ($akhir !== '' && $filter['akhir'] === null)
            || ($awal !== '' && $akhir !== '' && $awal > $akhir)) {
            http_response_code(422);
            exit('Rentang tanggal pengaduan tidak valid.');
        }
        $riwayat = $aksi === 'riwayat';
        $daftar = daftarPengaduan($db, $filter, $permissions, $aktor, $riwayat);
        $kategori = $db->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);
        $bisaBuat = $pengguna['nama_role'] === 'Tenant' && hasAllPermissions($permissions, 'pengaduan.create', 'pengaduan.view_own');
        $konten = static fn () => tampilDaftarPengaduan($judul, $daftar, $filter, $kategori, $scope, $permissions, $aktor, $riwayat, $bisaBuat);
    } elseif ($aksi === 'create' || $aksi === 'edit') {
        $pelapor = $target ?? identitasPelapor($db, $aktor);
        $kategori = $aksi === 'create' ? opsiKategoriPengaduan($db, $permissions)
            : $db->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);
        $nilai = $metode === 'POST' ? dataFormPengaduan($_POST) : ($target ?? []);
        $konten = static fn () => tampilFormPengaduan($nilai, $pelapor, $kategori, $id, $aksi, $pesan, $kembali);
    } elseif ($aksi === 'confirm') {
        $konten = static fn () => tampilKonfirmasiPengaduan($target);
    } else {
        $tanggapan = hasPermission($permissions, 'tanggapan.read') ? tanggapanPengaduan($db, $id, $permissions, $aktor) : null;
        $petugas = [];
        if (berwenangMenangani('assign', $permissions, $aktor, $target)
            && (penangananTersedia('assign', $target) || penangananTersedia('reassign', $target))) {
            $petugas = daftarPetugasAktif($db);
        }
        $konten = static fn () => tampilDetailPengaduan($target, $tanggapan, $permissions, $aktor, $petugas);
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Data pengaduan sedang tidak tersedia. Silakan coba lagi.');
}

$config = require __DIR__ . '/config/app.php';
$bagian = match ($aksi) {
    'create' => 'buat-pengaduan',
    'riwayat' => 'riwayat-pengaduan',
    default => 'pengaduan',
};
renderLayout($config, $pengguna, $permissions, $judul, $konten, $bagian);

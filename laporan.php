<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';
require_once __DIR__ . '/includes/filter.php';
require_once __DIR__ . '/modules/laporan/data.php';

define('TENANTCARE_DASHBOARD', true);
define('TENANTCARE_LAPORAN', true);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/laporan/view.php';

$aksi = nilaiForm($_GET, 'aksi') ?: 'index';
if (!in_array($aksi, ['index', 'cetak', 'csv'], true)) {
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
requirePermission($permissions, 'laporan.view');
$scope = cakupanPengaduan($permissions);
if ($scope === null) {
    requirePermission([], 'pengaduan.read');
}
$semua = $scope === 'semua';
$metode = $aksi === 'index' ? 'GET' : 'POST';
if ($_SERVER['REQUEST_METHOD'] !== $metode) {
    header('Allow: ' . $metode);
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
if ($metode === 'POST' && !csrfValid($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulir tidak valid atau sudah kedaluwarsa.');
}
$config = require __DIR__ . '/config/app.php';
$pesan = null;
try {
    $filter = filterLaporan($metode === 'GET' ? $_GET : $_POST);
} catch (DomainException $e) {
    http_response_code(422);
    $pesan = $e->getMessage();
    $filter = filterLaporan([]);
    if ($aksi !== 'index') {
        exit($pesan);
    }
}

try {
    $sumber = sumberLaporan($filter, $permissions, $aktor);
    if ($aksi === 'csv') {
        $baris = barisLaporan($db, $sumber, $filter, null);
        auditLaporan($db, $aktor, 'Export laporan pengaduan', $filter);
    } else {
        $stats = statistikLaporan($db, $sumber);
        $ringkasan = ringkasanPetugasLaporan($db, $sumber, $semua);
        $halaman = max(1, (int) ceil($stats['total'] / 10));
        $page = min(idPositif($_GET['page'] ?? null) ?? 1, $halaman);
        $baris = barisLaporan($db, $sumber, $filter, $aksi === 'cetak' ? null : ($page - 1) * 10);
        if ($aksi === 'cetak') {
            auditLaporan($db, $aktor, 'Membuka halaman cetak laporan', $filter);
        } else {
            $grafik = grafikLaporan($db, $sumber, $filter);
            $opsi = opsiLaporan($db, $permissions, $aktor);
        }
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Laporan sedang tidak tersedia. Silakan coba lagi.');
}

if ($aksi === 'csv') {
    $nama = 'laporan_pengaduan_' . waktuJakarta()->format('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nama . '"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, kolomLaporan(), ',', '"', '', "\r\n");
    foreach ($baris as $row) {
        fputcsv($output, array_map('amanCsv', selLaporan($row)), ',', '"', '', "\r\n");
    }
    fclose($output);
    exit;
}
if ($aksi === 'cetak') {
    tampilCetakLaporan($config, $pengguna, $filter, $stats, $baris, $ringkasan);
    exit;
}
renderLayout($config, $pengguna, $permissions, 'Laporan Pengaduan', static function () use (
    $filter, $opsi, $pesan, $stats, $grafik, $baris, $ringkasan, $page, $halaman
): void {
    tampilLaporan($filter, $opsi, $pesan, $stats, $grafik, $baris, $ringkasan, $page, $halaman);
}, 'laporan');

function auditLaporan(PDO $db, int $aktor, string $aksi, array $filter): void
{
    kueriTerikat($db, "INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'laporan', ?)",
        [$aktor, $aksi, 'Periode ' . deskripsiPeriode($filter)]);
}

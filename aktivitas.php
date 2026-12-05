<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';
require_once __DIR__ . '/includes/filter.php';

define('TENANTCARE_DASHBOARD', true);
define('TENANTCARE_LOG', true);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/aktivitas/data.php';
require_once __DIR__ . '/modules/aktivitas/view.php';

try {
    $pengguna = wajibMasuk();
    $db = koneksiDatabase();
    $db->exec("SET time_zone = '+07:00'");
    $permissions = getUserPermissions($db, (int) $pengguna['id_user']);
} catch (Throwable) {
    layananSementaraTidakTersedia();
}
requirePermission($permissions, 'log.view');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Log aktivitas hanya dapat dibaca.');
}
$aksi = nilaiForm($_GET, 'aksi') ?: 'index';
try {
    if ($aksi === 'detail') {
        $id = idPositif($_GET['id'] ?? null);
        $row = $id === null ? null : rincianAktivitas($db, $id);
        if (!$row) {
            http_response_code(404);
            exit('Log tidak ditemukan.');
        }
        $konten = static fn () => tampilRincianAktivitas($row);
    } elseif ($aksi === 'index') {
        $pesan = null;
        try {
            $filter = filterAktivitas($_GET);
        } catch (DomainException $e) {
            http_response_code(422);
            $pesan = $e->getMessage();
            $filter = filterAktivitas([]);
        }
        $data = daftarAktivitas($db, $filter, idPositif($_GET['page'] ?? null) ?? 1);
        $konten = static fn () => tampilAktivitas($filter, $data, $pesan);
    } else {
        http_response_code(404);
        exit('Halaman tidak ditemukan.');
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Log aktivitas sedang tidak tersedia. Silakan coba lagi.');
}
$config = require __DIR__ . '/config/app.php';
renderLayout($config, $pengguna, $permissions, 'Log Aktivitas', $konten, 'aktivitas');

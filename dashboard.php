<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

try {
    $pengguna = wajibMasuk();
    $db = koneksiDatabase();
} catch (Throwable) {
    layananSementaraTidakTersedia();
}

try {
    $permissions = getUserPermissions($db, (int) $pengguna['id_user']);
} catch (Throwable) {
    $permissions = [];
}
requirePermission($permissions, 'dashboard.view');

define('TENANTCARE_DASHBOARD', true);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/dashboard/data.php';

$ringkasan = [];
try {
    $data = dataDashboard($db, $pengguna, $permissions);
    $laporan = hasPermission($permissions, 'laporan.view') && cakupanPengaduan($permissions) !== null;
    if ($laporan) {
        define('TENANTCARE_LAPORAN', true);
        require_once __DIR__ . '/includes/filter.php';
        require_once __DIR__ . '/modules/laporan/data.php';
        require_once __DIR__ . '/modules/laporan/view.php';
        $sumber = sumberLaporan(filterLaporan(['periode'=>'semua']), $permissions, (int) $pengguna['id_user']);
        $ringkasan = ringkasanPetugasLaporan($db, $sumber, cakupanPengaduan($permissions) === 'semua');
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Dashboard sedang tidak tersedia. Silakan coba lagi.');
}

$config = require __DIR__ . '/config/app.php';
renderLayout($config, $pengguna, $permissions, 'Dashboard', static function () use ($data, $pengguna, $permissions, $laporan, $ringkasan): void {
    if ($laporan || hasPermission($permissions, 'log.view')) {
        ?>
        <nav class="dashboard-links" aria-label="Laporan dan aktivitas">
            <?php if ($laporan): ?><a href="laporan.php">Laporan Pengaduan</a><?php endif; ?>
            <?php if (hasPermission($permissions, 'log.view')): ?><a href="aktivitas.php">Log Aktivitas</a><?php endif; ?>
        </nav>
        <?php
    }
    if (!in_array($pengguna['nama_role'], ['Administrator', 'Petugas', 'Tenant'], true)) {
        ?>
        <section class="panel">
            <h2>Hak akses akun</h2>
            <ul><?php foreach ($permissions as $kode): ?><li><?= e($kode) ?></li><?php endforeach; ?></ul>
        </section>
        <?php
    }
    if ($pengguna['nama_role'] === 'Tenant' && hasAllPermissions($permissions, 'pengaduan.create', 'pengaduan.view_own')) {
        ?>
        <nav class="dashboard-links" aria-label="Pengaduan Anda"><a href="pengaduan.php?aksi=create">Buat Pengaduan</a></nav>
        <?php
    }
    require __DIR__ . '/modules/dashboard/view.php';
    if ($laporan) {
        tampilRingkasanPetugasLaporan($ringkasan);
    }
});

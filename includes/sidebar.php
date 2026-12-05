<?php
declare(strict_types=1);

if (!defined('TENANTCARE_DASHBOARD')) {
    http_response_code(403);
    exit;
}

?>
<aside id="sidebar" class="sidebar">
    <a class="brand" href="dashboard.php">
        <img src="assets/icons/tenantcare.svg" width="28" height="28" alt="">
        <?= e($config['name']) ?>
    </a>
    <nav aria-label="Navigasi utama">
        <ul class="menu">
            <?php if (hasPermission($permissions, 'dashboard.view')): ?>
                <li><a href="dashboard.php"<?= $bagian === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'users.read')): ?>
                <li><a href="users.php"<?= $bagian === 'users' ? ' aria-current="page"' : '' ?>>Data Pengguna</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'unit.read')): ?>
                <li><a href="unit.php"<?= $bagian === 'unit' ? ' aria-current="page"' : '' ?>>Data Unit Hunian</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'kategori.read')): ?>
                <li><a href="kategori.php"<?= $bagian === 'kategori' ? ' aria-current="page"' : '' ?>>Kategori Pengaduan</a></li>
            <?php endif; ?>
            <?php if ($pengguna['nama_role'] === 'Tenant' && hasAllPermissions($permissions, 'pengaduan.create', 'pengaduan.view_own')): ?>
                <li><a href="pengaduan.php?aksi=create"<?= $bagian === 'buat-pengaduan' ? ' aria-current="page"' : '' ?>>Buat Pengaduan</a></li>
            <?php endif; ?>
            <?php $menuPengaduan = match (cakupanPengaduan($permissions)) {
                'semua' => 'Data Pengaduan',
                'milik' => 'Pengaduan Saya',
                'tugas' => 'Tugas Pengaduan',
                'milik_dan_tugas' => 'Pengaduan',
                default => null,
            }; ?>
            <?php if ($menuPengaduan !== null): ?>
                <li><a href="pengaduan.php"<?= $bagian === 'pengaduan' ? ' aria-current="page"' : '' ?>><?= e($menuPengaduan) ?></a></li>
            <?php endif; ?>
            <?php if (hasAllPermissions($permissions, 'pengaduan.read', 'pengaduan.view_assigned')): ?>
                <li><a href="pengaduan.php?aksi=riwayat"<?= $bagian === 'riwayat-pengaduan' ? ' aria-current="page"' : '' ?>>Riwayat Penanganan</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'roles.manage')): ?>
                <li><a href="roles.php"<?= $bagian === 'roles' ? ' aria-current="page"' : '' ?>>Manajemen Role</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'permissions.manage')): ?>
                <li><a href="roles.php?aksi=matrix"<?= $bagian === 'permissions' ? ' aria-current="page"' : '' ?>>Hak Akses</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'laporan.view') && cakupanPengaduan($permissions) !== null): ?>
                <li><a href="laporan.php"<?= $bagian === 'laporan' ? ' aria-current="page"' : '' ?>>Laporan Pengaduan</a></li>
            <?php endif; ?>
            <?php if (hasPermission($permissions, 'log.view')): ?>
                <li><a href="aktivitas.php"<?= $bagian === 'aktivitas' ? ' aria-current="page"' : '' ?>>Log Aktivitas</a></li>
            <?php endif; ?>
            <li><a href="profil.php"<?= $bagian === 'profil' ? ' aria-current="page"' : '' ?>>Profil Saya</a></li>
        </ul>
    </nav>
    <form class="logout" method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
        <button type="submit">Keluar</button>
    </form>
</aside>

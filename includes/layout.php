<?php
declare(strict_types=1);

if (!defined('TENANTCARE_DASHBOARD')) {
    http_response_code(403);
    exit;
}

function renderLayout(
    array $config,
    array $pengguna,
    array $permissions,
    string $judul,
    callable $konten,
    string $bagian = 'dashboard'
): void
{
    $notifikasi = $_SESSION['notifikasi'] ?? null;
    unset($_SESSION['notifikasi']);
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($judul) ?> | <?= e($config['name']) ?></title>
        <link rel="icon" href="<?= e(urlTenantCare('assets/icons/tenantcare.svg')) ?>" type="image/svg+xml">
        <link rel="stylesheet" href="assets/css/dashboard.css">
        <script src="assets/js/dashboard.js" defer></script>
        <?php if (in_array($bagian, ['users', 'unit', 'kategori', 'pengaduan', 'buat-pengaduan', 'riwayat-pengaduan', 'roles', 'permissions', 'laporan', 'aktivitas', 'profil'], true)): ?>
            <link rel="stylesheet" href="assets/css/users.css">
            <script src="assets/js/konfirmasi-hapus.js" defer></script>
        <?php endif; ?>
        <?php if ($bagian === 'profil'): ?>
            <link rel="stylesheet" href="assets/css/profil.css">
            <script src="assets/js/profil.js" defer></script>
        <?php endif; ?>
        <?php if ($bagian === 'laporan'): ?>
            <link rel="stylesheet" href="assets/css/laporan.css">
            <script src="assets/js/laporan.js" defer></script>
        <?php endif; ?>
        <?php if ($bagian === 'permissions'): ?>
            <link rel="stylesheet" href="assets/css/rbac.css">
            <script src="assets/js/rbac.js" defer></script>
        <?php endif; ?>
        <?php if ($bagian === 'pengaduan'): ?>
            <script src="assets/js/penanganan.js" defer></script>
        <?php endif; ?>
        <?php if ($bagian === 'users'): ?>
            <script src="assets/js/users.js" defer></script>
        <?php endif; ?>
    </head>
    <body>
        <a class="skip-link" href="#konten">Lewati ke konten</a>
        <div class="app-shell">
            <?php require __DIR__ . '/sidebar.php'; ?>
            <div class="workspace">
                <header class="topbar">
                    <button class="menu-toggle" type="button" aria-controls="sidebar" aria-expanded="true" hidden>
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
                            <path d="M4 6h16 M4 12h16 M4 18h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        Menu
                    </button>
                    <nav class="breadcrumb" aria-label="Lokasi">
                        <a href="index.php"><?= e($config['name']) ?></a>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page"><?= e($judul) ?></span>
                    </nav>
                    <details class="menu-akun" id="menu-akun">
                        <summary class="current-user">
                            <span class="avatar-akun" aria-hidden="true"><?= e(inisialNama($pengguna['nama_lengkap'])) ?></span>
                            <span><strong><?= e($pengguna['nama_lengkap']) ?></strong><small><?= e($pengguna['nama_role']) ?></small></span>
                        </summary>
                        <div class="menu-akun-isi">
                            <p>@<?= e($pengguna['username']) ?></p>
                            <a href="profil.php">Profil Saya</a>
                            <?php if (hasPermission($permissions, 'profil.update')): ?>
                                <a href="profil.php#keamanan">Ubah Password</a>
                            <?php endif; ?>
                            <form method="post" action="logout.php">
                                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                                <button type="submit">Keluar</button>
                            </form>
                        </div>
                    </details>
                </header>
                <main id="konten" class="content" tabindex="-1">
                    <?php if ($notifikasi !== null): ?>
                        <p class="notice <?= $notifikasi['jenis'] === 'sukses' ? 'sukses' : 'gagal' ?>"
                            role="<?= $notifikasi['jenis'] === 'sukses' ? 'status' : 'alert' ?>"><?= e($notifikasi['pesan']) ?></p>
                    <?php endif; ?>
                    <?php $konten(); ?>
                </main>
                <footer class="footer"><?= e($config['name']) ?> · <?= e($config['description']) ?></footer>
            </div>
        </div>
    </body>
    </html>
    <?php
}

function renderDialogHapus(string $judul, string $aksi): void
{
    ?>
    <dialog id="dialog-hapus" aria-labelledby="judul-dialog-hapus">
        <h2 id="judul-dialog-hapus"><?= e($judul) ?></h2>
        <p data-pesan-hapus></p>
        <form class="row-actions" method="post" action="<?= e($aksi) ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <button class="action" type="button" data-batal-hapus autofocus>Batal</button>
            <button class="action danger" type="submit">Hapus Permanen</button>
        </form>
    </dialog>
    <?php
}

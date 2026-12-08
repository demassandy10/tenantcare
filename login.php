<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$config = require __DIR__ . '/config/app.php';
$identitas = '';
$pesan = null;
$passwordBerubah = ($_COOKIE['TENANTCARE_PASSWORD_NOTICE'] ?? null) === '1';
if ($passwordBerubah) {
    cookiePemberitahuanPassword(false);
}

try {
    if (sudahMasuk()) {
        arahkan('dashboard.php');
    }

    // Setelah sesi lama berakhir di halaman ini, buat sesi baru untuk formulir.
    if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
        layananSementaraTidakTersedia();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $identitas = is_string($_POST['identitas'] ?? null) ? trim($_POST['identitas']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!csrfValid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            $pesan = 'Formulir tidak valid atau sudah kedaluwarsa. Silakan coba lagi.';
        } elseif ($identitas === '' || $password === '' || strlen($identitas) > 254 || strlen($password) > 1024
            || preg_match('/[\x00-\x1f\x7f]/', $identitas) || str_contains($password, "\0")) {
            http_response_code(422);
            $pesan = 'Masukkan username atau email dan kata sandi yang valid.';
        } else {
            $pesan = prosesMasuk($identitas, $password);
            if ($pesan === null) {
                arahkan('dashboard.php');
            }
            if (http_response_code() !== 429) {
                http_response_code(422);
            }
        }
    }
} catch (Throwable) {
    layananSementaraTidakTersedia();
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | <?= e($config['name']) ?></title>
    <link rel="icon" href="<?= e(urlTenantCare('assets/icons/selahuni.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/login.js" defer></script>
</head>
<body class="entry-page">
    <main class="entry-shell">
        <aside class="entry-visual" aria-label="Alur pengaduan">
            <div class="building-pattern" aria-hidden="true"></div>
            <ol class="entry-steps">
                <li>Laporkan masalah</li>
                <li>Pantau penanganan</li>
                <li>Lihat penyelesaian</li>
            </ol>
        </aside>
        <section class="auth-card" aria-labelledby="login-title">
            <a class="brand" href="beranda.php"><img src="assets/icons/selahuni.svg" width="32" height="32" alt=""><?= e($config['name']) ?></a>
            <h1 id="login-title">Masuk ke ruang hunian</h1>
            <?php if ($passwordBerubah): ?>
                <p role="status">Password berhasil diubah. Silakan masuk kembali.</p>
            <?php endif; ?>
            <?php if ($pesan !== null): ?>
                <p class="error" role="alert"><?= e($pesan) ?></p>
            <?php endif; ?>
            <form method="post" action="login.php">
                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                <div class="field">
                    <label for="identitas">Username atau email</label>
                    <input id="identitas" name="identitas" autocomplete="username" maxlength="254"
                        value="<?= e($identitas) ?>" required>
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="password-field">
                        <input id="password" type="password" name="password" autocomplete="current-password" required>
                        <button id="toggle-password" class="toggle" type="button" aria-controls="password" hidden>Tampilkan</button>
                    </div>
                </div>
                <button class="primary" type="submit">Masuk</button>
            </form>
        </section>
    </main>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/runtime.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($kodeError, $judulError, $pesanError)) {
    http_response_code(403);
    exit;
}

http_response_code($kodeError);
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $kodeError ?> · <?= e($judulError) ?> | TenantCare</title>
    <link rel="icon" href="<?= e(urlTenantCare('assets/icons/tenantcare.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(urlTenantCare('assets/css/login.css')) ?>">
</head>
<body>
    <main class="auth-card">
        <img src="<?= e(urlTenantCare('assets/icons/tenantcare.svg')) ?>" width="40" height="40" alt="">
        <p class="brand">TenantCare</p>
        <h1><?= $kodeError ?> · <?= e($judulError) ?></h1>
        <p><?= e($pesanError) ?></p>
        <p><a href="<?= e(urlTenantCare()) ?>">Kembali ke TenantCare</a></p>
        <?php if (isset($_SESSION['pengguna']) && function_exists('tokenCsrf')): ?>
            <form method="post" action="<?= e(urlTenantCare('logout.php')) ?>">
                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                <button class="primary" type="submit">Keluar</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>

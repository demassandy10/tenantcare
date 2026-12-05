<?php
declare(strict_types=1);

require_once __DIR__ . '/config/runtime.php';
$config = require __DIR__ . '/config/app.php';
$appName = htmlspecialchars($config['name'], ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $appName ?> | Pengaduan Penghuni</title>
    <link rel="icon" href="assets/icons/tenantcare.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="welcome">
        <header class="brand"><img src="assets/icons/tenantcare.svg" width="32" height="32" alt=""><?= $appName ?></header>
        <section aria-labelledby="page-title">
            <h1 id="page-title">Pengaduan penghuni apartemen</h1>
            <p>TenantCare membantu penghuni menyampaikan pengaduan kepada pengelola dan memantau penyelesaiannya.</p>
            <p><a href="login.php">Masuk ke TenantCare</a></p>
        </section>
    </main>
</body>
</html>

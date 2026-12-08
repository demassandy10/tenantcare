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
    <link rel="icon" href="assets/icons/selahuni.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="entry-page">
    <main class="entry-shell entry-home">
        <section class="welcome-copy" aria-labelledby="page-title">
            <div class="brand"><img src="assets/icons/selahuni.svg" width="36" height="36" alt=""><?= $appName ?></div>
            <h1 id="page-title">Ruang pengaduan penghuni</h1>
            <p>Sampaikan masalah di apartemen kepada pengelola dan lihat perkembangan penanganannya.</p>
            <a class="entry-link" href="login.php">Masuk ke SelaHuni <span aria-hidden="true">?</span></a>
        </section>
        <div class="entry-visual" aria-hidden="true"><div class="building-pattern"></div></div>
    </main>
</body>
</html>

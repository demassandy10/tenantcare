<?php
declare(strict_types=1);

require_once __DIR__ . '/runtime.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

$https = httpsTenantCare();
$configSesi = pengaturanTenantCare();
if (PHP_SAPI !== 'cli' && $configSesi['environment'] === 'production' && !$https) {
    $kodeError = 403;
    $judulError = 'HTTPS diperlukan';
    $pesanError = 'Buka TenantCare melalui alamat HTTPS yang diberikan pengelola.';
    require __DIR__ . '/../errors/view.php';
    exit;
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

session_name('TENANTCARESESSID');
session_set_cookie_params([
    'path' => $configSesi['base_url'],
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
header('Cache-Control: no-store');
if (!session_start()) {
    http_response_code(503);
    exit('Layanan autentikasi sedang tidak tersedia. Silakan coba lagi.');
}

<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(static function (Throwable $e): void {
    error_log('TenantCare: kesalahan internal (' . get_class($e) . ').');
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "TenantCare: konfigurasi atau operasi tidak tersedia.\n");
        exit(1);
    }
    try {
        pengaturanTenantCare();
        require __DIR__ . '/../errors/500.php';
        return;
    } catch (Throwable) {
        // Konfigurasi yang belum valid tidak boleh ikut ditampilkan.
    }
    http_response_code(500);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="id"><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>500 | TenantCare</title><body><main><h1>500 · Layanan sementara tidak tersedia</h1>'
        . '<p>Silakan coba lagi dalam beberapa saat.</p><p><a href="index.php">Kembali ke TenantCare</a></p></main></body></html>';
});

function pengaturanTenantCare(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $privat = [];
    $lokasi = getenv('TENANTCARE_CONFIG');
    if ($lokasi !== false && $lokasi !== '') {
        $file = realpath($lokasi);
        $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $insideWeb = $root !== '' && $file !== false && str_starts_with(
            strtolower(str_replace('\\', '/', $file)),
            strtolower(rtrim(str_replace('\\', '/', $root), '/') . '/')
        );
        if ($file === false || !is_file($file) || $insideWeb) {
            throw new RuntimeException('Konfigurasi privat harus berada di luar document root.');
        }
        $privat = require $file;
        if (!is_array($privat)) {
            throw new RuntimeException('Konfigurasi privat tidak valid.');
        }
    }

    $mode = __DIR__ . '/deployment-mode.php';
    $defaultEnv = is_file($mode) ? require $mode : 'local';
    $environment = envTenantCare('TENANTCARE_ENV', $privat['environment'] ?? $defaultEnv);
    if (!in_array($environment, ['local', 'production'], true)) {
        throw new RuntimeException('Environment tidak valid.');
    }
    $base = envTenantCare('TENANTCARE_BASE_URL', $privat['base_url'] ?? '');
    if ($base === '') {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        $base = dirname($script);
        if (str_ends_with($base, '/errors')) {
            $base = dirname($base);
        }
        $base = $base === '.' ? '/' : $base;
    }
    if (!preg_match('#\A/(?:[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*/)*[A-Za-z0-9_.-]*\z#', $base)
        || preg_match('#(?:^|/)\.{1,2}(?:/|$)#', $base)) {
        throw new RuntimeException('BASE_URL tidak valid.');
    }
    return $config = ['environment' => $environment, 'base_url' => rtrim($base, '/') . '/', 'database' => $privat['database'] ?? []];
}

function envTenantCare(string $nama, string $default = ''): string
{
    $nilai = getenv($nama);
    return $nilai === false ? $default : $nilai;
}

function urlTenantCare(string $rute = ''): string
{
    return pengaturanTenantCare()['base_url'] . $rute;
}

function httpsTenantCare(): bool
{
    return isset($_SERVER['HTTPS']) && in_array(strtolower((string) $_SERVER['HTTPS']), ['on', '1'], true);
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/runtime.php';

function koneksiDatabase(): PDO
{
    $runtime = pengaturanTenantCare();
    $local = $runtime['environment'] === 'local';
    $config = $local ? require __DIR__ . '/database.example.php' : [];
    $configLokal = __DIR__ . '/database.local.php';

    if ($local && is_file($configLokal)) {
        $config = array_replace($config, require $configLokal);
    }
    $config = array_replace($config, $runtime['database']);
    foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
        $config[$key] = envTenantCare('TENANTCARE_DB_' . strtoupper($key), (string) ($config[$key] ?? ''));
    }
    $port = filter_var($config['port'], FILTER_VALIDATE_INT, ['options' => ['min_range'=>1, 'max_range'=>65535]]);
    if ($port === false || !preg_match('/\A[A-Za-z0-9_.:\[\]-]+\z/', $config['host'])
        || !preg_match('/\A[A-Za-z0-9_.-]+\z/', $config['database'])
        || $config['username'] === '' || (!$local && (strcasecmp($config['username'], 'root') === 0 || $config['password'] === ''))) {
        throw new RuntimeException('Konfigurasi database belum lengkap.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $port,
        $config['database']
    );

    try {
        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException) {
        throw new RuntimeException('Koneksi database tidak tersedia.');
    }
}

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

try {
    $mode = $argv[1] ?? '';
    $folder = isset($argv[2]) ? realpath($argv[2]) : false;
    $paket = realpath(dirname(__DIR__));
    $normal = static fn (string $path): string => strtolower(str_replace('\\', '/', $path));
    if (!in_array($mode, ['demo','admin'], true) || $folder === false || !is_dir($folder)
        || $folder === $paket || str_starts_with($normal($folder) . '/', $normal($paket) . '/')) {
        throw new RuntimeException('Gunakan: php siapkan-akun.php demo|admin DIREKTORI_PRIVAT_DI_LUAR_PROYEK');
    }
    $nama = $mode === 'demo' ? ['admin','petugas','petugas2','tenant','tenant2','tenant3'] : ['pengelola'];
    $akun = [];
    $hash = [];
    foreach ($nama as $user) {
        $password = bin2hex(random_bytes(18)) . '!A';
        $akun[$user] = $password;
        $hash[] = password_hash($password, PASSWORD_DEFAULT);
    }
    if ($mode === 'demo') {
        $template = file_get_contents(__DIR__ . '/demo.template.sql');
        if ($template === false) {
            throw new RuntimeException('Template demo tidak tersedia.');
        }
        $sql = str_replace(array_map(static fn (int $i): string => '__HASH_DEMO_' . $i . '__', range(1, 6)), $hash, $template);
    } else {
        $sql = "INSERT INTO users (id_role,nama_lengkap,username,email,password)\n"
            . "SELECT id_role,'Pengelola TenantCare','pengelola','pengelola@tenantcare.example','" . $hash[0]
            . "' FROM roles WHERE nama_role='Administrator';\n";
    }

    $sqlFile = $folder . DIRECTORY_SEPARATOR . 'tenantcare-' . $mode . '-privat.sql';
    $akunFile = $folder . DIRECTORY_SEPARATOR . 'tenantcare-' . $mode . '-akun.txt';
    if (file_exists($sqlFile) || file_exists($akunFile)) {
        throw new RuntimeException('File keluaran sudah ada. Pilih direktori privat lain.');
    }

    umask(0077);
    $dibuat = [];
    try {
        $daftar = '';
        foreach ($akun as $user => $password) {
            $daftar .= "$user\t$password\n";
        }
        foreach ([$sqlFile => $sql, $akunFile => $daftar] as $path => $isi) {
            $handle = fopen($path, 'xb');
            if ($handle === false) {
                throw new RuntimeException('Gagal membuat file keluaran.');
            }
            $dibuat[] = $path;
            try {
                if (fwrite($handle, $isi) !== strlen($isi)) {
                    throw new RuntimeException('Gagal menulis file keluaran.');
                }
            } finally {
                fclose($handle);
            }
        }
    } catch (Throwable $e) {
        foreach ($dibuat as $path) {
            unlink($path);
        }
        throw $e;
    }
    echo "SQL dan daftar akun dibuat di direktori privat yang dipilih.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Penyiapan akun gagal. Pastikan argumen benar dan direktori privat dapat ditulis.\n");
    exit(1);
}

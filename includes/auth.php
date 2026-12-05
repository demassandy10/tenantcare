<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/batas-percobaan.php';

const BATAS_IDLE = 1800;
const BATAS_LOGIN = 5;
const JENDELA_LOGIN = 300;
const PESAN_LOGIN_GAGAL = 'Identitas atau kata sandi tidak valid, atau akun tidak dapat digunakan.';

// Hash pengganti untuk menyamakan pekerjaan verifikasi saat akun tidak ditemukan.
const HASH_PENGGANTI = '$2y$10$T/Vg7mioeIKgOCWrvGDu6.M6DPmn0MlKtSuQTllT9Z1HiXrwkfqNa';

function simpanPengguna(array $row): array
{
    unset($row['status_akun'], $row['password']);
    $row['aktivitas_terakhir'] = time();
    $_SESSION['pengguna'] = $row;
    return $row;
}

function penggunaAktif(): ?array
{
    $pengguna = $_SESSION['pengguna'] ?? null;
    if ($pengguna === null) {
        return null;
    }
    if (time() - $pengguna['aktivitas_terakhir'] >= BATAS_IDLE) {
        akhiriSesi();
        return null;
    }

    $db = koneksiDatabase();
    $stmt = $db->prepare(
        'SELECT u.id_user, u.id_role, u.nama_lengkap, u.username, u.status_akun, r.nama_role
         FROM users u JOIN roles r ON r.id_role = u.id_role
         WHERE u.id_user = ?'
    );
    $stmt->execute([$pengguna['id_user']]);
    $row = $stmt->fetch();
    if (!$row || $row['status_akun'] !== 'Aktif') {
        akhiriSesi();
        return null;
    }

    return simpanPengguna($row);
}

function sudahMasuk(): bool
{
    return penggunaAktif() !== null;
}

function wajibMasuk(): array
{
    $pengguna = penggunaAktif();
    if ($pengguna === null) {
        arahkan('login.php');
    }
    return $pengguna;
}

function akhiriSesi(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
}

function catatAutentikasi(PDO $db, int $idUser, string $aktivitas): void
{
    $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul) VALUES (?, ?, 'autentikasi')");
    $stmt->execute([$idUser, $aktivitas]);
}

function cookiePemberitahuanPassword(bool $aktif): void
{
    $opsi = session_get_cookie_params();
    unset($opsi['lifetime']);
    $opsi['expires'] = time() + ($aktif ? 90 : -3600);
    setcookie('TENANTCARE_PASSWORD_NOTICE', $aktif ? '1' : '', $opsi);
}

function prosesMasuk(string $identitas, string $password): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    try {
        return denganBatasPercobaan('', $ip, BATAS_LOGIN, JENDELA_LOGIN, static function (callable $catatGagal) use ($identitas, $password): ?string {
            $db = koneksiDatabase();
            $stmt = $db->prepare(
                'SELECT u.id_user, u.id_role, u.nama_lengkap, u.username, u.password, u.status_akun, r.nama_role
                 FROM users u JOIN roles r ON r.id_role = u.id_role
                 WHERE u.username = ? OR u.email = ?
                 ORDER BY (u.username = ?) DESC LIMIT 1'
            );
            $stmt->execute([$identitas, $identitas, $identitas]);
            $row = $stmt->fetch();
            $cocok = password_verify($password, $row['password'] ?? HASH_PENGGANTI);
            if (!$row || !$cocok || $row['status_akun'] !== 'Aktif') {
                $catatGagal();
                return PESAN_LOGIN_GAGAL;
            }
    
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Gagal memperbarui sesi.');
            }
            catatAutentikasi($db, (int) $row['id_user'], 'Login berhasil');
            $_SESSION = [];
            simpanPengguna($row);
            return null;
        });
    } catch (PercobaanDibatasi $e) {
        http_response_code(429);
        header('Retry-After: ' . $e->getCode());
        return 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam beberapa menit.';
    }
}

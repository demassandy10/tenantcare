<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

define('TENANTCARE_DASHBOARD', true);
define('TENANTCARE_PROFIL', true);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/profil/data.php';
require_once __DIR__ . '/modules/profil/view.php';

$aksi = nilaiForm($_GET, 'aksi') ?: 'index';
if (!in_array($aksi, ['index', 'edit', 'password'], true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}
try {
    $pengguna = wajibMasuk();
    $id = (int) $pengguna['id_user'];
    $db = koneksiDatabase();
    $permissions = getUserPermissions($db, $id);
} catch (Throwable) {
    layananSementaraTidakTersedia();
}

$metode = $aksi === 'index' ? 'GET' : 'POST';
if ($aksi !== 'index') {
    requirePermission($permissions, 'profil.update');
}
if ($_SERVER['REQUEST_METHOD'] !== $metode) {
    header('Allow: ' . $metode);
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
if (array_diff_key($_GET, ['aksi'=>true]) !== []) {
    http_response_code(400);
    exit('Parameter profil tidak valid.');
}
if ($metode === 'POST' && !csrfValid($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulir tidak valid atau sudah kedaluwarsa.');
}

$pesan = null;
$nilai = null;
try {
    if ($metode === 'POST') {
        try {
            simpanProfil($db, $id, $aksi, $_POST);
            if ($aksi === 'password') {
                akhiriSesi();
                cookiePemberitahuanPassword(true);
                arahkan('login.php');
            }
            $_SESSION['notifikasi'] = ['jenis'=>'sukses', 'pesan'=>'Profil berhasil diperbarui.'];
            arahkan('profil.php');
        } catch (PercobaanDibatasi $e) {
            http_response_code(429);
            header('Retry-After: ' . $e->getCode());
            $pesan = 'Terlalu banyak percobaan password saat ini. Silakan coba lagi dalam beberapa menit.';
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], 'profil.update');
            }
            http_response_code(422);
            $pesan = $e->getMessage();
            if ($aksi === 'edit') {
                $nilai = array_map(static fn ($k) => nilaiForm($_POST, $k), array_combine(KOLOM_PROFIL, KOLOM_PROFIL));
            }
        }
    }
    $profil = bacaProfil($db, $id);
    if (!$profil) {
        akhiriSesi();
        arahkan('login.php');
    }
    $stmt = $db->query('SELECT kode_permission, nama_permission FROM permissions ORDER BY modul, kode_permission');
    $namaIzin = array_intersect_key($stmt->fetchAll(PDO::FETCH_KEY_PAIR), array_flip($permissions));
} catch (Throwable) {
    http_response_code(503);
    exit('Profil sedang tidak tersedia. Silakan coba lagi.');
}

$config = require __DIR__ . '/config/app.php';
renderLayout($config, $pengguna, $permissions, 'Profil Saya', static function () use ($profil, $namaIzin, $permissions, $pesan, $aksi, $nilai): void {
    tampilProfil($profil, $namaIzin, hasPermission($permissions, 'profil.update'), $pesan, $aksi, $nilai ?? $profil);
}, 'profil');

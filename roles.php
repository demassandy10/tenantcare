<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/rbac.php';

define('TENANTCARE_DASHBOARD', true);
define('TENANTCARE_RBAC_MANAGE', true);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/modules/roles/data.php';
require_once __DIR__ . '/modules/roles/view.php';

$aksi = nilaiForm($_GET, 'aksi') ?: 'index';
if (!in_array($aksi, ['index', 'detail', 'create', 'edit', 'confirm', 'delete', 'matrix'], true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}
$wajib = $aksi === 'matrix' ? 'permissions.manage' : 'roles.manage';
try {
    $pengguna = wajibMasuk();
    $aktor = (int) $pengguna['id_user'];
    $roleAktor = (int) $pengguna['id_role'];
    $db = koneksiDatabase();
    $permissions = getUserPermissions($db, $aktor);
} catch (Throwable) {
    layananSementaraTidakTersedia();
}
requirePermission($permissions, $wajib);

$metode = $_SERVER['REQUEST_METHOD'];
$allowed = match ($aksi) {
    'delete' => ['POST'],
    'create', 'edit', 'matrix' => ['GET', 'POST'],
    default => ['GET'],
};
if (!in_array($metode, $allowed, true)) {
    header('Allow: ' . implode(', ', $allowed));
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
if ($metode === 'POST' && !csrfValid($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulir tidak valid atau sudah kedaluwarsa.');
}

$id = idPositif($_GET['id'] ?? null);
if ((in_array($aksi, ['detail', 'edit', 'confirm', 'delete'], true) || $metode === 'POST' && $aksi === 'matrix')
    && $id === null) {
    http_response_code(404);
    exit('Role tidak ditemukan.');
}
$pesan = null;
$kembali = $aksi === 'matrix' ? 'roles.php?aksi=matrix&id=' . $id : 'roles.php';
try {
    if ($metode === 'POST') {
        try {
            $hasil = simpanRole($db, $aksi, $aksi === 'create' ? null : $id, $aktor, $_POST);
            $_SESSION['notifikasi'] = ['jenis' => 'sukses', 'pesan' => $hasil];
            arahkan($kembali);
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                requirePermission([], $wajib);
            }
            if ($e->getCode() === 404) {
                http_response_code(404);
                exit('Role tidak ditemukan.');
            }
            if ($aksi === 'delete') {
                $_SESSION['notifikasi'] = ['jenis' => 'gagal', 'pesan' => $e->getMessage()];
                arahkan($kembali);
            }
            http_response_code(422);
            $pesan = $e->getMessage();
        }
    }

    $role = $id !== null && in_array($aksi, ['detail', 'edit', 'confirm', 'matrix'], true) ? rincianRole($db, $id) : null;
    if (($id !== null && $aksi === 'matrix' || in_array($aksi, ['detail', 'edit', 'confirm'], true)) && $role === null) {
        http_response_code(404);
        exit('Role tidak ditemukan.');
    }
    $judul = match ($aksi) {
        'create' => 'Tambah Role',
        'edit' => 'Edit Role',
        'detail' => 'Detail Role',
        'confirm' => 'Hapus Role',
        'matrix' => 'Hak Akses',
        default => 'Manajemen Role',
    };

    if ($aksi === 'index') {
        $q = mb_substr(nilaiForm($_GET, 'q'), 0, 50);
        $baris = daftarRole($db, $q);
        $total = (int) $db->query('SELECT COUNT(*) FROM roles')->fetchColumn();
        $bawaan = (int) $db->query("SELECT COUNT(*) FROM roles WHERE nama_role IN ('Administrator','Petugas','Tenant')")->fetchColumn();
        $stats = ['Total role' => $total, 'Role bawaan' => $bawaan, 'Role tambahan' => $total - $bawaan,
            'Total permission' => (int) $db->query('SELECT COUNT(*) FROM permissions')->fetchColumn()];
        $konten = static fn () => tampilDaftarRole($baris, $stats, $q, $permissions);
    } elseif ($aksi === 'matrix') {
        $roles = $db->query('SELECT id_role, nama_role FROM roles ORDER BY nama_role')->fetchAll(PDO::FETCH_KEY_PAIR);
        $grup = $role === null ? [] : grupIzin(katalogIzin($db));
        $terpilih = $role === null ? [] : izinRoleTerpilih($db, $id);
        $konten = static fn () => tampilMatriksRole($roles, $role, $grup, $terpilih, $permissions, $roleAktor, $pesan);
    } elseif ($aksi === 'create' || $aksi === 'edit') {
        $nilai = $metode === 'POST' ? $_POST : ($role ?? []);
        $konten = static fn () => tampilFormRole($nilai, $role, $aksi, $pesan);
    } elseif ($aksi === 'confirm') {
        if (in_array($role['nama_role'], ROLE_BAWAAN, true)) {
            $_SESSION['notifikasi'] = ['jenis'=>'gagal', 'pesan'=>'Role bawaan tidak dapat dihapus.'];
            arahkan('roles.php');
        }
        $konten = static fn () => tampilKonfirmasiRole($role);
    } else {
        $katalog = katalogIzin($db);
        $punya = array_intersect_key($katalog, array_flip(izinRoleTerpilih($db, $id)));
        $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE id_role = ?');
        $stmt->execute([$id]);
        $jumlah = (int) $stmt->fetchColumn();
        $akun = null;
        if (hasPermission($permissions, 'users.read')) {
            $stmt = $db->prepare('SELECT id_user, nama_lengkap FROM users WHERE id_role = ? ORDER BY nama_lengkap');
            $stmt->execute([$id]);
            $akun = $stmt->fetchAll();
        }
        $konten = static fn () => tampilDetailRole($role, $jumlah, $punya, $akun, $permissions);
    }
} catch (Throwable) {
    http_response_code(503);
    exit('Data RBAC sedang tidak tersedia. Silakan coba lagi.');
}

$config = require __DIR__ . '/config/app.php';
renderLayout($config, $pengguna, $permissions, $judul, $konten, $aksi === 'matrix' ? 'permissions' : 'roles');

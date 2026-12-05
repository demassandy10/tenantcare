<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function getUserPermissions(PDO $db, int $idUser): array
{
    $stmt = $db->prepare(
        "SELECT p.kode_permission
         FROM users u
         JOIN roles r ON r.id_role = u.id_role
         JOIN role_permissions rp ON rp.id_role = r.id_role
         JOIN permissions p ON p.id_permission = rp.id_permission
         WHERE u.id_user = ? AND u.status_akun = 'Aktif'"
    );
    $stmt->execute([$idUser]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function hasPermission(array $permissions, string $code): bool
{
    return in_array($code, $permissions, true);
}

function hasAnyPermission(array $permissions, string ...$codes): bool
{
    return array_intersect($codes, $permissions) !== [];
}

function hasAllPermissions(array $permissions, string ...$codes): bool
{
    return $codes !== [] && array_diff($codes, $permissions) === [];
}

function requirePermission(array $permissions, string $code): void
{
    if (!hasPermission($permissions, $code)) {
        http_response_code(403);
        require __DIR__ . '/../errors/403.php';
        exit;
    }
}

function cakupanPengaduan(array $permissions): ?string
{
    if (!hasPermission($permissions, 'pengaduan.read')) {
        return null;
    }
    if (hasPermission($permissions, 'pengaduan.view_all')) {
        return 'semua';
    }

    $milik = hasPermission($permissions, 'pengaduan.view_own');
    $tugas = hasPermission($permissions, 'pengaduan.view_assigned');

    return match (true) {
        $milik && $tugas => 'milik_dan_tugas',
        $milik => 'milik',
        $tugas => 'tugas',
        default => null,
    };
}

// Query pemanggil memakai alias p untuk tabel pengaduan.
function filterPengaduan(array $permissions, int $idUser): array
{
    return match (cakupanPengaduan($permissions)) {
        'semua' => ['1 = 1', []],
        'milik' => ['p.id_tenant = ?', [$idUser]],
        'tugas' => ['p.id_petugas = ?', [$idUser]],
        'milik_dan_tugas' => ['(p.id_tenant = ? OR p.id_petugas = ?)', [$idUser, $idUser]],
        default => ['1 = 0', []],
    };
}

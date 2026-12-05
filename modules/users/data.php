<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/validasi-akun.php';

if (!defined('TENANTCARE_USERS')) {
    http_response_code(403);
    exit;
}

function cariPengguna(PDO $db, int $id, bool $kunci = false): ?array
{
    $stmt = $db->prepare(
        'SELECT u.id_user, u.id_role, u.id_unit, u.nama_lengkap, u.username, u.email, u.no_hp,
                u.status_akun, u.created_at, u.updated_at, r.nama_role, hu.nomor_unit
         FROM users u JOIN roles r USING (id_role) LEFT JOIN unit hu USING (id_unit)
         WHERE u.id_user = ?' . ($kunci ? ' FOR UPDATE' : '')
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function izinPerRole(PDO $db): array
{
    return $db->query(
        'SELECT rp.id_role, p.kode_permission FROM role_permissions rp
         JOIN permissions p USING (id_permission)'
    )->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
}

function bolehKelolaRole(array $izinAktor, array $izinRole, string $namaRole): bool
{
    if (hasAllPermissions($izinAktor, 'pengaduan.read', 'pengaduan.view_all')) {
        // Untuk role operasional bawaan saja, akses semua mencakup cakupan bacanya.
        if ($namaRole === 'Tenant') {
            $izinAktor[] = 'pengaduan.view_own';
        } elseif ($namaRole === 'Petugas') {
            $izinAktor[] = 'pengaduan.view_assigned';
        }
    }
    return array_diff($izinRole, $izinAktor) === [];
}

function daftarPengguna(PDO $db, array $filter): array
{
    $kondisi = [];
    $parameter = [];
    if ($filter['q'] !== '') {
        $kondisi[] = '(LOCATE(?, u.nama_lengkap) > 0 OR LOCATE(?, u.username) > 0 OR LOCATE(?, u.email) > 0)';
        $parameter = array_fill(0, 3, $filter['q']);
    }
    if ($filter['role'] !== null) {
        $kondisi[] = 'u.id_role = ?';
        $parameter[] = $filter['role'];
    }
    if ($filter['status'] !== '') {
        $kondisi[] = 'u.status_akun = ?';
        $parameter[] = $filter['status'];
    }
    $where = $kondisi === [] ? '' : ' WHERE ' . implode(' AND ', $kondisi);
    $stmt = $db->prepare('SELECT COUNT(*) FROM users u' . $where);
    $stmt->execute($parameter);
    $total = (int) $stmt->fetchColumn();
    $halaman = max(1, (int) ceil($total / 10));
    $page = min($filter['page'], $halaman);
    $offset = ($page - 1) * 10;
    $stmt = $db->prepare(
        'SELECT u.id_user, u.nama_lengkap, u.username, u.email, u.no_hp, r.nama_role, hu.nomor_unit, u.status_akun
         FROM users u JOIN roles r USING (id_role) LEFT JOIN unit hu USING (id_unit)'
        . $where . ' ORDER BY u.id_user DESC LIMIT 10 OFFSET ' . $offset
    );
    $stmt->execute($parameter);

    $statistik = $db->query(
        "SELECT COUNT(*) AS total,
                COUNT(CASE WHEN r.nama_role = 'Administrator' THEN 1 END) AS admin,
                COUNT(CASE WHEN r.nama_role = 'Petugas' THEN 1 END) AS petugas,
                COUNT(CASE WHEN r.nama_role = 'Tenant' THEN 1 END) AS tenant
         FROM users u JOIN roles r USING (id_role)"
    )->fetch();

    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page,
        'halaman' => $halaman, 'statistik' => $statistik];
}

function adaRelasi(PDO $db, int $id, string $jenis): bool
{
    $query = match ($jenis) {
        'tenant' => 'SELECT 1 FROM pengaduan WHERE id_tenant = ? LIMIT 1',
        'petugas' => 'SELECT 1 FROM pengaduan WHERE id_petugas = ? LIMIT 1',
        'tanggapan' => 'SELECT 1 FROM tanggapan WHERE id_user = ? LIMIT 1',
        'aktivitas' => 'SELECT 1 FROM log_aktivitas WHERE id_user = ? LIMIT 1',
    };
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    return $stmt->fetchColumn() !== false;
}

function lindungiAdministratorTerakhir(PDO $db, array $target): void
{
    if ($target['nama_role'] !== 'Administrator' || $target['status_akun'] !== 'Aktif') {
        return;
    }
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE id_role = ? AND status_akun = 'Aktif'");
    $stmt->execute([$target['id_role']]);
    if ((int) $stmt->fetchColumn() <= 1) {
        throw new DomainException('Administrator aktif terakhir harus tetap tersedia.');
    }
}

function dataFormPengguna(array $input): array
{
    $fields = ['nama_lengkap', 'username', 'email', 'no_hp', 'id_role', 'id_unit', 'status_akun'];
    $values = [];
    foreach ($fields as $field) {
        $values[$field] = nilaiForm($input, $field);
    }
    return $values;
}

function validasiPengguna(PDO $db, array $nilai, array $input, ?array $target, array $roles): array
{
    validasiIdentitasAkun($db, $nilai, (int) ($target['id_user'] ?? 0));

    $idRole = idPositif($nilai['id_role']);
    if ($idRole === null || !isset($roles[$idRole])) {
        throw new DomainException('Pilih role yang tersedia.');
    }
    $idUnit = null;
    if ($roles[$idRole] === 'Tenant') {
        $idUnit = idPositif($nilai['id_unit']);
        $stmt = $db->prepare('SELECT 1 FROM unit WHERE id_unit = ?');
        $stmt->execute([$idUnit]);
        if ($stmt->fetchColumn() === false) {
            throw new DomainException('Tenant wajib memiliki unit hunian yang tersedia.');
        }
    }
    if (!in_array($nilai['status_akun'], ['Aktif', 'Nonaktif'], true)) {
        throw new DomainException('Pilih status akun yang valid.');
    }

    $password = $input['password'] ?? '';
    $konfirmasi = $input['konfirmasi_password'] ?? '';
    if (!is_string($password) || !is_string($konfirmasi) || $password !== $konfirmasi) {
        throw new DomainException('Password dan konfirmasinya harus sama.');
    }
    if ($target === null || $password !== '') {
        validasiPasswordBaru($password);
    }

    return [$idRole, $idUnit, $password === '' ? null : password_hash($password, PASSWORD_DEFAULT)];
}

function catatPengelolaanPengguna(PDO $db, int $aktor, string $aktivitas, int $idTarget, string $rincian = ''): void
{
    $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'users', ?)");
    $stmt->execute([$aktor, $aktivitas, 'ID pengguna ' . $idTarget . $rincian]);
}

function ubahDataPengguna(PDO $db, int $aktor, string $aksi, ?int $idTarget, array $input): string
{
    $db->beginTransaction();
    try {
        // Urutan penguncian yang sama untuk setiap tulis menjaga pemeriksaan admin terakhir.
        $roles = $db->query('SELECT id_role, nama_role FROM roles ORDER BY id_role FOR UPDATE')->fetchAll(PDO::FETCH_KEY_PAIR);
        $permissions = getUserPermissions($db, $aktor);
        $izinRole = izinPerRole($db);
        if (!hasPermission($permissions, 'users.' . $aksi)) {
            throw new DomainException('Akun Anda tidak memiliki izin untuk tindakan ini.', 403);
        }
        $target = $idTarget === null ? null : cariPengguna($db, $idTarget, true);
        if ($aksi !== 'create' && $target === null) {
            throw new DomainException('Pengguna tidak ditemukan.', 404);
        }
        if ($target !== null && !bolehKelolaRole($permissions, $izinRole[$target['id_role']] ?? [], $target['nama_role'])) {
            throw new DomainException('Akun Anda tidak dapat mengelola role pengguna ini.', 403);
        }

        if ($aksi === 'delete') {
            if ($idTarget === $aktor) {
                throw new DomainException('Anda tidak dapat menghapus akun sendiri.');
            }
            lindungiAdministratorTerakhir($db, $target);
            foreach (['tenant', 'petugas', 'tanggapan', 'aktivitas'] as $jenis) {
                if (adaRelasi($db, $idTarget, $jenis)) {
                    throw new DomainException('Akun memiliki riwayat terkait. Nonaktifkan akun untuk mempertahankan riwayat.');
                }
            }
            $stmt = $db->prepare('DELETE FROM users WHERE id_user = ?');
            $stmt->execute([$idTarget]);
            catatPengelolaanPengguna($db, $aktor, 'Menghapus pengguna', $idTarget);
            $db->commit();
            return 'Pengguna berhasil dihapus.';
        }

        $nilai = dataFormPengguna($input);
        [$idRole, $idUnit, $hash] = validasiPengguna($db, $nilai, $input, $target, $roles);
        if ($idTarget === $aktor && $idRole !== (int) $target['id_role']) {
            throw new DomainException('Role akun sendiri tidak dapat diubah.', 403);
        }
        if (!bolehKelolaRole($permissions, $izinRole[$idRole] ?? [], $roles[$idRole])) {
            throw new DomainException('Akun Anda tidak dapat memberikan role tersebut.', 403);
        }
        $params = [$nilai['nama_lengkap'], $nilai['username'], $nilai['email'], $nilai['no_hp'] ?: null,
            $idRole, $idUnit, $nilai['status_akun']];

        if ($target === null) {
            $stmt = $db->prepare(
                'INSERT INTO users (nama_lengkap, username, email, no_hp, id_role, id_unit, status_akun, password)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([...$params, $hash]);
            catatPengelolaanPengguna($db, $aktor, 'Menambahkan pengguna', (int) $db->lastInsertId());
            $db->commit();
            return 'Pengguna berhasil ditambahkan.';
        }

        $roleBerubah = $idRole !== (int) $target['id_role'];
        $statusBerubah = $nilai['status_akun'] !== $target['status_akun'];
        if ($roleBerubah || $statusBerubah) {
            lindungiAdministratorTerakhir($db, $target);
        }
        if ($roleBerubah && (($roles[$idRole] !== 'Tenant' && adaRelasi($db, $idTarget, 'tenant'))
            || ($roles[$idRole] !== 'Petugas' && adaRelasi($db, $idTarget, 'petugas')))) {
            throw new DomainException('Role baru tidak sesuai dengan riwayat pengaduan atau penugasan akun ini.');
        }

        $sql = 'UPDATE users SET nama_lengkap = ?, username = ?, email = ?, no_hp = ?,
                id_role = ?, id_unit = ?, status_akun = ?';
        if ($hash !== null) {
            $sql .= ', password = ?';
            $params[] = $hash;
        }
        $stmt = $db->prepare($sql . ' WHERE id_user = ?');
        $stmt->execute([...$params, $idTarget]);
        catatPengelolaanPengguna($db, $aktor, 'Mengubah data pengguna', $idTarget);
        if ($roleBerubah) {
            catatPengelolaanPengguna($db, $aktor, 'Mengubah role pengguna', $idTarget,
                ' · ' . $target['nama_role'] . ' menjadi ' . $roles[$idRole]);
        }
        if ($statusBerubah) {
            catatPengelolaanPengguna($db, $aktor, 'Mengubah status akun', $idTarget,
                ' · ' . $target['status_akun'] . ' menjadi ' . $nilai['status_akun']);
        }
        if ($hash !== null) {
            catatPengelolaanPengguna($db, $aktor, 'Mengubah password pengguna', $idTarget);
        }

        $db->commit();
        return 'Data pengguna berhasil diperbarui.';
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            throw new DomainException('Username atau email sudah digunakan.');
        }
        throw $e;
    }
}

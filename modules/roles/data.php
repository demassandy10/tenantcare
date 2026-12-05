<?php
declare(strict_types=1);

if (!defined('TENANTCARE_RBAC_MANAGE')) {
    http_response_code(403);
    exit;
}

const ROLE_BAWAAN = ['Administrator', 'Petugas', 'Tenant'];
const IZIN_INTI_ADMIN = ['dashboard.view', 'roles.manage', 'permissions.manage'];

function daftarRole(PDO $db, string $q): array
{
    $stmt = $db->prepare(
        'SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.id_role=r.id_role) AS pengguna,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.id_role=r.id_role) AS izin
         FROM roles r WHERE LOCATE(?, r.nama_role) > 0 ORDER BY r.nama_role'
    );
    $stmt->execute([$q]);
    return $stmt->fetchAll();
}

function rincianRole(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM roles WHERE id_role = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function katalogIzin(PDO $db): array
{
    return $db->query('SELECT id_permission, kode_permission, nama_permission, modul FROM permissions ORDER BY id_permission')
        ->fetchAll(PDO::FETCH_UNIQUE);
}

function izinRoleTerpilih(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT id_permission FROM role_permissions WHERE id_role = ? ORDER BY id_permission');
    $stmt->execute([$id]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function versiIzin(array $ids): string
{
    sort($ids, SORT_NUMERIC);
    return hash('sha256', implode(',', $ids));
}

function alasanIzinTerkunci(array $role, int $roleAktor, array $izinAktor, string $kode): ?string
{
    if ($role['nama_role'] === 'Administrator' && in_array($kode, IZIN_INTI_ADMIN, true)) {
        return 'Izin inti Administrator dilindungi.';
    }
    if ((int) $role['id_role'] === $roleAktor) {
        return 'Role akun sendiri tidak dapat diubah.';
    }
    if (!hasPermission($izinAktor, $kode)) {
        return 'Izin berada di luar kewenangan akun Anda.';
    }
    return null;
}

function grupIzin(array $katalog): array
{
    $nama = ['dashboard'=>'Dashboard','users'=>'Data Pengguna','unit'=>'Data Unit Hunian',
        'kategori'=>'Kategori Pengaduan','pengaduan'=>'Data Pengaduan','tanggapan'=>'Tanggapan',
        'roles'=>'Manajemen Role','permissions'=>'Hak Akses','laporan'=>'Laporan','log'=>'Log Aktivitas','profil'=>'Profil'];
    $hasil = [];
    foreach ($katalog as $id => $row) {
        $label = in_array($row['kode_permission'], ['pengaduan.assign','pengaduan.update_status'], true)
            ? 'Penanganan Pengaduan' : ($nama[$row['modul']] ?? $row['modul']);
        $hasil[$label][$id] = $row;
    }
    return $hasil;
}

function auditRole(PDO $db, int $aktor, string $aksi, int $id, string $nama, string $detail = ''): void
{
    $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'rbac', ?)");
    $stmt->execute([$aktor, $aksi, 'Role #' . $id . ' ' . $nama . $detail]);
}

function simpanRole(PDO $db, string $aksi, ?int $id, int $aktor, array $input): string
{
    $db->beginTransaction();
    try {
        // Urutan yang sama dengan CRUD Pengguna, untuk menjaga konsistensi penetapan role.
        $db->query('SELECT id_role FROM roles ORDER BY id_role FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
        $wajib = $aksi === 'matrix' ? 'permissions.manage' : 'roles.manage';
        $izin = getUserPermissions($db, $aktor);
        if (!hasPermission($izin, $wajib)) {
            throw new DomainException('Akses ditolak.', 403);
        }
        $role = $id === null ? null : rincianRole($db, $id);
        if ($aksi !== 'create' && $role === null) {
            throw new DomainException('Role tidak ditemukan.', 404);
        }

        if ($aksi === 'matrix') {
            $stmt = $db->prepare('SELECT id_role FROM users WHERE id_user = ? FOR UPDATE');
            $stmt->execute([$aktor]);
            simpanMatriksIzin($db, $role, (int) $stmt->fetchColumn(), $izin, $aktor, $input);
            $pesan = 'Hak akses berhasil disimpan.';
        } elseif ($aksi === 'delete') {
            if (in_array($role['nama_role'], ROLE_BAWAAN, true)) {
                throw new DomainException('Role bawaan tidak dapat dihapus.');
            }
            $stmt = $db->prepare('SELECT 1 FROM users WHERE id_role = ? LIMIT 1');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() !== false) {
                throw new DomainException('Role masih digunakan oleh pengguna.');
            }
            $katalog = katalogIzin($db);
            $hapus = izinRoleTerpilih($db, $id);
            foreach ($hapus as $idIzin) {
                if (!hasPermission($izin, $katalog[$idIzin]['kode_permission'])) {
                    throw new DomainException('Akses ditolak.', 403);
                }
            }
            $stmt = $db->prepare('DELETE FROM roles WHERE id_role = ?');
            $stmt->execute([$id]);
            if ($hapus !== []) {
                auditRole($db, $aktor, 'Mencabut permission dari role', $id, $role['nama_role'],
                    ' · ' . implode(', ', array_map(static fn ($key) => $katalog[$key]['kode_permission'], $hapus)));
            }
            auditRole($db, $aktor, 'Menghapus role', $id, $role['nama_role']);
            $pesan = 'Role berhasil dihapus.';
        } else {
            $nama = nilaiForm($input, 'nama_role');
            $deskripsi = nilaiForm($input, 'deskripsi');
            if ($role !== null && in_array($role['nama_role'], ROLE_BAWAAN, true)) {
                if ($nama !== $role['nama_role']) {
                    throw new DomainException('Nama role bawaan tidak dapat diubah.');
                }
            }
            if (!mb_check_encoding([$nama, $deskripsi], 'UTF-8') || $nama === '' || mb_strlen($nama) > 50) {
                throw new DomainException('Nama role wajib diisi dan maksimal 50 karakter.');
            }
            if (mb_strlen($deskripsi) > 255) {
                throw new DomainException('Deskripsi maksimal 255 karakter.');
            }
            $params = [$nama, $deskripsi === '' ? null : $deskripsi];
            if ($aksi === 'create') {
                $stmt = $db->prepare('INSERT INTO roles (nama_role, deskripsi) VALUES (?, ?)');
                $stmt->execute($params);
                auditRole($db, $aktor, 'Menambahkan role', (int) $db->lastInsertId(), $nama);
                $pesan = 'Role berhasil ditambahkan.';
            } else {
                $stmt = $db->prepare('UPDATE roles SET nama_role = ?, deskripsi = ? WHERE id_role = ?');
                $stmt->execute([...$params, $id]);
                auditRole($db, $aktor, 'Mengubah role', $id, $nama, ' · sebelumnya ' . $role['nama_role']);
                $pesan = 'Role berhasil diperbarui.';
            }
        }

        $db->commit();
        return $pesan;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Nama role sudah digunakan.');
        }
        if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1451) {
            throw new DomainException('Role masih digunakan oleh pengguna.');
        }
        throw $e;
    }
}

function simpanMatriksIzin(PDO $db, array $role, int $roleAktor, array $izin, int $aktor, array $input): void
{
    $id = (int) $role['id_role'];
    if ($id === $roleAktor) {
        throw new DomainException('Hak akses role akun sendiri tidak dapat diubah.', 403);
    }
    $katalog = katalogIzin($db);
    $lama = izinRoleTerpilih($db, $id);
    if (!hash_equals(versiIzin($lama), nilaiForm($input, 'versi'))) {
        throw new DomainException('Hak akses sudah berubah. Muat ulang halaman dan periksa pilihan.');
    }
    $pilihan = $input['izin'] ?? [];
    if (!is_array($pilihan) || !array_is_list($pilihan)) {
        throw new DomainException('Daftar permission tidak valid.');
    }
    $baru = [];
    foreach ($pilihan as $value) {
        $key = idPositif($value);
        if ($key === null || !isset($katalog[$key]) || isset($baru[$key])) {
            throw new DomainException('Daftar permission tidak valid.');
        }
        if (alasanIzinTerkunci($role, $roleAktor, $izin, $katalog[$key]['kode_permission']) !== null) {
            throw new DomainException('Permission tidak dapat diubah oleh akun Anda.', 403);
        }
        $baru[$key] = $key;
    }
    foreach ($lama as $key) {
        if (alasanIzinTerkunci($role, $roleAktor, $izin, $katalog[$key]['kode_permission']) !== null) {
            $baru[$key] = $key;
        }
    }
    if ($role['nama_role'] === 'Administrator') {
        $kode = array_map(static fn ($key) => $katalog[$key]['kode_permission'], $baru);
        if (array_diff(IZIN_INTI_ADMIN, $kode) !== []) {
            throw new DomainException('Izin inti Administrator harus tetap tersedia.');
        }
    }
    $tambah = array_diff($baru, $lama);
    $cabut = array_diff($lama, $baru);
    foreach ([
        ['INSERT INTO role_permissions (id_role, id_permission) VALUES (?, ?)', $tambah, 'Menambahkan permission pada role'],
        ['DELETE FROM role_permissions WHERE id_role = ? AND id_permission = ?', $cabut, 'Mencabut permission dari role'],
    ] as [$sql, $daftar, $aktivitas]) {
        if ($daftar === []) {
            continue;
        }
        $stmt = $db->prepare($sql);
        foreach ($daftar as $key) {
            $stmt->execute([$id, $key]);
        }
        auditRole($db, $aktor, $aktivitas, $id, $role['nama_role'],
            ' · ' . implode(', ', array_map(static fn ($key) => $katalog[$key]['kode_permission'], $daftar)));
    }
}

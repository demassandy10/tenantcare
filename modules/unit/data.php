<?php
declare(strict_types=1);

if (!defined('TENANTCARE_UNIT')) {
    http_response_code(403);
    exit;
}

function lantaiValid(string $nilai): ?int
{
    if (!preg_match('/\A[+-]?[0-9]{1,5}\z/', $nilai)) {
        return null;
    }
    $lantai = (int) $nilai;
    return $lantai >= -32768 && $lantai <= 32767 ? $lantai : null;
}

function dataFormUnit(array $input): array
{
    $nilai = [];
    foreach (['nomor_unit', 'blok', 'lantai', 'keterangan'] as $field) {
        $nilai[$field] = nilaiForm($input, $field);
    }
    return $nilai;
}

function daftarUnit(PDO $db, array $filter): array
{
    $okupansi = "WITH okupansi AS (
        SELECT hu.*, COALESCE(a.jumlah, 0) AS penghuni_aktif
        FROM unit hu
        LEFT JOIN (
            SELECT u.id_unit, COUNT(*) AS jumlah
            FROM users u JOIN roles r USING (id_role)
            WHERE u.status_akun = 'Aktif' AND r.nama_role = 'Tenant' AND u.id_unit IS NOT NULL
            GROUP BY u.id_unit
        ) a USING (id_unit)
    )";

    $statistik = $db->query(
        "$okupansi SELECT COUNT(*) AS total,
            COUNT(CASE WHEN penghuni_aktif > 0 THEN 1 END) AS berpenghuni,
            COUNT(CASE WHEN penghuni_aktif = 0 THEN 1 END) AS kosong,
            COALESCE(SUM(penghuni_aktif), 0) AS penghuni
         FROM okupansi"
    )->fetch();

    $kondisi = [];
    $params = [];
    if ($filter['q'] !== '') {
        $kondisi[] = 'LOCATE(?, nomor_unit) > 0';
        $params[] = $filter['q'];
    }
    if ($filter['blok'] !== '') {
        $kondisi[] = 'blok = ?';
        $params[] = $filter['blok'];
    }
    if ($filter['lantai'] !== null) {
        $kondisi[] = 'lantai = ?';
        $params[] = $filter['lantai'];
    }
    if ($filter['hunian'] !== '') {
        $kondisi[] = $filter['hunian'] === 'berpenghuni' ? 'penghuni_aktif > 0' : 'penghuni_aktif = 0';
    }
    $where = $kondisi === [] ? '' : ' WHERE ' . implode(' AND ', $kondisi);
    $stmt = $db->prepare("$okupansi SELECT COUNT(*) FROM okupansi" . $where);
    $stmt->execute($params);
    $jumlah = (int) $stmt->fetchColumn();
    $halaman = max(1, (int) ceil($jumlah / 10));
    $page = min($filter['page'], $halaman);
    $offset = ($page - 1) * 10;
    $stmt = $db->prepare("$okupansi SELECT * FROM okupansi" . $where . " ORDER BY nomor_unit, id_unit LIMIT 10 OFFSET $offset");
    $stmt->execute($params);
    return ['rows' => $stmt->fetchAll(), 'total' => $jumlah, 'page' => $page,
        'halaman' => $halaman, 'statistik' => $statistik];
}

function cariUnit(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM unit WHERE id_unit = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function detailUnit(PDO $db, array $unit, int $aktor, array $permissions): array
{
    $id = (int) $unit['id_unit'];
    $tenantUnit = "FROM users u JOIN roles r USING (id_role)
        WHERE u.id_unit = ? AND r.nama_role = 'Tenant'";
    $stmt = $db->prepare("SELECT COUNT(*) $tenantUnit AND u.status_akun = 'Aktif'");
    $stmt->execute([$id]);
    $unit['penghuni_aktif'] = (int) $stmt->fetchColumn();

    $unit['penghuni'] = null;
    if (hasPermission($permissions, 'users.read')) {
        $stmt = $db->prepare("SELECT u.id_user, u.nama_lengkap, u.status_akun $tenantUnit ORDER BY u.nama_lengkap");
        $stmt->execute([$id]);
        $unit['penghuni'] = $stmt->fetchAll();
    }

    $unit['pengaduan'] = null;
    if (cakupanPengaduan($permissions) !== null) {
        [$filter, $params] = filterPengaduan($permissions, $aktor);
        $stmt = $db->prepare("SELECT COUNT(*) FROM pengaduan p WHERE p.id_unit = ? AND $filter");
        $stmt->execute([$id, ...$params]);
        $unit['pengaduan'] = (int) $stmt->fetchColumn();
    }
    return $unit;
}

function ubahDataUnit(PDO $db, int $aktor, string $aksi, ?int $id, array $input): string
{
    $db->beginTransaction();
    try {
        if (!hasPermission(getUserPermissions($db, $aktor), 'unit.' . $aksi)) {
            throw new DomainException('Akses ditolak.', 403);
        }

        if ($id !== null) {
            $stmt = $db->prepare('SELECT nomor_unit FROM unit WHERE id_unit = ? FOR UPDATE');
            $stmt->execute([$id]);
            $nomorLama = $stmt->fetchColumn();
            if ($nomorLama === false) {
                throw new DomainException('Unit hunian tidak ditemukan.', 404);
            }
        }

        if ($aksi === 'delete') {
            $stmt = $db->prepare('SELECT 1 FROM users WHERE id_unit = ? LIMIT 1');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() !== false) {
                throw new DomainException('Unit masih terhubung dengan akun pengguna.');
            }
            $stmt = $db->prepare('SELECT 1 FROM pengaduan WHERE id_unit = ? LIMIT 1');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() !== false) {
                throw new DomainException('Unit masih memiliki riwayat pengaduan.');
            }
            $stmt = $db->prepare('DELETE FROM unit WHERE id_unit = ?');
            $stmt->execute([$id]);
            $nomor = $nomorLama;
            $aktivitas = 'Menghapus unit hunian';
            $hasil = 'Unit hunian berhasil dihapus.';
        } else {
            $nilai = dataFormUnit($input);
            $nomor = $nilai['nomor_unit'];
            $blok = $nilai['blok'];
            $lantai = lantaiValid($nilai['lantai']);
            $keterangan = $nilai['keterangan'];
            if (!mb_check_encoding($nilai, 'UTF-8') || $nomor === '' || mb_strlen($nomor) > 20) {
                throw new DomainException('Nomor unit wajib diisi dan maksimal 20 karakter.');
            }
            if ($blok === '' || mb_strlen($blok) > 30) {
                throw new DomainException('Blok wajib diisi dan maksimal 30 karakter.');
            }
            if ($lantai === null) {
                throw new DomainException('Lantai wajib diisi dengan bilangan bulat dari -32768 sampai 32767.');
            }
            if (mb_strlen($keterangan) > 255) {
                throw new DomainException('Keterangan maksimal 255 karakter.');
            }
            $params = [$nomor, $blok, $lantai, $keterangan === '' ? null : $keterangan];
            if ($aksi === 'create') {
                $stmt = $db->prepare('INSERT INTO unit (nomor_unit, blok, lantai, keterangan) VALUES (?, ?, ?, ?)');
                $stmt->execute($params);
                $id = (int) $db->lastInsertId();
                $aktivitas = 'Menambahkan unit hunian';
                $hasil = 'Unit hunian berhasil ditambahkan.';
            } else {
                $stmt = $db->prepare('UPDATE unit SET nomor_unit = ?, blok = ?, lantai = ?, keterangan = ? WHERE id_unit = ?');
                $stmt->execute([...$params, $id]);
                $aktivitas = 'Mengubah data unit hunian';
                $hasil = 'Data unit hunian berhasil diperbarui.';
            }
        }

        $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'unit', ?)");
        $stmt->execute([$aktor, $aktivitas, 'ID unit ' . $id . ' · ' . $nomor]);
        $db->commit();
        return $hasil;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException) {
            $kode = (int) ($e->errorInfo[1] ?? 0);
            if ($kode === 1062) {
                throw new DomainException('Nomor unit sudah digunakan.');
            }
            if ($kode === 1451 || $kode === 1452) {
                throw new DomainException('Unit masih terhubung dengan pengguna atau pengaduan.');
            }
        }
        throw $e;
    }
}

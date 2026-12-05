<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../../includes/rbac.php';

function opsiKategoriPengaduan(PDO $db, array $permissions): array
{
    requirePermission($permissions, 'pengaduan.create');
    return $db->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
}

function dataFormKategori(array $input): array
{
    return ['nama_kategori' => nilaiForm($input, 'nama_kategori'), 'deskripsi' => nilaiForm($input, 'deskripsi')];
}

function daftarKategori(PDO $db, string $q, int $page, int $aktor, array $permissions): array
{
    $bisaLihat = cakupanPengaduan($permissions) !== null;
    $stats = ['total' => (int) $db->query('SELECT COUNT(*) FROM kategori')->fetchColumn()];
    if ($bisaLihat) {
        [$filter, $scopeParams] = filterPengaduan($permissions, $aktor);
        $stmt = $db->prepare("SELECT COUNT(DISTINCT p.id_kategori) FROM pengaduan p WHERE $filter");
        $stmt->execute($scopeParams);
        $stats['digunakan'] = (int) $stmt->fetchColumn();
        $stats['belum'] = $stats['total'] - $stats['digunakan'];
    }
    $where = $q === '' ? '' : ' WHERE LOCATE(?, k.nama_kategori) > 0';
    $params = $q === '' ? [] : [$q];
    $stmt = $db->prepare('SELECT COUNT(*) FROM kategori k' . $where);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $halaman = max(1, (int) ceil($total / 10));
    $page = min($page, $halaman);
    $offset = ($page - 1) * 10;

    $kolomJumlah = $bisaLihat
        ? "(SELECT COUNT(*) FROM pengaduan p WHERE p.id_kategori = k.id_kategori AND $filter) AS jumlah"
        : 'NULL AS jumlah';
    $stmt = $db->prepare(
        "SELECT k.id_kategori, k.nama_kategori, k.deskripsi, k.created_at, $kolomJumlah
         FROM kategori k" . $where . " ORDER BY k.nama_kategori, k.id_kategori LIMIT 10 OFFSET $offset"
    );
    $stmt->execute([...($scopeParams ?? []), ...$params]);
    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page,
        'halaman' => $halaman, 'stats' => $stats, 'lihat_jumlah' => $bisaLihat];
}

function cariKategori(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT id_kategori, nama_kategori, deskripsi, created_at, updated_at FROM kategori WHERE id_kategori = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function detailKategori(PDO $db, array $kategori, int $aktor, array $permissions): array
{
    $kategori['jumlah'] = null;
    if (cakupanPengaduan($permissions) !== null) {
        [$filter, $params] = filterPengaduan($permissions, $aktor);
        $stmt = $db->prepare("SELECT COUNT(*) FROM pengaduan p WHERE p.id_kategori = ? AND $filter");
        $stmt->execute([$kategori['id_kategori'], ...$params]);
        $kategori['jumlah'] = (int) $stmt->fetchColumn();
    }
    return $kategori;
}

function ubahDataKategori(PDO $db, int $aktor, string $aksi, ?int $id, array $input): string
{
    $db->beginTransaction();
    try {
        if (!hasPermission(getUserPermissions($db, $aktor), 'kategori.' . $aksi)) {
            throw new DomainException('Akses ditolak.', 403);
        }
        if ($id !== null) {
            $stmt = $db->prepare('SELECT nama_kategori FROM kategori WHERE id_kategori = ? FOR UPDATE');
            $stmt->execute([$id]);
            $namaLama = $stmt->fetchColumn();
            if ($namaLama === false) {
                throw new DomainException('Kategori tidak ditemukan.', 404);
            }
        }

        if ($aksi === 'delete') {
            $stmt = $db->prepare('SELECT 1 FROM pengaduan WHERE id_kategori = ? LIMIT 1');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() !== false) {
                throw new DomainException('Kategori tidak dapat dihapus karena masih digunakan pada data pengaduan.');
            }
            $stmt = $db->prepare('DELETE FROM kategori WHERE id_kategori = ?');
            $stmt->execute([$id]);
            $nama = $namaLama;
            $aktivitas = 'Menghapus kategori';
            $hasil = 'Kategori berhasil dihapus.';
        } else {
            $nilai = dataFormKategori($input);
            $nama = $nilai['nama_kategori'];
            $deskripsi = $nilai['deskripsi'];
            if (!mb_check_encoding($nilai, 'UTF-8') || $nama === '' || mb_strlen($nama) > 80) {
                throw new DomainException('Nama kategori wajib diisi dan maksimal 80 karakter.');
            }
            if (mb_strlen($deskripsi) > 255) {
                throw new DomainException('Deskripsi maksimal 255 karakter.');
            }
            $params = [$nama, $deskripsi === '' ? null : $deskripsi];
            if ($aksi === 'create') {
                $stmt = $db->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)');
                $stmt->execute($params);
                $id = (int) $db->lastInsertId();
                $aktivitas = 'Menambahkan kategori';
                $hasil = 'Kategori berhasil ditambahkan.';
            } else {
                $stmt = $db->prepare('UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?');
                $stmt->execute([...$params, $id]);
                $aktivitas = 'Mengubah kategori';
                $hasil = 'Kategori berhasil diperbarui.';
            }
        }

        $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'kategori', ?)");
        $stmt->execute([$aktor, $aktivitas, 'ID kategori ' . $id . ' · ' . $nama]);
        $db->commit();
        return $hasil;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException) {
            $kode = (int) ($e->errorInfo[1] ?? 0);
            if ($kode === 1062) {
                throw new DomainException('Nama kategori sudah digunakan.');
            }
            if ($kode === 1451) {
                throw new DomainException('Kategori tidak dapat dihapus karena masih digunakan pada data pengaduan.');
            }
        }
        throw $e;
    }
}

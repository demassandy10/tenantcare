<?php
declare(strict_types=1);

if (!defined('TENANTCARE_PENGADUAN')) {
    http_response_code(403);
    exit;
}

const STATUS_PENGADUAN = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];
const PRIORITAS_PENGADUAN = ['Rendah', 'Sedang', 'Tinggi'];

function waktuPengaduan(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
}

function tanggalPengaduanValid(string $nilai): ?string
{
    if (!preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $nilai)) {
        return null;
    }
    [$tahun, $bulan, $hari] = array_map('intval', explode('-', $nilai));
    return checkdate($bulan, $hari, $tahun) ? $nilai : null;
}

function dataFormPengaduan(array $input): array
{
    return [
        'id_kategori' => nilaiForm($input, 'id_kategori'),
        'judul_pengaduan' => nilaiForm($input, 'judul_pengaduan'),
        'deskripsi_pengaduan' => nilaiForm($input, 'deskripsi_pengaduan'),
        'prioritas' => nilaiForm($input, 'prioritas'),
    ];
}

function identitasPelapor(PDO $db, int $aktor, bool $kunci = false): ?array
{
    $stmt = $db->prepare(
        "SELECT u.nama_lengkap, hu.id_unit, hu.nomor_unit
         FROM users u JOIN roles r USING (id_role) JOIN unit hu USING (id_unit)
         WHERE u.id_user = ? AND u.status_akun = 'Aktif' AND r.nama_role = 'Tenant'"
        . ($kunci ? ' FOR UPDATE' : '')
    );
    $stmt->execute([$aktor]);
    return $stmt->fetch() ?: null;
}

function daftarPengaduan(PDO $db, array $filter, array $permissions, int $aktor, bool $riwayat = false): array
{
    [$scope, $params] = filterPengaduan($permissions, $aktor);
    if ($riwayat) {
        $scope = 'p.id_petugas = ?';
        $params = [$aktor];
    }
    $tugasAktif = !$riwayat && cakupanPengaduan($permissions) === 'tugas';
    $stmt = $db->prepare("SELECT p.status, COUNT(*) FROM pengaduan p WHERE $scope GROUP BY p.status");
    $stmt->execute($params);
    $stats = array_replace(array_fill_keys(STATUS_PENGADUAN, 0), $stmt->fetchAll(PDO::FETCH_KEY_PAIR));

    $where = [$scope];
    if ($riwayat) {
        $where[] = "p.status IN ('Selesai', 'Ditolak')";
    } elseif ($tugasAktif) {
        $where[] = "p.status IN ('Menunggu', 'Diproses')";
    }
    $join = ' FROM pengaduan p JOIN users t ON t.id_user = p.id_tenant
        JOIN unit hu ON hu.id_unit = p.id_unit JOIN kategori k ON k.id_kategori = p.id_kategori
        LEFT JOIN users pt ON pt.id_user = p.id_petugas';
    if ($filter['q'] !== '') {
        $search = ['LOCATE(?, p.kode_pengaduan) > 0', 'LOCATE(?, p.judul_pengaduan) > 0'];
        if (hasPermission($permissions, 'pengaduan.view_all')) {
            $search[] = 'LOCATE(?, t.nama_lengkap) > 0';
            $search[] = 'LOCATE(?, hu.nomor_unit) > 0';
        }
        $where[] = '(' . implode(' OR ', $search) . ')';
        array_push($params, ...array_fill(0, count($search), $filter['q']));
    }
    foreach (['kategori' => 'p.id_kategori = ?', 'status' => 'p.status = ?', 'prioritas' => 'p.prioritas = ?',
        'awal' => 'p.tanggal_pengaduan >= ?', 'akhir' => 'p.tanggal_pengaduan <= ?'] as $nama => $kondisi) {
        if ($filter[$nama] !== null && $filter[$nama] !== '') {
            $where[] = $kondisi;
            $params[] = $filter[$nama] . ($nama === 'akhir' ? ' 23:59:59' : '');
        }
    }
    $kondisi = ' WHERE ' . implode(' AND ', $where);
    $stmt = $db->prepare('SELECT COUNT(*)' . $join . $kondisi);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $halaman = max(1, (int) ceil($total / 10));
    $page = min($filter['page'], $halaman);
    $offset = ($page - 1) * 10;
    $urutan = $tugasAktif
        ? "FIELD(p.prioritas, 'Tinggi', 'Sedang', 'Rendah'), p.tanggal_pengaduan ASC, p.id_pengaduan ASC"
        : 'p.tanggal_pengaduan DESC, p.id_pengaduan DESC';
    $stmt = $db->prepare(
        'SELECT p.*, t.nama_lengkap AS tenant, hu.nomor_unit, k.nama_kategori, pt.nama_lengkap AS petugas,
                EXISTS (SELECT 1 FROM tanggapan x WHERE x.id_pengaduan = p.id_pengaduan) AS ada_tanggapan'
        . $join . $kondisi . " ORDER BY $urutan LIMIT 10 OFFSET $offset"
    );
    $stmt->execute($params);
    return ['rows' => $stmt->fetchAll(), 'stats' => $stats, 'total' => $total, 'page' => $page, 'halaman' => $halaman];
}

function cariPengaduan(PDO $db, int $id, array $permissions, int $aktor): ?array
{
    [$scope, $params] = filterPengaduan($permissions, $aktor);
    $stmt = $db->prepare(
        "SELECT p.*, t.nama_lengkap AS tenant, hu.nomor_unit, k.nama_kategori, pt.nama_lengkap AS petugas,
                EXISTS (SELECT 1 FROM tanggapan x WHERE x.id_pengaduan = p.id_pengaduan) AS ada_tanggapan
         FROM pengaduan p JOIN users t ON t.id_user = p.id_tenant
         JOIN unit hu ON hu.id_unit = p.id_unit JOIN kategori k ON k.id_kategori = p.id_kategori
         LEFT JOIN users pt ON pt.id_user = p.id_petugas
         WHERE p.id_pengaduan = ? AND $scope"
    );
    $stmt->execute([$id, ...$params]);
    return $stmt->fetch() ?: null;
}

function tanggapanPengaduan(PDO $db, int $id, array $permissions, int $aktor): array
{
    [$scope, $params] = filterPengaduan($permissions, $aktor);
    $stmt = $db->prepare(
        "SELECT t.isi_tanggapan, t.created_at, u.nama_lengkap, r.nama_role
         FROM tanggapan t JOIN users u ON u.id_user = t.id_user JOIN roles r ON r.id_role = u.id_role
         JOIN pengaduan p ON p.id_pengaduan = t.id_pengaduan
         WHERE t.id_pengaduan = ? AND $scope ORDER BY t.created_at, t.id_tanggapan"
    );
    $stmt->execute([$id, ...$params]);
    return $stmt->fetchAll();
}

function bolehMutasiPengaduan(array $izin, int $aktor, array $row, string $aksi): bool
{
    return hasAllPermissions($izin, 'pengaduan.read', 'pengaduan.' . $aksi)
        && (hasPermission($izin, 'pengaduan.view_all')
            || (hasPermission($izin, 'pengaduan.view_own') && (int) $row['id_tenant'] === $aktor));
}

function pengaduanBelumDitangani(array $row): bool
{
    return $row['status'] === 'Menunggu' && $row['id_petugas'] === null
        && $row['tanggal_selesai'] === null && !(bool) $row['ada_tanggapan'];
}

function validasiPengaduan(PDO $db, array $input): array
{
    $nilai = dataFormPengaduan($input);
    if (array_diff_key($input, $nilai + ['csrf' => true]) !== []) {
        throw new DomainException('Formulir memuat kolom yang tidak dapat diubah.');
    }
    $judul = $nilai['judul_pengaduan'];
    $deskripsi = $nilai['deskripsi_pengaduan'];
    if (!mb_check_encoding($nilai, 'UTF-8') || $judul === '' || mb_strlen($judul) > 150) {
        throw new DomainException('Judul wajib diisi dan maksimal 150 karakter.');
    }
    if ($deskripsi === '' || strlen($deskripsi) > 65535) {
        throw new DomainException('Deskripsi wajib diisi dan maksimal 65.535 byte.');
    }
    $kategori = idPositif($nilai['id_kategori']);
    $stmt = $db->prepare('SELECT 1 FROM kategori WHERE id_kategori = ?');
    $stmt->execute([$kategori]);
    if ($stmt->fetchColumn() === false) {
        throw new DomainException('Pilih kategori pengaduan yang tersedia.');
    }
    if (!in_array($nilai['prioritas'], PRIORITAS_PENGADUAN, true)) {
        throw new DomainException('Pilih prioritas pengaduan yang valid.');
    }
    return [$kategori, $judul, $deskripsi, $nilai['prioritas']];
}

function tambahPengaduan(PDO $db, int $aktor, int $unit, array $nilai): string
{
    $waktu = waktuPengaduan();
    $stmt = $db->prepare(
        "INSERT INTO pengaduan (kode_pengaduan, id_tenant, id_unit, id_kategori, judul_pengaduan,
             deskripsi_pengaduan, prioritas, status, id_petugas, tanggal_selesai, tanggal_pengaduan)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'Menunggu', NULL, NULL, ?)"
    );
    for ($i = 0; $i < 4; $i++) {
        $kode = 'PGD-' . $waktu->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
        try {
            $stmt->execute([$kode, $aktor, $unit, ...$nilai, $waktu->format('Y-m-d H:i:s')]);
            return $kode;
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
        }
    }
    throw new RuntimeException('Kode pengaduan belum dapat dibuat.');
}

function ubahDataPengaduan(PDO $db, int $aktor, string $aksi, ?int $id, array $input): string
{
    $db->beginTransaction();
    try {
        $izin = getUserPermissions($db, $aktor);
        if (!hasPermission($izin, 'pengaduan.' . $aksi)) {
            throw new DomainException('Akses ditolak.', 403);
        }
        if ($aksi === 'create') {
            $pelapor = identitasPelapor($db, $aktor, true);
            if ($pelapor === null) {
                throw new DomainException('Akun Tenant harus aktif dan memiliki unit hunian yang valid untuk membuat pengaduan.');
            }
            $kode = tambahPengaduan($db, $aktor, (int) $pelapor['id_unit'], validasiPengaduan($db, $input));
            $aktivitas = 'Membuat pengaduan';
            $hasil = 'Pengaduan berhasil dibuat.';
        } else {
            [$scope, $params] = filterPengaduan($izin, $aktor);
            $stmt = $db->prepare("SELECT p.* FROM pengaduan p WHERE p.id_pengaduan = ? AND $scope FOR UPDATE");
            $stmt->execute([$id, ...$params]);
            $row = $stmt->fetch();
            if (!$row || !bolehMutasiPengaduan($izin, $aktor, $row, $aksi)) {
                throw new DomainException('Akses ditolak.', 403);
            }
            // Baca riwayat setelah penguncian baris induk agar mutasi tidak mendahului tanggapan.
            $stmt = $db->prepare('SELECT 1 FROM tanggapan WHERE id_pengaduan = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $row['ada_tanggapan'] = $stmt->fetchColumn() !== false;
            if (!pengaduanBelumDitangani($row)) {
                throw new DomainException('Pengaduan hanya dapat diubah atau dihapus saat Menunggu, belum ditugaskan, dan belum memiliki riwayat penanganan.');
            }
            $kode = $row['kode_pengaduan'];
            if ($aksi === 'delete') {
                $stmt = $db->prepare('DELETE FROM pengaduan WHERE id_pengaduan = ?');
                $stmt->execute([$id]);
                $aktivitas = 'Menghapus pengaduan';
                $hasil = 'Pengaduan berhasil dihapus.';
            } else {
                $stmt = $db->prepare(
                    'UPDATE pengaduan SET id_kategori = ?, judul_pengaduan = ?, deskripsi_pengaduan = ?, prioritas = ?
                     WHERE id_pengaduan = ?'
                );
                $stmt->execute([...validasiPengaduan($db, $input), $id]);
                $aktivitas = 'Mengubah pengaduan';
                $hasil = 'Pengaduan berhasil diperbarui.';
            }
        }
        $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'pengaduan', ?)");
        $stmt->execute([$aktor, $aktivitas, $aktivitas . ' ' . $kode]);
        $db->commit();
        return $hasil;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException) {
            $kodeError = (int) ($e->errorInfo[1] ?? 0);
            if ($kodeError === 1451) {
                throw new DomainException('Pengaduan sudah memiliki riwayat terkait dan tidak dapat dihapus.');
            }
            if ($kodeError === 1452) {
                throw new DomainException('Kategori atau unit hunian sudah tidak tersedia.');
            }
        }
        throw $e;
    }
}

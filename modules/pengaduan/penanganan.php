<?php
declare(strict_types=1);

if (!defined('TENANTCARE_PENGADUAN')) {
    http_response_code(403);
    exit;
}

const IZIN_PENANGANAN = [
    'assign' => ['pengaduan.assign', 'pengaduan.view_all'],
    'reassign' => ['pengaduan.assign', 'pengaduan.view_all'],
    'start' => ['pengaduan.update_status', 'pengaduan.view_assigned'],
    'respond' => ['tanggapan.create', 'pengaduan.view_assigned'],
    'complete' => ['pengaduan.update_status', 'tanggapan.create', 'pengaduan.view_assigned'],
    'reject' => ['pengaduan.update_status', 'tanggapan.create', 'pengaduan.view_all'],
];

function berwenangMenangani(string $aksi, array $izin, int $aktor, array $row): bool
{
    if (!hasAllPermissions($izin, 'pengaduan.read', ...IZIN_PENANGANAN[$aksi])) {
        return false;
    }
    return in_array($aksi, ['assign', 'reassign', 'reject'], true) || (int) $row['id_petugas'] === $aktor;
}

function penangananTersedia(string $aksi, array $row): bool
{
    $aktif = in_array($row['status'], ['Menunggu', 'Diproses'], true);
    return match ($aksi) {
        'assign' => $row['status'] === 'Menunggu' && $row['id_petugas'] === null,
        'reassign' => $aktif && $row['id_petugas'] !== null,
        'start' => $row['status'] === 'Menunggu',
        'respond', 'complete' => $row['status'] === 'Diproses',
        'reject' => $aktif,
    };
}

function tokenPenanganan(string $aksi, array $row): string
{
    $token = bin2hex(random_bytes(24));
    $permintaan = $_SESSION['penanganan'] ?? [];
    $permintaan[$token] = [$aksi, (int) $row['id_pengaduan'], $row['status'], (int) $row['id_petugas']];
    $_SESSION['penanganan'] = array_slice($permintaan, -100, null, true);
    return $token;
}

function gunakanTokenPenanganan(mixed $token, string $aksi, int $id): ?array
{
    if (!is_string($token)) {
        return null;
    }
    $data = $_SESSION['penanganan'][$token] ?? null;
    if ($data === null || $data[0] !== $aksi || $data[1] !== $id) {
        return null;
    }
    unset($_SESSION['penanganan'][$token]);
    return $data;
}

function daftarPetugasAktif(PDO $db): array
{
    return $db->query(
        "SELECT u.id_user, u.nama_lengkap,
            (SELECT COUNT(*) FROM pengaduan p WHERE p.id_petugas = u.id_user
             AND p.status IN ('Menunggu', 'Diproses')) AS tugas_aktif
         FROM users u JOIN roles r USING (id_role)
         WHERE r.nama_role = 'Petugas' AND u.status_akun = 'Aktif'
         ORDER BY tugas_aktif, u.nama_lengkap, u.id_user"
    )->fetchAll();
}

function isiPenanganan(array $input, string $label, int $maks = 65535): string
{
    $isi = nilaiForm($input, 'isi');
    if ($isi === '' || strlen($isi) > $maks || !mb_check_encoding($isi, 'UTF-8')) {
        throw new DomainException($label . ' wajib diisi dan maksimal ' . number_format($maks, 0, ',', '.') . ' byte.');
    }
    return $isi;
}

function simpanPenanganan(PDO $db, string $aksi, int $id, int $aktor, array $input, array $permintaan): string
{
    $db->beginTransaction();
    try {
        $izin = getUserPermissions($db, $aktor);
        [$scope, $params] = filterPengaduan($izin, $aktor);
        $stmt = $db->prepare("SELECT p.* FROM pengaduan p WHERE p.id_pengaduan = ? AND $scope FOR UPDATE");
        $stmt->execute([$id, ...$params]);
        $row = $stmt->fetch();
        if (!$row || !berwenangMenangani($aksi, $izin, $aktor, $row)) {
            throw new DomainException('Akses ditolak.', 403);
        }
        if ($row['status'] !== $permintaan[2] || (int) $row['id_petugas'] !== $permintaan[3]
            || !penangananTersedia($aksi, $row)) {
            throw new DomainException('Status atau penugasan sudah berubah. Periksa kembali detail pengaduan.');
        }

        $tujuan = match ($aksi) {
            'start' => 'Diproses',
            'complete' => 'Selesai',
            'reject' => 'Ditolak',
            default => null,
        };
        $aktivitas = match ($aksi) {
            'assign' => 'Menugaskan petugas',
            'reassign' => 'Mengganti petugas',
            'start' => 'Memulai penanganan',
            'respond' => 'Memberikan tanggapan',
            'complete' => 'Menyelesaikan pengaduan',
            'reject' => 'Menolak pengaduan',
        };
        $rincian = $row['kode_pengaduan'];

        if ($aksi === 'assign' || $aksi === 'reassign') {
            $petugas = idPositif($input['id_petugas'] ?? null);
            $stmt = $db->prepare(
                "SELECT u.nama_lengkap FROM users u JOIN roles r USING (id_role)
                 WHERE u.id_user = ? AND r.nama_role = 'Petugas' AND u.status_akun = 'Aktif' FOR UPDATE"
            );
            $stmt->execute([$petugas]);
            $nama = $stmt->fetchColumn();
            if ($nama === false || $petugas === (int) $row['id_petugas']) {
                throw new DomainException('Pilih petugas aktif yang berbeda dari petugas saat ini.');
            }
            if ($aksi === 'reassign') {
                $alasan = isiPenanganan($input, 'Alasan penggantian', 2000);
                $stmt = $db->prepare('SELECT nama_lengkap FROM users WHERE id_user = ?');
                $stmt->execute([$row['id_petugas']]);
                $rincian .= ' · petugas lama #' . $row['id_petugas'] . ' ' . $stmt->fetchColumn()
                    . ' · petugas baru #' . $petugas . ' ' . $nama . ' · alasan: ' . $alasan;
            } else {
                $rincian .= ' · petugas #' . $petugas . ' ' . $nama;
            }
            $stmt = $db->prepare('UPDATE pengaduan SET id_petugas = ? WHERE id_pengaduan = ?');
            $stmt->execute([$petugas, $id]);
        }

        if (in_array($aksi, ['respond', 'complete', 'reject'], true)) {
            $label = match ($aksi) {
                'complete' => 'Tanggapan akhir',
                'reject' => 'Alasan penolakan',
                default => 'Isi tanggapan',
            };
            $awalan = match ($aksi) {
                'complete' => "Hasil penanganan\n",
                'reject' => "Alasan penolakan\n",
                default => '',
            };
            $isi = $awalan . isiPenanganan($input, $label, 65535 - strlen($awalan));
            $stmt = $db->prepare('INSERT INTO tanggapan (id_pengaduan, id_user, isi_tanggapan) VALUES (?, ?, ?)');
            $stmt->execute([$id, $aktor, $isi]);
        }

        $log = $db->prepare("INSERT INTO log_aktivitas (id_user, aktivitas, modul, deskripsi) VALUES (?, ?, 'pengaduan', ?)");
        if ($tujuan !== null) {
            $selesai = $tujuan === 'Selesai' ? waktuPengaduan()->format('Y-m-d H:i:s') : null;
            $stmt = $db->prepare('UPDATE pengaduan SET status = ?, tanggal_selesai = ? WHERE id_pengaduan = ?');
            $stmt->execute([$tujuan, $selesai, $id]);
            $rincian .= ' · ' . $row['status'] . ' menjadi ' . $tujuan;
            $log->execute([$aktor, 'Mengubah status pengaduan', $rincian]);
        }
        $log->execute([$aktor, $aktivitas, $rincian]);
        $db->commit();
        return match ($aksi) {
            'assign' => 'Petugas berhasil ditugaskan.',
            'reassign' => 'Petugas berhasil diganti.',
            'start' => 'Penanganan dimulai.',
            'respond' => 'Tanggapan berhasil dikirim.',
            'complete' => 'Pengaduan berhasil diselesaikan.',
            'reject' => 'Pengaduan berhasil ditolak.',
        };
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

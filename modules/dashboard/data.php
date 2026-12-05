<?php
declare(strict_types=1);

if (!defined('TENANTCARE_DASHBOARD')) {
    http_response_code(403);
    exit;
}

function dataDashboard(PDO $db, array $pengguna, array $permissions): array
{
    $idUser = (int) $pengguna['id_user'];
    $scope = cakupanPengaduan($permissions);
    [$filter, $params] = filterPengaduan($permissions, $idUser);
    $data = [
        'scope' => $scope,
        'stats' => [],
        'status' => [],
        'pengaduan' => [],
        'kategori' => null,
        'prioritas' => null,
        'log' => null,
        'unit' => null,
    ];

    if (hasPermission($permissions, 'users.read')) {
        $jumlah = $db->query(
            "SELECT COUNT(*) AS pengguna,
                    COUNT(CASE WHEN r.nama_role = 'Tenant' THEN 1 END) AS tenant,
                    COUNT(CASE WHEN r.nama_role = 'Petugas' THEN 1 END) AS petugas
             FROM users u JOIN roles r ON r.id_role = u.id_role"
        )->fetch();
        $data['stats'] += [
            'Total pengguna' => (int) $jumlah['pengguna'],
            'Total tenant' => (int) $jumlah['tenant'],
            'Total petugas' => (int) $jumlah['petugas'],
        ];
    }

    if (hasPermission($permissions, 'unit.read')) {
        $data['stats']['Total unit hunian'] = (int) $db->query('SELECT COUNT(*) FROM unit')->fetchColumn();
    }

    if (hasPermission($permissions, 'log.view')) {
        $data['log'] = $db->query(
            'SELECT l.aktivitas, l.modul, l.created_at, u.nama_lengkap
             FROM log_aktivitas l LEFT JOIN users u ON u.id_user = l.id_user
             ORDER BY l.created_at DESC, l.id_log DESC LIMIT 5'
        )->fetchAll();
    }

    if ($scope === null) {
        return $data;
    }

    if ($scope === 'milik' || $scope === 'milik_dan_tugas') {
        $stmt = $db->prepare(
            'SELECT hu.nomor_unit, hu.blok, hu.lantai
             FROM users u LEFT JOIN unit hu ON hu.id_unit = u.id_unit WHERE u.id_user = ?'
        );
        $stmt->execute([$idUser]);
        $data['unit'] = $stmt->fetch() ?: null;
    }

    $stmt = $db->prepare("SELECT p.status, COUNT(*) FROM pengaduan p WHERE $filter GROUP BY p.status");
    $stmt->execute($params);
    $jumlahStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $totalLabel = match ($scope) {
        'milik' => 'Total pengaduan pribadi',
        'tugas' => 'Total tugas pengaduan',
        default => 'Total pengaduan',
    };
    $data['stats'][$totalLabel] = array_sum($jumlahStatus);

    $status = $scope === 'tugas'
        ? ['Menunggu', 'Diproses', 'Selesai']
        : ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];
    foreach ($status as $nama) {
        $data['status'][$nama] = (int) ($jumlahStatus[$nama] ?? 0);
    }

    $stmt = $db->prepare(
        "SELECT p.kode_pengaduan, p.judul_pengaduan, p.status, p.prioritas,
                p.tanggal_pengaduan, k.nama_kategori
         FROM pengaduan p JOIN kategori k ON k.id_kategori = p.id_kategori
         WHERE $filter ORDER BY p.tanggal_pengaduan DESC, p.id_pengaduan DESC LIMIT 5"
    );
    $stmt->execute($params);
    $data['pengaduan'] = $stmt->fetchAll();

    if ($scope === 'semua' && hasPermission($permissions, 'kategori.read')) {
        $data['kategori'] = $db->query(
            'SELECT k.nama_kategori, COUNT(p.id_pengaduan)
             FROM kategori k LEFT JOIN pengaduan p ON p.id_kategori = k.id_kategori
             GROUP BY k.id_kategori, k.nama_kategori ORDER BY k.nama_kategori'
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    if ($scope === 'tugas' || $scope === 'milik_dan_tugas') {
        $stmt = $db->prepare(
            "SELECT p.prioritas, COUNT(*) FROM pengaduan p WHERE $filter GROUP BY p.prioritas"
        );
        $stmt->execute($params);
        $data['prioritas'] = array_replace(['Rendah' => 0, 'Sedang' => 0, 'Tinggi' => 0],
            $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    return $data;
}

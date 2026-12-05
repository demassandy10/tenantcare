<?php
declare(strict_types=1);

if (!defined('TENANTCARE_LOG')) {
    http_response_code(403);
    exit;
}

const SUMBER_LOG = ' FROM log_aktivitas l LEFT JOIN users u USING (id_user) LEFT JOIN roles r ON r.id_role=u.id_role';
const KOLOM_LOG = 'SELECT l.id_log,l.created_at,l.modul,l.aktivitas,l.deskripsi,u.nama_lengkap,r.nama_role';

function filterAktivitas(array $input): array
{
    $awal = filterTanggal($input, 'awal');
    $akhir = filterTanggal($input, 'akhir');
    validasiRentang($awal, $akhir);
    return ['q'=>mb_substr(nilaiForm($input, 'q'), 0, 150), 'pengguna'=>filterId($input, 'pengguna'),
        'modul'=>mb_substr(nilaiForm($input, 'modul'), 0, 50),
        'aktivitas'=>mb_substr(nilaiForm($input, 'aktivitas'), 0, 100), 'awal'=>$awal, 'akhir'=>$akhir];
}

function rincianAktivitas(PDO $db, int $id): ?array
{
    return kueriTerikat($db, KOLOM_LOG . SUMBER_LOG . ' WHERE l.id_log=?', [$id])->fetch() ?: null;
}

function daftarAktivitas(PDO $db, array $filter, int $page): array
{
    $hari = waktuJakarta();
    $stats = kueriTerikat($db,
        'SELECT COUNT(*) AS total, COUNT(DISTINCT id_user) AS pengguna,
         COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) AS hari,
         COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS bulan FROM log_aktivitas',
        [$hari->format('Y-m-d 00:00:00'), $hari->format('Y-m-d 23:59:59'),
            $hari->modify('first day of this month')->format('Y-m-d 00:00:00'),
            $hari->modify('first day of next month')->format('Y-m-d 00:00:00')])->fetch();
    $where = [];
    $params = [];
    foreach (['pengguna'=>'l.id_user=?','modul'=>'l.modul=?','aktivitas'=>'l.aktivitas=?',
        'awal'=>'l.created_at>=?','akhir'=>'l.created_at<=?'] as $key => $sql) {
        if ($filter[$key] !== null && $filter[$key] !== '') {
            $where[] = $sql;
            $params[] = $key === 'akhir' ? $filter[$key] . ' 23:59:59' : $filter[$key];
        }
    }
    if ($filter['q'] !== '') {
        $where[] = '(LOCATE(?,u.nama_lengkap)>0 OR LOCATE(?,l.deskripsi)>0)';
        array_push($params, $filter['q'], $filter['q']);
    }
    $sumber = SUMBER_LOG . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));
    $total = (int) kueriTerikat($db, 'SELECT COUNT(*)' . $sumber, $params)->fetchColumn();
    $halaman = max(1, (int) ceil($total / 20));
    $page = min($page, $halaman);
    $offset = ($page - 1) * 20;
    $baris = kueriTerikat($db, KOLOM_LOG . $sumber . " ORDER BY l.created_at DESC,l.id_log DESC LIMIT 20 OFFSET $offset", $params);
    $opsi = [
        'pengguna' => $db->query('SELECT DISTINCT u.id_user,u.nama_lengkap FROM log_aktivitas l JOIN users u USING (id_user)
            ORDER BY u.nama_lengkap,u.id_user')->fetchAll(PDO::FETCH_KEY_PAIR),
        'modul' => $db->query('SELECT DISTINCT modul FROM log_aktivitas ORDER BY modul')->fetchAll(PDO::FETCH_COLUMN),
        'aktivitas' => $db->query('SELECT DISTINCT aktivitas FROM log_aktivitas ORDER BY aktivitas')->fetchAll(PDO::FETCH_COLUMN),
    ];
    return compact('stats', 'baris', 'opsi', 'total', 'halaman', 'page', 'offset');
}

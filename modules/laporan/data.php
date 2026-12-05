<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit;
}

const STATUS_LAPORAN = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];
const PRIORITAS_LAPORAN = ['Rendah', 'Sedang', 'Tinggi'];
const DURASI_LAPORAN = "CASE WHEN p.status = 'Selesai' AND p.tanggal_selesai >= p.tanggal_pengaduan
    THEN TIMESTAMPDIFF(SECOND, p.tanggal_pengaduan, p.tanggal_selesai) END";

function rentangLaporan(string $periode, DateTimeImmutable $hari): array
{
    $mulai = $hari->modify('first day of this month');
    $akhir = $hari->modify('last day of this month');
    [$a, $b] = match ($periode) {
        'hari' => [$hari, $hari],
        'minggu' => [$hari->modify('monday this week'), $hari->modify('sunday this week')],
        'lalu' => [$mulai->modify('first day of last month'), $mulai->modify('last day of last month')],
        'semua' => [null, null],
        default => [$mulai, $akhir],
    };
    return [$a?->format('Y-m-d') ?? '', $b?->format('Y-m-d') ?? ''];
}

function filterLaporan(array $input): array
{
    $periode = nilaiForm($input, 'periode');
    if ($periode !== '' && !in_array($periode, ['hari', 'minggu', 'bulan', 'lalu', 'semua', 'manual'], true)) {
        throw new DomainException('Periode tidak valid.');
    }
    if ($periode === 'manual' || ($periode === '' && (array_key_exists('awal', $input) || array_key_exists('akhir', $input)))) {
        $awal = filterTanggal($input, 'awal');
        $akhir = filterTanggal($input, 'akhir');
        $periode = 'manual';
    } else {
        $periode = $periode === '' ? 'bulan' : $periode;
        [$awal, $akhir] = rentangLaporan($periode, waktuJakarta());
    }
    validasiRentang($awal, $akhir);
    $status = nilaiForm($input, 'status');
    $prioritas = nilaiForm($input, 'prioritas');
    $urut = nilaiForm($input, 'urut') ?: 'baru';
    if (($status !== '' && !in_array($status, STATUS_LAPORAN, true))
        || ($prioritas !== '' && !in_array($prioritas, PRIORITAS_LAPORAN, true))
        || !in_array($urut, ['baru', 'lama'], true)) {
        throw new DomainException('Status, prioritas, atau pengurutan tidak valid.');
    }
    return ['periode' => $periode, 'awal' => $awal, 'akhir' => $akhir,
        'kategori' => filterId($input, 'kategori'), 'status' => $status, 'prioritas' => $prioritas,
        'petugas' => filterId($input, 'petugas'), 'blok' => mb_substr(nilaiForm($input, 'blok'), 0, 30),
        'unit' => filterId($input, 'unit'), 'q' => mb_substr(nilaiForm($input, 'q'), 0, 150), 'urut' => $urut];
}

function sumberLaporan(array $filter, array $izin, int $aktor): array
{
    [$scope, $params] = filterPengaduan($izin, $aktor);
    $where = [$scope];
    foreach (['kategori'=>'p.id_kategori = ?', 'status'=>'p.status = ?', 'prioritas'=>'p.prioritas = ?',
        'petugas'=>'p.id_petugas = ?', 'unit'=>'p.id_unit = ?', 'blok'=>'hu.blok = ?',
        'awal'=>'p.tanggal_pengaduan >= ?', 'akhir'=>'p.tanggal_pengaduan <= ?'] as $key => $sql) {
        if ($filter[$key] !== null && $filter[$key] !== '') {
            $where[] = $sql;
            $params[] = $key === 'akhir' ? $filter[$key] . ' 23:59:59' : $filter[$key];
        }
    }
    if ($filter['q'] !== '') {
        $where[] = '(LOCATE(?, p.kode_pengaduan) > 0 OR LOCATE(?, p.judul_pengaduan) > 0)';
        array_push($params, $filter['q'], $filter['q']);
    }
    return [' FROM pengaduan p JOIN users t ON t.id_user=p.id_tenant JOIN unit hu ON hu.id_unit=p.id_unit
        JOIN kategori k ON k.id_kategori=p.id_kategori LEFT JOIN users pt ON pt.id_user=p.id_petugas
        WHERE ' . implode(' AND ', $where), $params];
}

function statistikLaporan(PDO $db, array $sumber): array
{
    [$from, $params] = $sumber;
    $data = kueriTerikat($db, 'SELECT p.status, COUNT(*) AS jumlah ' . $from . ' GROUP BY p.status', $params)
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $status = array_replace(array_fill_keys(STATUS_LAPORAN, 0), $data);
    $rata = kueriTerikat($db, 'SELECT AVG(' . DURASI_LAPORAN . ')' . $from, $params)->fetchColumn();
    return ['status'=>$status, 'total'=>array_sum($status), 'rata'=>$rata];
}

function grafikLaporan(PDO $db, array $sumber, array $filter): array
{
    [$from, $params] = $sumber;
    $kategori = kueriTerikat($db,
        'SELECT k.nama_kategori, COUNT(*)' . $from . ' GROUP BY k.id_kategori,k.nama_kategori ORDER BY k.nama_kategori',
        $params)->fetchAll(PDO::FETCH_KEY_PAIR);
    $harian = $filter['awal'] !== '' && $filter['akhir'] !== ''
        && (new DateTimeImmutable($filter['awal']))->diff(new DateTimeImmutable($filter['akhir']))->days <= 60;
    $format = $harian ? '%Y-%m-%d' : '%Y-%m';
    $tren = kueriTerikat($db, "SELECT DATE_FORMAT(p.tanggal_pengaduan, '$format') AS periode, COUNT(*)"
        . $from . ' GROUP BY periode ORDER BY periode', $params)->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($harian && $tren !== []) {
        $hari = new DateTimeImmutable($filter['awal']);
        while (($label = $hari->format('Y-m-d')) <= $filter['akhir']) {
            $tren[$label] ??= 0;
            $hari = $hari->modify('+1 day');
        }
        ksort($tren);
    }
    return ['kategori'=>$kategori, 'tren'=>$tren, 'harian'=>$harian];
}

function ringkasanPetugasLaporan(PDO $db, array $sumber, bool $semua): array
{
    [$from, $params] = $sumber;
    $ringkasan = 'SELECT p.id_petugas, COUNT(*) AS total,
        SUM(p.status = \'Menunggu\') AS menunggu, SUM(p.status = \'Diproses\') AS diproses,
        SUM(p.status = \'Selesai\') AS selesai, SUM(p.status = \'Ditolak\') AS ditolak,
        AVG(' . DURASI_LAPORAN . ') AS rata' . $from . ' AND p.id_petugas IS NOT NULL GROUP BY p.id_petugas';
    $barisKosong = $semua ? " OR r.nama_role = 'Petugas'" : '';
    return kueriTerikat($db,
        "SELECT u.nama_lengkap, s.total, s.menunggu, s.diproses, s.selesai, s.ditolak, s.rata
         FROM users u JOIN roles r USING (id_role)
         LEFT JOIN ($ringkasan) s ON s.id_petugas=u.id_user
         WHERE s.id_petugas IS NOT NULL $barisKosong ORDER BY u.nama_lengkap,u.id_user", $params)->fetchAll();
}

function barisLaporan(PDO $db, array $sumber, array $filter, ?int $offset): PDOStatement
{
    [$from, $params] = $sumber;
    $urut = $filter['urut'] === 'lama' ? 'ASC' : 'DESC';
    $limit = $offset === null ? '' : " LIMIT 10 OFFSET $offset";
    return kueriTerikat($db, 'SELECT p.id_pengaduan, p.kode_pengaduan, p.tanggal_pengaduan, t.nama_lengkap AS tenant,
        hu.nomor_unit, k.nama_kategori, p.judul_pengaduan, p.prioritas, p.status, pt.nama_lengkap AS petugas,
        p.tanggal_selesai, ' . DURASI_LAPORAN . ' AS durasi' . $from
        . " ORDER BY p.tanggal_pengaduan $urut, p.id_pengaduan $urut" . $limit, $params);
}

function opsiLaporan(PDO $db, array $izin, int $aktor): array
{
    [$scope, $params] = filterPengaduan($izin, $aktor);
    $semua = cakupanPengaduan($izin) === 'semua';
    $unit = kueriTerikat($db, 'SELECT DISTINCT hu.id_unit, hu.nomor_unit, hu.blok FROM unit hu'
        . ($semua ? '' : " JOIN pengaduan p ON p.id_unit=hu.id_unit WHERE $scope") . ' ORDER BY hu.nomor_unit',
        $semua ? [] : $params)->fetchAll();
    $petugas = kueriTerikat($db, 'SELECT DISTINCT u.id_user, u.nama_lengkap FROM users u'
        . ($semua ? " JOIN roles r USING (id_role) WHERE r.nama_role = 'Petugas' OR EXISTS (SELECT 1 FROM pengaduan p WHERE p.id_petugas=u.id_user)"
            : " JOIN pengaduan p ON p.id_petugas=u.id_user WHERE $scope") . ' ORDER BY u.nama_lengkap',
        $semua ? [] : $params)->fetchAll(PDO::FETCH_KEY_PAIR);
    return ['kategori'=>$db->query('SELECT id_kategori,nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR),
        'petugas'=>$petugas, 'unit'=>array_column($unit, 'nomor_unit', 'id_unit'),
        'blok'=>array_values(array_unique(array_column($unit, 'blok')))];
}

function persenLaporan(int $selesai, int $total): string
{
    return number_format($total === 0 ? 0 : 100 * $selesai / $total, 1, ',', '.') . '%';
}

function durasiLaporan(mixed $detik, string $kosong = '—'): string
{
    if ($detik === null) {
        return $kosong;
    }
    $jam = (float) $detik / 3600;
    return $jam >= 24 ? number_format($jam / 24, 1, ',', '.') . ' hari'
        : number_format($jam, 1, ',', '.') . ' jam';
}

function kolomLaporan(): array
{
    return ['Kode pengaduan', 'Tanggal pengaduan', 'Nama Tenant', 'Nomor unit', 'Kategori', 'Judul pengaduan',
        'Prioritas', 'Status', 'Petugas', 'Tanggal selesai', 'Durasi penyelesaian'];
}

function selLaporan(array $row): array
{
    return [$row['kode_pengaduan'], $row['tanggal_pengaduan'], $row['tenant'], $row['nomor_unit'],
        $row['nama_kategori'], $row['judul_pengaduan'], $row['prioritas'], $row['status'],
        $row['petugas'] ?? 'Belum Ditugaskan', $row['tanggal_selesai'] ?? '', durasiLaporan($row['durasi'])];
}

function amanCsv(string $nilai): string
{
    // Spreadsheet dapat mengabaikan whitespace dan karakter format sebelum tanda formula.
    return preg_match('/\A(?:[\t\r\n]|[\p{Z}\p{C}]*[=+\-@＝＋－＠])/u', $nilai) ? "'" . $nilai : $nilai;
}

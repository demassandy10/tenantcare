<?php
declare(strict_types=1);

if (!defined('TENANTCARE_LAPORAN')) {
    http_response_code(403);
    exit;
}

function deskripsiPeriode(array $filter): string
{
    return match (true) {
        $filter['awal'] !== '' && $filter['akhir'] !== '' => $filter['awal'] . ' sampai ' . $filter['akhir'],
        $filter['awal'] !== '' => 'Mulai ' . $filter['awal'],
        $filter['akhir'] !== '' => 'Sampai ' . $filter['akhir'],
        default => 'Semua periode',
    };
}

function opsiFilterLaporan(array $list, mixed $dipilih): void
{
    foreach ($list as $id => $label) {
        ?>
        <option value="<?= e((string) $id) ?>"<?= (string) $id === (string) $dipilih ? ' selected' : '' ?>><?= e((string) $label) ?></option>
        <?php
    }
}

function kartuLaporan(array $stats): void
{
    $item = ['Total pengaduan' => $stats['total']] + $stats['status'] + [
        'Persentase penyelesaian' => persenLaporan((int) $stats['status']['Selesai'], $stats['total']),
        'Rata-rata penyelesaian' => durasiLaporan($stats['rata'], 'Belum Ada Data'),
    ];
    ?>
    <dl class="stats" aria-label="Statistik laporan">
        <?php foreach ($item as $label => $nilai): ?>
            <div class="stat"><dt><?= e($label) ?></dt><dd><?= e((string) $nilai) ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <?php
}

function grafikBatangLaporan(string $judul, array $data): void
{
    $max = max([1, ...array_values($data)]);
    ?>
    <section class="panel">
        <h2><?= e($judul) ?></h2>
        <?php if (array_sum($data) === 0): ?>
            <p class="empty">Belum ada data pada filter ini.</p>
        <?php else: ?>
            <ul class="chart report-chart">
                <?php foreach ($data as $label => $jumlah): ?>
                    <li><div><span><?= e($label) ?></span><strong><?= (int) $jumlah ?></strong></div>
                        <progress class="<?= e(strtolower($label)) ?>" max="<?= (int) $max ?>"
                            value="<?= (int) $jumlah ?>" aria-label="<?= e($label) ?>"></progress></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php
}

function tabelLaporan(iterable $baris, int $total, int $offset, bool $cetak): void
{
    ?>
    <section class="panel">
        <h2 id="tabel-laporan">Data pengaduan</h2>
        <p><?= $total ?> pengaduan ditemukan.</p>
        <?php if ($total === 0): ?><p class="empty">Tidak ada pengaduan pada filter ini.</p>
        <?php else: ?>
            <div class="table-scroll" <?= $cetak ? '' : 'tabindex="0" role="region" aria-labelledby="tabel-laporan"' ?>>
                <table class="tabel-laporan"><thead><tr><th scope="col">No.</th>
                    <?php foreach (kolomLaporan() as $kolom): ?><th scope="col"><?= e($kolom) ?></th><?php endforeach; ?>
                    <?php if (!$cetak): ?><th scope="col">Aksi</th><?php endif; ?>
                </tr></thead><tbody>
                <?php foreach ($baris as $row): ?>
                    <tr><td><?= ++$offset ?></td>
                        <?php foreach (selLaporan($row) as $index => $nilai): ?>
                            <td><?php if (!$cetak && $index === 7): ?>
                                <span class="status <?= e(strtolower($nilai)) ?>"><?= e($nilai) ?></span>
                            <?php else: ?><?= e($nilai === '' ? '—' : $nilai) ?><?php endif; ?></td>
                        <?php endforeach; ?>
                        <?php if (!$cetak): ?><td><a class="action" href="pengaduan.php?aksi=detail&amp;id=<?= (int) $row['id_pengaduan'] ?>">Detail</a></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

function tampilRingkasanPetugasLaporan(array $ringkasan): void
{
    ?>
    <section class="panel">
        <h2 id="ringkasan-petugas">Ringkasan Penanganan Petugas</h2>
        <p>Hitungan mengikuti petugas yang saat ini tercatat sebagai penanggung jawab. Durasi dihitung sejak pengaduan dibuat.</p>
        <?php if ($ringkasan === []): ?><p class="empty">Belum ada data petugas dalam cakupan laporan.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="ringkasan-petugas">
                <table><thead><tr>
                    <?php foreach (['Petugas', 'Total tugas', 'Menunggu', 'Diproses', 'Selesai', 'Ditolak', 'Penyelesaian', 'Rata-rata durasi'] as $label): ?>
                        <th scope="col"><?= e($label) ?></th>
                    <?php endforeach; ?>
                </tr></thead><tbody>
                <?php foreach ($ringkasan as $row): ?>
                    <tr><td><?= e($row['nama_lengkap']) ?></td>
                        <?php foreach (['total','menunggu','diproses','selesai','ditolak'] as $key): ?><td><?= (int) $row[$key] ?></td><?php endforeach; ?>
                        <td><?= e(persenLaporan((int) $row['selesai'], (int) $row['total'])) ?></td><td><?= e(durasiLaporan($row['rata'], 'Belum Ada Data')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

function tampilLaporan(array $filter, array $opsi, ?string $pesan, array $stats, array $grafik,
    iterable $baris, array $ringkasan, int $page, int $halaman): void
{
    ?>
    <header class="page-heading"><div><h1>Laporan Pengaduan</h1><p><?= e(deskripsiPeriode($filter)) ?> · WIB</p></div></header>
    <section class="panel">
        <h2>Filter laporan</h2>
        <?php if ($pesan !== null): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
        <form class="filters" method="get" action="laporan.php">
            <label>Periode
                <select name="periode" id="periode-laporan"><?php opsiFilterLaporan([
                    'hari'=>'Hari ini','minggu'=>'Minggu ini','bulan'=>'Bulan ini','lalu'=>'Bulan lalu',
                    'semua'=>'Semua periode','manual'=>'Rentang tanggal'], $filter['periode']); ?></select>
            </label>
            <label>Tanggal mulai<input type="date" name="awal" value="<?= e($filter['awal']) ?>"></label>
            <label>Tanggal akhir<input type="date" name="akhir" value="<?= e($filter['akhir']) ?>"></label>
            <?php foreach (['kategori'=>'Kategori','status'=>'Status','prioritas'=>'Prioritas','petugas'=>'Petugas','blok'=>'Blok','unit'=>'Unit hunian'] as $id => $label): ?>
                <?php $list = match ($id) {
                    'status' => array_combine(STATUS_LAPORAN, STATUS_LAPORAN),
                    'prioritas' => array_combine(PRIORITAS_LAPORAN, PRIORITAS_LAPORAN),
                    'blok' => array_combine($opsi['blok'], $opsi['blok']),
                    default => $opsi[$id],
                }; ?>
                <label><?= e($label) ?><select name="<?= e($id) ?>"><option value="">Semua</option>
                    <?php opsiFilterLaporan($list, $filter[$id]); ?></select></label>
            <?php endforeach; ?>
            <label>Cari kode atau judul<input type="search" name="q" maxlength="150" value="<?= e($filter['q']) ?>"></label>
            <label>Urut tanggal<select name="urut"><?php opsiFilterLaporan(['baru'=>'Terbaru','lama'=>'Terlama'], $filter['urut']); ?></select></label>
            <button class="action primary" type="submit">Tampilkan Laporan</button>
            <a class="action" href="laporan.php">Reset Filter</a>
        </form>
        <form class="row-actions" method="post" action="laporan.php?aksi=cetak">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <?php foreach (array_replace($filter, ['periode'=>'manual']) as $key => $nilai): ?>
                <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $nilai) ?>">
            <?php endforeach; ?>
            <button class="action" type="submit">Cetak Laporan</button>
            <button class="action" type="submit" formaction="laporan.php?aksi=csv">Export CSV</button>
        </form>
    </section>
    <?php kartuLaporan($stats); ?>
    <div class="panels">
        <?php grafikBatangLaporan('Distribusi status', $stats['status']); ?>
        <?php grafikBatangLaporan('Pengaduan per kategori', $grafik['kategori']); ?>
        <?php grafikBatangLaporan($grafik['harian'] ? 'Tren harian' : 'Tren bulanan', $grafik['tren']); ?>
    </div>
    <?php tabelLaporan($baris, $stats['total'], ($page - 1) * 10, false); ?>
    <nav class="pagination" aria-label="Halaman laporan">
        <span>Halaman <?= $page ?> dari <?= $halaman ?></span>
        <?php foreach ([$page-1=>'Sebelumnya',$page+1=>'Berikutnya'] as $n => $label): ?>
            <?php if ($n >= 1 && $n <= $halaman): ?><a class="action" href="laporan.php?<?= e(http_build_query(array_replace($filter, ['page'=>$n]))) ?>"><?= e($label) ?></a><?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php tampilRingkasanPetugasLaporan($ringkasan); ?>
    <?php
}

function tampilCetakLaporan(array $config, array $pengguna, array $filter, array $stats, iterable $baris, array $ringkasan): void
{
    ?>
    <!doctype html>
    <html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Pengaduan <?= e($config['name']) ?></title>
    <link rel="icon" href="<?= e(urlTenantCare('assets/icons/tenantcare.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/dashboard.css"><link rel="stylesheet" href="assets/css/print.css">
    <script src="assets/js/laporan.js" defer></script></head>
    <body><main class="content">
        <header><img src="assets/icons/tenantcare.svg" width="32" height="32" alt="">
            <h1>Laporan Pengaduan <?= e($config['name']) ?></h1>
            <p><?= e(deskripsiPeriode($filter)) ?> · WIB</p>
            <p>Disiapkan <?= e(waktuJakarta()->format('Y-m-d H:i:s')) ?> WIB oleh <?= e($pengguna['nama_lengkap']) ?>.</p>
        </header>
        <div class="print-actions"><button type="button" id="cetak-laporan">Cetak atau Simpan PDF</button> <a href="laporan.php?<?= e(http_build_query($filter)) ?>">Kembali ke laporan</a></div>
        <?php kartuLaporan($stats); tabelLaporan($baris, $stats['total'], 0, true); tampilRingkasanPetugasLaporan($ringkasan); ?>
    </main></body></html>
    <?php
}

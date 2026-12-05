<?php
declare(strict_types=1);

if (!defined('TENANTCARE_LOG')) {
    http_response_code(403);
    exit;
}

function tampilAktivitas(array $filter, array $data, ?string $pesan): void
{
    ?>
    <header class="page-heading"><div><h1>Log Aktivitas</h1><p>Waktu ditampilkan dalam WIB. Role menunjukkan role pengguna saat ini.</p></div></header>
    <dl class="stats" aria-label="Statistik aktivitas">
        <?php foreach (['total'=>'Total aktivitas','hari'=>'Aktivitas hari ini','bulan'=>'Aktivitas bulan ini',
            'pengguna'=>'Pengguna tercatat'] as $key => $label): ?>
            <div class="stat"><dt><?= e($label) ?></dt><dd><?= (int) $data['stats'][$key] ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <section class="panel">
        <h2 id="daftar-log">Daftar aktivitas</h2>
        <?php if ($pesan !== null): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
        <form class="filters" method="get" action="aktivitas.php">
            <label>Cari nama pengguna atau deskripsi<input type="search" name="q" maxlength="150" value="<?= e($filter['q']) ?>"></label>
            <?php foreach (['pengguna'=>'Pengguna','modul'=>'Modul','aktivitas'=>'Jenis aktivitas'] as $key => $label): ?>
                <label><?= e($label) ?><select name="<?= e($key) ?>"><option value="">Semua</option>
                    <?php foreach ($data['opsi'][$key] as $id => $item): ?>
                        <?php $value = $key === 'pengguna' ? (string) $id : $item; ?>
                        <option value="<?= e($value) ?>"<?= (string) $filter[$key] === $value ? ' selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <?php endforeach; ?>
            <label>Tanggal mulai<input type="date" name="awal" value="<?= e($filter['awal']) ?>"></label>
            <label>Tanggal akhir<input type="date" name="akhir" value="<?= e($filter['akhir']) ?>"></label>
            <button class="action primary" type="submit">Cari</button><a class="action" href="aktivitas.php">Reset Filter</a>
        </form>
        <p><?= $data['total'] ?> aktivitas ditemukan.</p>
        <?php if ($data['total'] === 0): ?><p class="empty">Tidak ada aktivitas sesuai filter.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="daftar-log">
                <table><thead><tr>
                    <?php foreach (['No.','Waktu','Pengguna','Role saat ini','Modul','Aktivitas','Deskripsi','Detail'] as $kolom): ?>
                        <th scope="col"><?= e($kolom) ?></th>
                    <?php endforeach; ?>
                </tr></thead><tbody>
                <?php $nomor = $data['offset']; foreach ($data['baris'] as $item): ?>
                    <tr><td><?= ++$nomor ?></td><td><?= e($item['created_at']) ?></td>
                        <td><?= e($item['nama_lengkap'] ?? 'Akun tidak tersedia') ?></td><td><?= e($item['nama_role'] ?? '—') ?></td>
                        <td><?= e($item['modul']) ?></td><td><?= e($item['aktivitas']) ?></td>
                        <td><?= e(mb_strimwidth($item['deskripsi'] ?? '—', 0, 100, '…')) ?></td>
                        <td><a class="action" href="aktivitas.php?aksi=detail&amp;id=<?= (int) $item['id_log'] ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>
        <nav class="pagination" aria-label="Halaman aktivitas">
            <span>Halaman <?= $data['page'] ?> dari <?= $data['halaman'] ?></span>
            <?php foreach ([$data['page']-1=>'Sebelumnya',$data['page']+1=>'Berikutnya'] as $n => $label): ?>
                <?php if ($n >= 1 && $n <= $data['halaman']): ?><a class="action" href="aktivitas.php?<?= e(http_build_query(array_replace($filter, ['page'=>$n]))) ?>"><?= e($label) ?></a><?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </section>
    <?php
}

function tampilRincianAktivitas(array $row): void
{
    $item = ['ID log'=>(string) $row['id_log'], 'Nama pengguna'=>$row['nama_lengkap'] ?? 'Akun tidak tersedia',
        'Role pengguna saat ini'=>$row['nama_role'] ?? '—', 'Modul'=>$row['modul'],
        'Jenis aktivitas'=>$row['aktivitas'], 'Waktu (WIB)'=>$row['created_at']];
    ?>
    <header class="page-heading"><h1>Detail Aktivitas</h1><a class="action" href="aktivitas.php">Kembali</a></header>
    <section class="panel">
        <dl class="user-detail"><?php foreach ($item as $label => $nilai): ?>
            <div><dt><?= e($label) ?></dt><dd><?= e($nilai) ?></dd></div>
        <?php endforeach; ?></dl>
        <h2>Deskripsi lengkap</h2><p class="multiline"><?= e($row['deskripsi'] ?? '—') ?></p>
    </section>
    <?php
}

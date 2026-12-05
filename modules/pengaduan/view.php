<?php
declare(strict_types=1);

if (!defined('TENANTCARE_PENGADUAN')) {
    http_response_code(403);
    exit;
}

function badgePengaduan(string $label, bool $prioritas = false): void
{
    $kelas = $prioritas ? (['Rendah' => 'selesai', 'Sedang' => 'diproses', 'Tinggi' => 'ditolak'][$label] ?? '')
        : strtolower($label);
    ?>
    <span class="status <?= e($kelas) ?>"><?= e($label) ?></span>
    <?php
}

function opsiPengaduan(array $opsi, string $selected): void
{
    foreach ($opsi as $key => $label) {
        ?>
        <option value="<?= e((string) $key) ?>"<?= (string) $key === $selected ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php
    }
}

function aksiPengaduan(array $row, array $izin, int $aktor, bool $modal): void
{
    if (!pengaduanBelumDitangani($row)) {
        return;
    }
    $id = (int) $row['id_pengaduan'];
    ?>
    <?php if (bolehMutasiPengaduan($izin, $aktor, $row, 'update')): ?>
        <a class="action edit" href="pengaduan.php?aksi=edit&amp;id=<?= $id ?>">Edit</a>
    <?php endif; ?>
    <?php if (bolehMutasiPengaduan($izin, $aktor, $row, 'delete')): ?>
        <a class="action danger" href="pengaduan.php?aksi=confirm&amp;id=<?= $id ?>"
            <?php if ($modal): ?>
                data-aksi-hapus="pengaduan.php?aksi=delete&amp;id=<?= $id ?>"
                data-pesan-hapus="<?= e('Hapus pengaduan ' . $row['kode_pengaduan'] . ' secara permanen?') ?>"
            <?php endif; ?>>Hapus</a>
    <?php endif; ?>
    <?php
}

function tampilDaftarPengaduan(string $judul, array $daftar, array $filter, array $kategori,
    ?string $scope, array $izin, int $aktor, bool $riwayat, bool $bisaBuat): void
{
    $semua = !$riwayat && $scope === 'semua';
    $tugas = !$riwayat && $scope === 'tugas';
    $url = static fn (int $page) => 'pengaduan.php?' . http_build_query(
        array_replace($filter, ['page' => $page, 'aksi' => $riwayat ? 'riwayat' : null])
    );
    $stats = [($scope === 'milik' ? 'Total pengaduan pribadi' : 'Total pengaduan') => array_sum($daftar['stats'])]
        + $daftar['stats'];
    if ($tugas) {
        $stats = ['Total tugas' => array_sum($daftar['stats']), 'Menunggu penanganan' => $daftar['stats']['Menunggu'],
            'Sedang diproses' => $daftar['stats']['Diproses'], 'Selesai' => $daftar['stats']['Selesai']];
    }
    $statusFilter = $riwayat ? ['Selesai', 'Ditolak'] : ($tugas ? ['Menunggu', 'Diproses'] : STATUS_PENGADUAN);
    ?>
    <header class="page-heading">
        <h1><?= e($judul) ?></h1>
        <?php if (!$riwayat && $bisaBuat): ?>
            <a class="action primary" href="pengaduan.php?aksi=create">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                    <path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                Buat Pengaduan
            </a>
        <?php endif; ?>
    </header>
    <?php if (!$riwayat): ?>
        <dl class="stats" aria-label="Statistik pengaduan">
            <?php foreach ($stats as $label => $jumlah): ?>
                <div class="stat"><dt><?= e($label) ?></dt><dd><?= (int) $jumlah ?></dd></div>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>
    <section class="panel">
        <h2 id="judul-pengaduan">Daftar pengaduan</h2>
        <form class="filters" method="get" action="pengaduan.php">
            <?php if ($riwayat): ?><input type="hidden" name="aksi" value="riwayat"><?php endif; ?>
            <label>Cari pengaduan
                <input type="search" name="q" maxlength="150" value="<?= e($filter['q']) ?>"
                    placeholder="<?= $semua ? 'Kode, judul, Tenant, atau unit' : 'Kode atau judul' ?>">
            </label>
            <label>Kategori
                <select name="kategori"><option value="">Semua kategori</option>
                    <?php opsiPengaduan($kategori, (string) $filter['kategori']); ?>
                </select>
            </label>
            <label>Status
                <select name="status"><option value="">Semua status</option>
                    <?php opsiPengaduan(array_combine($statusFilter, $statusFilter), $filter['status']); ?>
                </select>
            </label>
            <?php if ($semua || $tugas): ?>
                <label>Prioritas
                    <select name="prioritas"><option value="">Semua prioritas</option>
                        <?php opsiPengaduan(array_combine(PRIORITAS_PENGADUAN, PRIORITAS_PENGADUAN), $filter['prioritas']); ?>
                    </select>
                </label>
            <?php endif; ?>
            <?php if ($semua): ?>
                <label>Dari tanggal<input type="date" name="awal" value="<?= e($filter['awal'] ?? '') ?>"></label>
                <label>Sampai tanggal<input type="date" name="akhir" value="<?= e($filter['akhir'] ?? '') ?>"></label>
            <?php endif; ?>
            <button class="action primary" type="submit">Cari</button>
            <a class="action" href="<?= $riwayat ? 'pengaduan.php?aksi=riwayat' : 'pengaduan.php' ?>">Atur ulang</a>
        </form>
        <?php if ($daftar['rows'] === []): ?>
            <p class="empty" role="status"><?= $tugas && ($daftar['stats']['Menunggu'] + $daftar['stats']['Diproses']) === 0
                ? 'Belum ada pengaduan yang ditugaskan kepada Anda.'
                : 'Tidak ada pengaduan yang sesuai.' ?></p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="judul-pengaduan">
                <table class="<?= $semua ? 'users-table' : '' ?>">
                    <thead><tr>
                        <?php if ($semua): ?><th scope="col">No.</th><?php endif; ?>
                        <th scope="col">Kode pengaduan</th><th scope="col">Tanggal pengaduan</th>
                        <?php if ($semua || $tugas): ?><th scope="col">Tenant</th><?php endif; ?>
                        <?php if ($scope !== 'milik' || $riwayat): ?><th scope="col">Unit hunian</th><?php endif; ?>
                        <th scope="col">Kategori</th><th scope="col">Judul pengaduan</th>
                        <th scope="col">Prioritas</th><th scope="col">Status</th>
                        <?php if ($semua || ($scope === 'milik' && !$riwayat)): ?><th scope="col">Petugas</th><?php endif; ?>
                        <?php if ($riwayat): ?><th scope="col">Tanggal penyelesaian</th><?php endif; ?>
                        <th scope="col">Aksi</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($daftar['rows'] as $index => $row): ?>
                        <tr>
                            <?php if ($semua): ?><td><?= ($daftar['page'] - 1) * 10 + $index + 1 ?></td><?php endif; ?>
                            <td><?= e($row['kode_pengaduan']) ?></td><td><?= e($row['tanggal_pengaduan']) ?></td>
                            <?php if ($semua || $tugas): ?><td><?= e($row['tenant']) ?></td><?php endif; ?>
                            <?php if ($scope !== 'milik' || $riwayat): ?><td><?= e($row['nomor_unit']) ?></td><?php endif; ?>
                            <td><?= e($row['nama_kategori']) ?></td><td><strong><?= e($row['judul_pengaduan']) ?></strong></td>
                            <td><?php badgePengaduan($row['prioritas'], true); ?></td>
                            <td><?php badgePengaduan($row['status']); ?></td>
                            <?php if ($semua || ($scope === 'milik' && !$riwayat)): ?><td><?= e($row['petugas'] ?? 'Belum Ditugaskan') ?></td><?php endif; ?>
                            <?php if ($riwayat): ?><td><?= e($row['tanggal_selesai'] ?? '—') ?></td><?php endif; ?>
                            <td><div class="row-actions">
                                <a class="action" href="pengaduan.php?aksi=detail&amp;id=<?= (int) $row['id_pengaduan'] ?>">Detail</a>
                                <?php if (!$riwayat) { aksiPengaduan($row, $izin, $aktor, true); } ?>
                                <?php if ($tugas): ?>
                                    <?php foreach (['start' => 'Mulai Penanganan', 'respond' => 'Berikan Tanggapan',
                                        'complete' => 'Selesaikan Pengaduan'] as $aksi => $label): ?>
                                        <?php if (berwenangMenangani($aksi, $izin, $aktor, $row) && penangananTersedia($aksi, $row)): ?>
                                            <a class="action" href="pengaduan.php?aksi=detail&amp;id=<?= (int) $row['id_pengaduan'] ?>#<?= e($aksi) ?>"><?= e($label) ?></a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <nav class="pagination" aria-label="Halaman daftar pengaduan">
                <span><?= $daftar['total'] ?> pengaduan · Halaman <?= $daftar['page'] ?> dari <?= $daftar['halaman'] ?></span>
                <div class="row-actions">
                    <?php if ($daftar['page'] > 1): ?>
                        <a class="action" href="<?= e($url($daftar['page'] - 1)) ?>">Sebelumnya</a>
                    <?php endif; ?>
                    <?php if ($daftar['page'] < $daftar['halaman']): ?>
                        <a class="action" href="<?= e($url($daftar['page'] + 1)) ?>">Berikutnya</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    </section>
    <?php if (hasPermission($izin, 'pengaduan.delete') && !$tugas && !$riwayat) {
        renderDialogHapus('Hapus pengaduan?', 'pengaduan.php?aksi=delete');
    }
}

function tampilFormPengaduan(array $nilai, ?array $pelapor, array $kategori, ?int $id, string $aksi,
    ?string $pesan, string $kembali): void
{
    $edit = $aksi === 'edit';
    ?>
    <header class="page-heading"><h1><?= $edit ? 'Edit Pengaduan' : 'Buat Pengaduan' ?></h1></header>
    <section class="panel user-form-panel">
        <?php if ($pesan !== null): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
        <?php if ($pelapor === null): ?>
            <p class="notice gagal" role="alert">Akun Tenant harus aktif dan memiliki unit hunian yang valid untuk membuat pengaduan.</p>
            <a class="action" href="<?= e($kembali) ?>">Kembali</a>
        <?php else: ?>
            <dl class="user-detail">
                <div><dt>Nama Tenant</dt><dd><?= e($pelapor['tenant'] ?? $pelapor['nama_lengkap']) ?></dd></div>
                <div><dt>Unit hunian</dt><dd><?= e($pelapor['nomor_unit']) ?></dd></div>
                <div><dt>Tanggal pengaduan (WIB)</dt><dd><?= e($pelapor['tanggal_pengaduan'] ?? waktuPengaduan()->format('Y-m-d')) ?></dd></div>
            </dl>
            <form class="user-form" method="post" action="pengaduan.php?aksi=<?= e($aksi) ?><?= $edit ? '&amp;id=' . (int) $id : '' ?>">
                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                <label>Kategori
                    <select name="id_kategori" required><option value="">Pilih kategori</option>
                        <?php opsiPengaduan($kategori, (string) ($nilai['id_kategori'] ?? '')); ?>
                    </select>
                </label>
                <label>Prioritas
                    <select name="prioritas" required><option value="">Pilih prioritas</option>
                        <?php opsiPengaduan(array_combine(PRIORITAS_PENGADUAN, PRIORITAS_PENGADUAN), $nilai['prioritas'] ?? ''); ?>
                    </select>
                </label>
                <label class="full-field">Judul pengaduan
                    <input name="judul_pengaduan" maxlength="150" value="<?= e($nilai['judul_pengaduan'] ?? '') ?>" required>
                </label>
                <label class="full-field">Deskripsi pengaduan
                    <textarea name="deskripsi_pengaduan" rows="5" maxlength="65535" required><?= e($nilai['deskripsi_pengaduan'] ?? '') ?></textarea>
                </label>
                <div class="row-actions form-actions">
                    <a class="action" href="<?= e($kembali) ?>">Batal</a>
                    <button class="action primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Kirim Pengaduan' ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <?php
}

function tampilDetailPengaduan(array $row, ?array $tanggapan, array $izin, int $aktor, array $petugas): void
{
    $detail = ['Kode pengaduan' => $row['kode_pengaduan'], 'Tenant' => $row['tenant'],
        'Unit hunian' => $row['nomor_unit'], 'Kategori' => $row['nama_kategori'],
        'Tanggal pengaduan (WIB)' => $row['tanggal_pengaduan'], 'Petugas' => $row['petugas'] ?? 'Belum Ditugaskan',
        'Tanggal selesai (WIB)' => $row['tanggal_selesai'] ?? '—', 'Terakhir diperbarui (WIB)' => $row['updated_at']];
    ?>
    <header class="page-heading">
        <h1><?= e($row['judul_pengaduan']) ?></h1>
        <div class="row-actions">
            <a class="action" href="pengaduan.php">Kembali</a>
            <?php aksiPengaduan($row, $izin, $aktor, false); ?>
        </div>
    </header>
    <section class="panel">
        <h2>Detail Pengaduan</h2>
        <dl class="user-detail">
            <?php foreach ($detail as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
            <div><dt>Prioritas</dt><dd><?php badgePengaduan($row['prioritas'], true); ?></dd></div>
            <div><dt>Status</dt><dd><?php badgePengaduan($row['status']); ?></dd></div>
        </dl>
        <h2>Deskripsi</h2>
        <p class="multiline"><?= e($row['deskripsi_pengaduan']) ?></p>
    </section>
    <section class="panel">
        <h2>Alur status</h2>
        <?php if ($row['status'] === 'Ditolak'): ?>
            <?php badgePengaduan('Ditolak'); ?>
        <?php else: ?>
            <ol class="row-actions status-flow" aria-label="Tahapan pengaduan">
                <?php foreach (['Menunggu', 'Diproses', 'Selesai'] as $tahap): ?>
                    <li<?= $row['status'] === $tahap ? ' aria-current="step"' : '' ?>>
                        <?php if ($row['status'] === $tahap) { badgePengaduan($tahap); } else { echo e($tahap); } ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
    <?php tampilFormPenanganan($row, $izin, $aktor, $petugas); ?>
    <?php if ($tanggapan !== null): ?>
        <section class="panel activity">
            <h2>Riwayat Penanganan</h2>
            <?php if ($tanggapan === []): ?>
                <p class="empty">Belum ada tanggapan untuk pengaduan ini.</p>
            <?php else: ?>
                <ul class="timeline">
                    <?php foreach ($tanggapan as $item): ?>
                        <li>
                            <div><strong><?= e($item['nama_lengkap']) ?></strong>
                                <span><?= e($item['nama_role']) ?></span>
                                <p class="multiline"><?= e($item['isi_tanggapan']) ?></p></div>
                            <time><?= e($item['created_at']) ?> WIB</time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif;
}

function tampilFormPenanganan(array $row, array $izin, int $aktor, array $petugas): void
{
    $id = (int) $row['id_pengaduan'];
    $labels = ['assign' => 'Tugaskan Petugas', 'reassign' => 'Ganti Petugas', 'start' => 'Mulai Penanganan',
        'respond' => 'Berikan Tanggapan', 'complete' => 'Selesaikan Pengaduan', 'reject' => 'Tolak Pengaduan'];
    $teks = ['reassign' => 'Alasan penggantian', 'respond' => 'Isi tanggapan',
        'complete' => 'Tanggapan akhir atau hasil penanganan', 'reject' => 'Alasan penolakan'];
    foreach ($labels as $aksi => $judul):
        if (!berwenangMenangani($aksi, $izin, $aktor, $row) || !penangananTersedia($aksi, $row)) {
            continue;
        }
        $penugasan = $aksi === 'assign' || $aksi === 'reassign';
        $pilihan = $penugasan
            ? array_filter($petugas, static fn (array $p): bool => (int) $p['id_user'] !== (int) $row['id_petugas'])
            : [];
        ?>
        <section class="panel" id="<?= e($aksi) ?>">
            <?php if ($aksi === 'reject'): ?>
                <details id="opsi-penolakan">
                    <summary class="action danger"><?= e($judul) ?></summary>
                    <div class="isi-penolakan">
                        <h2 id="judul-penolakan"><?= e($judul) ?></h2>
                        <p>Alasan penolakan akan terlihat oleh Tenant.</p>
            <?php else: ?>
                <h2><?= e($judul) ?></h2>
            <?php endif; ?>
            <?php if ($penugasan && $pilihan === []): ?>
                <p class="empty">Belum ada petugas aktif lain yang dapat dipilih.</p>
            <?php else: ?>
                <form class="user-form" method="post" action="pengaduan.php?aksi=<?= e($aksi) ?>&amp;id=<?= $id ?>">
                    <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                    <input type="hidden" name="permintaan" value="<?= e(tokenPenanganan($aksi, $row)) ?>">
                    <?php if ($penugasan): ?>
                        <label>Petugas aktif
                            <select name="id_petugas" required>
                                <option value="">Pilih petugas</option>
                                <?php foreach ($pilihan as $p): ?>
                                    <option value="<?= (int) $p['id_user'] ?>"><?= e($p['nama_lengkap']) ?> · <?= (int) $p['tugas_aktif'] ?> tugas aktif</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <?php if (isset($teks[$aksi])): ?>
                        <label class="full-field"><?= e($teks[$aksi]) ?>
                            <textarea name="isi" rows="4" maxlength="<?= $aksi === 'reassign' ? 2000 : 65515 ?>" required></textarea>
                        </label>
                    <?php endif; ?>
                    <div class="row-actions form-actions">
                        <button type="submit" class="action <?= $aksi === 'reject' ? 'danger' : 'primary' ?>">
                            <?= e($aksi === 'respond' ? 'Kirim Tanggapan' : $judul) ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
            <?php if ($aksi === 'reject'): ?>
                    </div>
                </details>
            <?php endif; ?>
        </section>
    <?php endforeach;
}

function tampilKonfirmasiPengaduan(array $row): void
{
    ?>
    <header class="page-heading"><h1>Hapus Pengaduan</h1></header>
    <section class="panel">
        <p>Hapus pengaduan <strong><?= e($row['kode_pengaduan']) ?></strong> secara permanen?</p>
        <form class="row-actions form-actions" method="post" action="pengaduan.php?aksi=delete&amp;id=<?= (int) $row['id_pengaduan'] ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <a class="action" href="pengaduan.php">Batal</a>
            <button class="action danger" type="submit">Hapus Permanen</button>
        </form>
    </section>
    <?php
}

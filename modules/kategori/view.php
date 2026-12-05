<?php
declare(strict_types=1);

if (!defined('TENANTCARE_KATEGORI')) {
    http_response_code(403);
    exit;
}

function tampilDaftarKategori(array $daftar, string $q, array $permissions): void
{
    $labels = ['total' => 'Total kategori', 'digunakan' => 'Kategori yang sudah digunakan',
        'belum' => 'Kategori yang belum digunakan'];
    $urlHalaman = static fn (int $page): string => 'kategori.php?' . http_build_query(['q' => $q, 'page' => $page]);
    ?>
    <header class="page-heading">
        <h1>Kategori Pengaduan</h1>
        <?php if (hasPermission($permissions, 'kategori.create')): ?>
            <a class="action primary" href="kategori.php?aksi=create">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                    <path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                Tambah Kategori
            </a>
        <?php endif; ?>
    </header>
    <dl class="stats" aria-label="Statistik kategori">
        <?php foreach ($daftar['stats'] as $key => $jumlah): ?>
            <div class="stat"><dt><?= e($labels[$key]) ?></dt><dd><?= $jumlah ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <?php if ($daftar['lihat_jumlah'] && cakupanPengaduan($permissions) !== 'semua'): ?>
        <p class="empty">Statistik penggunaan mengikuti cakupan akses pengaduan Anda.</p>
    <?php endif; ?>
    <section class="panel">
        <h2 id="judul-kategori">Daftar kategori</h2>
        <form class="filters" method="get" action="kategori.php">
            <label>Cari nama kategori
                <input type="search" name="q" maxlength="80" value="<?= e($q) ?>">
            </label>
            <button class="action primary" type="submit">Cari</button>
            <?php if ($q !== ''): ?>
                <a class="action" href="kategori.php">Atur ulang</a>
            <?php endif; ?>
        </form>

        <?php if ($daftar['rows'] === []): ?>
            <p class="empty" role="status">Tidak ada kategori yang sesuai dengan pencarian.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="judul-kategori">
                <table>
                    <thead><tr>
                        <th scope="col">No.</th>
                        <th scope="col">Nama kategori</th>
                        <th scope="col">Deskripsi</th>
                        <?php if ($daftar['lihat_jumlah']): ?><th scope="col">Jumlah pengaduan</th><?php endif; ?>
                        <th scope="col">Tanggal dibuat</th>
                        <th scope="col">Aksi</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($daftar['rows'] as $index => $kategori): ?>
                        <?php $id = (int) $kategori['id_kategori']; ?>
                        <tr>
                            <td><?= ($daftar['page'] - 1) * 10 + $index + 1 ?></td>
                            <td><strong><?= e($kategori['nama_kategori']) ?></strong></td>
                            <td><?= e($kategori['deskripsi'] ?? '—') ?></td>
                            <?php if ($daftar['lihat_jumlah']): ?><td><?= (int) $kategori['jumlah'] ?></td><?php endif; ?>
                            <td><?= e($kategori['created_at']) ?></td>
                            <td><div class="row-actions">
                                <a class="action" href="kategori.php?aksi=detail&amp;id=<?= $id ?>">Detail</a>
                                <?php if (hasPermission($permissions, 'kategori.update')): ?>
                                    <a class="action edit" href="kategori.php?aksi=edit&amp;id=<?= $id ?>">Edit</a>
                                <?php endif; ?>
                                <?php if (hasPermission($permissions, 'kategori.delete')): ?>
                                    <a class="action danger" href="kategori.php?aksi=confirm&amp;id=<?= $id ?>"
                                        data-aksi-hapus="kategori.php?aksi=delete&amp;id=<?= $id ?>"
                                        data-pesan-hapus="<?= e('Hapus kategori ' . $kategori['nama_kategori'] . ' secara permanen?') ?>">Hapus</a>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <nav class="pagination" aria-label="Halaman daftar kategori">
                <span><?= (int) $daftar['total'] ?> kategori · Halaman <?= (int) $daftar['page'] ?> dari <?= (int) $daftar['halaman'] ?></span>
                <div class="row-actions">
                    <?php if ($daftar['page'] > 1): ?>
                        <a class="action" href="<?= e($urlHalaman($daftar['page'] - 1)) ?>">Sebelumnya</a>
                    <?php endif; ?>
                    <?php if ($daftar['page'] < $daftar['halaman']): ?>
                        <a class="action" href="<?= e($urlHalaman($daftar['page'] + 1)) ?>">Berikutnya</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    </section>
    <?php if (hasPermission($permissions, 'kategori.delete')) {
        renderDialogHapus('Hapus kategori pengaduan?', 'kategori.php?aksi=delete');
    }
}

function tampilFormKategori(array $nilai, ?int $id, string $aksi, ?string $pesan, string $kembali): void
{
    $edit = $aksi === 'edit';
    ?>
    <header class="page-heading"><h1><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h1></header>
    <section class="panel user-form-panel">
        <?php if ($pesan !== null): ?>
            <p class="notice gagal" role="alert"><?= e($pesan) ?></p>
        <?php endif; ?>
        <form class="user-form" method="post" action="kategori.php?aksi=<?= e($aksi) ?><?= $edit ? '&amp;id=' . (int) $id : '' ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <label>Nama kategori
                <input name="nama_kategori" maxlength="80" value="<?= e($nilai['nama_kategori'] ?? '') ?>" required>
            </label>
            <label>Deskripsi <small>(opsional)</small>
                <input name="deskripsi" maxlength="255" value="<?= e($nilai['deskripsi'] ?? '') ?>">
            </label>
            <div class="row-actions form-actions">
                <a class="action" href="<?= e($kembali) ?>">Batal</a>
                <button class="action primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
            </div>
        </form>
    </section>
    <?php
}

function tampilDetailKategori(array $kategori, array $permissions): void
{
    $detail = ['Deskripsi' => $kategori['deskripsi'] ?? '—',
        'Tanggal dibuat' => $kategori['created_at'], 'Terakhir diperbarui' => $kategori['updated_at']];
    ?>
    <header class="page-heading">
        <h1><?= e($kategori['nama_kategori']) ?></h1>
        <div class="row-actions">
            <a class="action" href="kategori.php">Kembali</a>
            <?php if (hasPermission($permissions, 'kategori.update')): ?>
                <a class="action edit" href="kategori.php?aksi=edit&amp;id=<?= (int) $kategori['id_kategori'] ?>">Edit</a>
            <?php endif; ?>
        </div>
    </header>
    <section class="panel">
        <h2>Detail Kategori</h2>
        <dl class="user-detail">
            <?php foreach ($detail as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
    <?php if ($kategori['jumlah'] !== null): ?>
        <section class="panel">
            <h2>Pengaduan terkait</h2>
            <?php if ($kategori['jumlah'] === 0): ?>
                <p class="empty">
                    <?= cakupanPengaduan($permissions) === 'semua'
                        ? 'Belum ada pengaduan pada kategori ini.'
                        : 'Belum ada pengaduan dalam cakupan akses Anda.' ?>
                </p>
            <?php else: ?>
                <p><?= $kategori['jumlah'] ?> pengaduan dalam cakupan akses Anda.</p>
            <?php endif; ?>
        </section>
    <?php endif;
}

function tampilKonfirmasiKategori(array $kategori, string $kembali): void
{
    ?>
    <header class="page-heading"><h1>Hapus Kategori</h1></header>
    <section class="panel">
        <p>Hapus kategori <strong><?= e($kategori['nama_kategori']) ?></strong> secara permanen?</p>
        <form class="row-actions form-actions" method="post" action="kategori.php?aksi=delete&amp;id=<?= (int) $kategori['id_kategori'] ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <a class="action" href="<?= e($kembali) ?>">Batal</a>
            <button class="action danger" type="submit">Hapus Permanen</button>
        </form>
    </section>
    <?php
}

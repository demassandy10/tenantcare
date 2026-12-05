<?php
declare(strict_types=1);

if (!defined('TENANTCARE_UNIT')) {
    http_response_code(403);
    exit;
}

function badgeHunian(int $penghuni): void
{
    ?>
    <span class="status <?= $penghuni > 0 ? 'selesai' : 'menunggu' ?>"><?= $penghuni > 0 ? 'Berpenghuni' : 'Kosong' ?></span>
    <?php
}

function tampilDaftarUnit(array $daftar, array $filter, array $blok, array $lantai, array $permissions): void
{
    $label = ['total' => 'Total unit hunian', 'berpenghuni' => 'Unit berpenghuni',
        'kosong' => 'Unit kosong', 'penghuni' => 'Total penghuni'];
    $urlHalaman = static fn (int $page): string => 'unit.php?' . http_build_query(array_replace($filter, ['page' => $page]));
    ?>
    <header class="page-heading">
        <h1>Data Unit Hunian</h1>
        <?php if (hasPermission($permissions, 'unit.create')): ?>
            <a class="action primary" href="unit.php?aksi=create">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                    <path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                Tambah Unit
            </a>
        <?php endif; ?>
    </header>
    <dl class="stats" aria-label="Statistik unit hunian">
        <?php foreach ($label as $key => $name): ?>
            <div class="stat"><dt><?= e($name) ?></dt><dd><?= (int) $daftar['statistik'][$key] ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <section class="panel">
        <h2 id="judul-unit">Daftar unit hunian</h2>
        <form class="filters" method="get" action="unit.php">
            <label>Cari nomor unit
                <input type="search" name="q" maxlength="20" value="<?= e($filter['q']) ?>">
            </label>
            <label>Blok
                <select name="blok">
                    <option value="">Semua blok</option>
                    <?php foreach ($blok as $nama): ?>
                        <option value="<?= e($nama) ?>"<?= $filter['blok'] === $nama ? ' selected' : '' ?>><?= e($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Lantai
                <select name="lantai">
                    <option value="">Semua lantai</option>
                    <?php foreach ($lantai as $nomor): ?>
                        <option value="<?= (int) $nomor ?>"<?= $filter['lantai'] === (int) $nomor ? ' selected' : '' ?>><?= (int) $nomor ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Status hunian
                <select name="hunian">
                    <option value="">Semua status</option>
                    <option value="berpenghuni"<?= $filter['hunian'] === 'berpenghuni' ? ' selected' : '' ?>>Berpenghuni</option>
                    <option value="kosong"<?= $filter['hunian'] === 'kosong' ? ' selected' : '' ?>>Kosong</option>
                </select>
            </label>
            <button class="action primary" type="submit">Cari</button>
            <?php if ($filter['q'] !== '' || $filter['blok'] !== '' || $filter['lantai'] !== null || $filter['hunian'] !== ''): ?>
                <a class="action" href="unit.php">Atur ulang</a>
            <?php endif; ?>
        </form>

        <?php if ($daftar['rows'] === []): ?>
            <p class="empty" role="status">Tidak ada unit yang sesuai dengan pencarian.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="judul-unit">
                <table>
                    <thead><tr>
                        <?php foreach (['No.', 'Nomor unit', 'Blok', 'Lantai', 'Penghuni aktif', 'Status hunian', 'Keterangan', 'Aksi'] as $kolom): ?>
                            <th scope="col"><?= e($kolom) ?></th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($daftar['rows'] as $index => $unit): ?>
                        <?php $id = (int) $unit['id_unit']; ?>
                        <tr>
                            <td><?= ($daftar['page'] - 1) * 10 + $index + 1 ?></td>
                            <td><strong><?= e($unit['nomor_unit']) ?></strong></td>
                            <td><?= e($unit['blok']) ?></td>
                            <td><?= (int) $unit['lantai'] ?></td>
                            <td><?= (int) $unit['penghuni_aktif'] ?></td>
                            <td><?php badgeHunian((int) $unit['penghuni_aktif']); ?></td>
                            <td><?= e($unit['keterangan'] ?? '—') ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="action" href="unit.php?aksi=detail&amp;id=<?= $id ?>">Detail</a>
                                    <?php if (hasPermission($permissions, 'unit.update')): ?>
                                        <a class="action edit" href="unit.php?aksi=edit&amp;id=<?= $id ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if (hasPermission($permissions, 'unit.delete')): ?>
                                        <a class="action danger" href="unit.php?aksi=confirm&amp;id=<?= $id ?>"
                                            data-aksi-hapus="unit.php?aksi=delete&amp;id=<?= $id ?>"
                                            data-pesan-hapus="<?= e('Hapus unit ' . $unit['nomor_unit'] . ' secara permanen?') ?>">Hapus</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <nav class="pagination" aria-label="Halaman daftar unit">
                <span><?= (int) $daftar['total'] ?> unit · Halaman <?= (int) $daftar['page'] ?> dari <?= (int) $daftar['halaman'] ?></span>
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
    <?php if (hasPermission($permissions, 'unit.delete')) {
        renderDialogHapus('Hapus unit hunian?', 'unit.php?aksi=delete');
    }
}

function tampilFormUnit(array $nilai, ?int $id, string $aksi, ?string $pesan, string $kembali): void
{
    $edit = $aksi === 'edit';
    $value = static fn (string $key): string => e((string) ($nilai[$key] ?? ''));
    ?>
    <header class="page-heading"><h1><?= $edit ? 'Edit Unit Hunian' : 'Tambah Unit Hunian' ?></h1></header>
    <section class="panel user-form-panel">
        <?php if ($pesan !== null): ?>
            <p class="notice gagal" role="alert"><?= e($pesan) ?></p>
        <?php endif; ?>
        <form class="user-form" method="post" action="unit.php?aksi=<?= e($aksi) ?><?= $edit ? '&amp;id=' . (int) $id : '' ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <label>Nomor unit<input name="nomor_unit" maxlength="20" value="<?= $value('nomor_unit') ?>" required></label>
            <label>Blok<input name="blok" maxlength="30" value="<?= $value('blok') ?>" required></label>
            <label>Lantai
                <input name="lantai" type="number" min="-32768" max="32767" step="1" value="<?= $value('lantai') ?>" required>
            </label>
            <label>Keterangan <small>(opsional)</small><input name="keterangan" maxlength="255" value="<?= $value('keterangan') ?>"></label>
            <div class="row-actions form-actions">
                <a class="action" href="<?= e($kembali) ?>">Batal</a>
                <button class="action primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Unit' ?></button>
            </div>
        </form>
    </section>
    <?php
}

function tampilDetailUnit(array $unit, array $permissions): void
{
    $detail = [
        'Blok' => $unit['blok'], 'Lantai' => (string) $unit['lantai'],
        'Keterangan' => $unit['keterangan'] ?? '—', 'Penghuni aktif' => (string) $unit['penghuni_aktif'],
        'Tanggal dibuat' => $unit['created_at'], 'Terakhir diperbarui' => $unit['updated_at'],
    ];
    ?>
    <header class="page-heading">
        <h1>Unit <?= e($unit['nomor_unit']) ?></h1>
        <div class="row-actions">
            <a class="action" href="unit.php">Kembali</a>
            <?php if (hasPermission($permissions, 'unit.update')): ?>
                <a class="action edit" href="unit.php?aksi=edit&amp;id=<?= (int) $unit['id_unit'] ?>">Edit</a>
            <?php endif; ?>
        </div>
    </header>
    <section class="panel">
        <h2>Detail Unit Hunian</h2>
        <dl class="user-detail">
            <div><dt>Status hunian</dt><dd><?php badgeHunian((int) $unit['penghuni_aktif']); ?></dd></div>
            <?php foreach ($detail as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
    <?php if ($unit['penghuni'] !== null): ?>
        <section class="panel activity">
            <h2>Daftar penghuni</h2>
            <?php if ($unit['penghuni'] === []): ?>
                <p class="empty">Belum ada penghuni yang terhubung.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($unit['penghuni'] as $penghuni): ?>
                        <li>
                            <a href="users.php?aksi=detail&amp;id=<?= (int) $penghuni['id_user'] ?>"><?= e($penghuni['nama_lengkap']) ?></a>
                            <span><?= e($penghuni['status_akun']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($unit['pengaduan'] !== null): ?>
        <section class="panel">
            <h2>Pengaduan terkait</h2>
            <p><?= (int) $unit['pengaduan'] ?> pengaduan dalam cakupan akses Anda.</p>
        </section>
    <?php endif;
}

function tampilKonfirmasiUnit(array $unit, string $kembali): void
{
    ?>
    <header class="page-heading"><h1>Hapus Unit Hunian</h1></header>
    <section class="panel">
        <p>Hapus unit <strong><?= e($unit['nomor_unit']) ?></strong> secara permanen?</p>
        <form class="row-actions form-actions" method="post" action="unit.php?aksi=delete&amp;id=<?= (int) $unit['id_unit'] ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <a class="action" href="<?= e($kembali) ?>">Batal</a>
            <button class="action danger" type="submit">Hapus Permanen</button>
        </form>
    </section>
    <?php
}

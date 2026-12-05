<?php
declare(strict_types=1);

if (!defined('TENANTCARE_RBAC_MANAGE')) {
    http_response_code(403);
    exit;
}

function tampilDaftarRole(array $baris, array $stats, string $q, array $permissions): void
{
    ?>
    <header class="page-heading">
        <h1>Manajemen Role</h1>
        <a class="action primary" href="roles.php?aksi=create">
            <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                <path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            Tambah Role
        </a>
    </header>
    <dl class="stats" aria-label="Statistik role">
        <?php foreach ($stats as $label => $jumlah): ?>
            <div class="stat"><dt><?= e($label) ?></dt><dd><?= $jumlah ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <section class="panel">
        <h2 id="daftar-role">Daftar role</h2>
        <form class="filters" action="roles.php" method="get">
            <label>Cari nama role<input name="q" type="search" maxlength="50" value="<?= e($q) ?>"></label>
            <button class="action primary" type="submit">Cari</button>
        </form>
        <?php if ($baris === []): ?>
            <p class="empty">Tidak ada role yang sesuai.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="daftar-role">
                <table><thead><tr>
                    <?php foreach (['No.', 'Nama role', 'Deskripsi', 'Pengguna', 'Permission', 'Jenis', 'Aksi'] as $label): ?>
                        <th scope="col"><?= e($label) ?></th>
                    <?php endforeach; ?>
                </tr></thead><tbody>
                <?php foreach ($baris as $index => $role): ?>
                    <?php $id = (int) $role['id_role']; $bawaan = in_array($role['nama_role'], ROLE_BAWAAN, true); ?>
                    <tr>
                        <td><?= $index + 1 ?></td><td><strong><?= e($role['nama_role']) ?></strong></td>
                        <td><?= e($role['deskripsi'] ?? '—') ?></td><td><?= (int) $role['pengguna'] ?></td>
                        <td><?= (int) $role['izin'] ?></td>
                        <td><span class="status <?= $bawaan ? 'menunggu' : 'role-badge' ?>"><?= $bawaan ? 'Bawaan' : 'Tambahan' ?></span></td>
                        <td><div class="row-actions">
                            <a class="action" href="roles.php?aksi=detail&amp;id=<?= $id ?>">Detail</a>
                            <a class="action edit" href="roles.php?aksi=edit&amp;id=<?= $id ?>">Edit</a>
                            <?php if (hasPermission($permissions, 'permissions.manage')): ?>
                                <a class="action" href="roles.php?aksi=matrix&amp;id=<?= $id ?>">Atur Hak Akses</a>
                            <?php endif; ?>
                            <?php if (!$bawaan && (int) $role['pengguna'] === 0): ?>
                                <a class="action danger" href="roles.php?aksi=confirm&amp;id=<?= $id ?>"
                                    data-aksi-hapus="roles.php?aksi=delete&amp;id=<?= $id ?>"
                                    data-pesan-hapus="<?= e('Hapus role ' . $role['nama_role'] . ' secara permanen?') ?>">Hapus</a>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>
    </section>
    <?php renderDialogHapus('Hapus role?', 'roles.php?aksi=delete'); ?>
    <?php
}

function tampilFormRole(array $nilai, ?array $role, string $aksi, ?string $pesan): void
{
    $bawaan = $role !== null && in_array($role['nama_role'], ROLE_BAWAAN, true);
    $judul = $aksi === 'edit' ? 'Edit Role' : 'Tambah Role';
    ?>
    <header class="page-heading"><h1><?= e($judul) ?></h1></header>
    <section class="panel user-form-panel">
        <?php if ($pesan !== null): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
        <form class="user-form" method="post" action="roles.php?aksi=<?= e($aksi) ?><?= $role ? '&amp;id=' . (int) $role['id_role'] : '' ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <label>Nama role
                <input name="nama_role" maxlength="50" value="<?= e($bawaan ? $role['nama_role'] : nilaiForm($nilai, 'nama_role')) ?>"
                    required<?= $bawaan ? ' readonly' : '' ?>>
                <?php if ($bawaan): ?><small>Nama role bawaan dilindungi.</small><?php endif; ?>
            </label>
            <label>Deskripsi <small>(opsional)</small><textarea name="deskripsi" rows="3" maxlength="255"><?= e(nilaiForm($nilai, 'deskripsi')) ?></textarea></label>
            <div class="row-actions form-actions">
                <a class="action" href="roles.php">Batal</a>
                <button class="action primary" type="submit">Simpan Role</button>
            </div>
        </form>
    </section>
    <?php
}

function tampilDetailRole(array $role, int $jumlah, array $punya, ?array $akun, array $permissions): void
{
    $id = (int) $role['id_role'];
    $detail = ['Deskripsi' => $role['deskripsi'] ?? '—', 'Jumlah pengguna' => (string) $jumlah,
        'Jumlah permission' => (string) count($punya), 'Tanggal dibuat' => $role['created_at'],
        'Terakhir diperbarui' => $role['updated_at']];
    ?>
    <header class="page-heading">
        <h1><?= e($role['nama_role']) ?></h1>
        <div class="row-actions">
            <a class="action" href="roles.php">Kembali</a>
            <a class="action edit" href="roles.php?aksi=edit&amp;id=<?= $id ?>">Edit</a>
            <?php if (hasPermission($permissions, 'permissions.manage')): ?>
                <a class="action primary" href="roles.php?aksi=matrix&amp;id=<?= $id ?>">Atur Hak Akses</a>
            <?php endif; ?>
        </div>
    </header>
    <section class="panel">
        <dl class="user-detail">
            <?php foreach ($detail as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
    <section class="panel">
        <h2>Permission role</h2>
        <?php if ($punya === []): ?><p class="empty">Role ini belum memiliki permission.</p><?php endif; ?>
        <?php foreach (grupIzin($punya) as $label => $grup): ?>
            <h3><?= e($label) ?></h3>
            <ul><?php foreach ($grup as $item): ?><li><?= e($item['nama_permission']) ?> <small><?= e($item['kode_permission']) ?></small></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
    </section>
    <?php if ($akun !== null): ?>
        <section class="panel">
            <h2>Pengguna pada role ini</h2>
            <?php if ($akun === []): ?><p class="empty">Belum ada pengguna.</p><?php endif; ?>
            <ul><?php foreach ($akun as $item): ?><li><a href="users.php?aksi=detail&amp;id=<?= (int) $item['id_user'] ?>"><?= e($item['nama_lengkap']) ?></a></li><?php endforeach; ?></ul>
        </section>
    <?php endif; ?>
    <?php
}

function tampilKonfirmasiRole(array $role): void
{
    ?>
    <header class="page-heading"><h1>Hapus Role</h1></header>
    <section class="panel">
        <p>Hapus role <strong><?= e($role['nama_role']) ?></strong> secara permanen?</p>
        <form class="row-actions form-actions" method="post" action="roles.php?aksi=delete&amp;id=<?= (int) $role['id_role'] ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <a class="action" href="roles.php">Batal</a>
            <button class="action danger" type="submit">Hapus Permanen</button>
        </form>
    </section>
    <?php
}

function tampilMatriksRole(array $roles, ?array $role, array $grup, array $terpilih,
    array $permissions, int $roleAktor, ?string $pesan): void
{
    $id = (int) ($role['id_role'] ?? 0);
    ?>
    <header class="page-heading"><h1>Hak Akses</h1></header>
    <section class="panel">
        <form class="filters" method="get" action="roles.php">
            <input type="hidden" name="aksi" value="matrix">
            <label>Pilih role
                <select name="id" required><option value="">Pilih role</option>
                    <?php foreach ($roles as $roleId => $nama): ?>
                        <option value="<?= (int) $roleId ?>"<?= $id === (int) $roleId ? ' selected' : '' ?>><?= e($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="action primary" type="submit">Lihat Hak Akses</button>
        </form>
        <?php if ($pesan !== null): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
        <?php if ($role === null): ?>
            <p class="empty">Pilih role untuk melihat dan mengatur izin.</p>
        <?php else: ?>
            <form method="post" id="matriks-izin" action="roles.php?aksi=matrix&amp;id=<?= $id ?>">
                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                <input type="hidden" name="versi" value="<?= e(versiIzin($terpilih)) ?>">
                <div class="filters">
                    <label>Cari permission<input id="cari-izin" type="search" hidden></label>
                    <?php if ($roleAktor !== $id): ?>
                        <button class="action" type="button" data-pilih="semua" hidden>Pilih Semua yang Diizinkan</button>
                        <button class="action" type="button" data-pilih="kosong" hidden>Hapus Semua Pilihan yang Diizinkan</button>
                    <?php endif; ?>
                    <output id="jumlah-izin" aria-live="polite"><?= count($terpilih) ?> permission dipilih</output>
                </div>
                <div class="matriks-izin">
                    <?php foreach ($grup as $label => $items): ?>
                        <fieldset data-grup-izin>
                            <legend><?= e($label) ?></legend>
                            <?php if ($roleAktor !== $id): ?>
                                <button class="action" type="button" data-pilih="modul" hidden>Pilih Seluruh Modul</button>
                            <?php endif; ?>
                            <?php foreach ($items as $key => $item): ?>
                                <?php $kode = $item['kode_permission']; $alasan = alasanIzinTerkunci($role, $roleAktor, $permissions, $kode); ?>
                                <label class="pilihan-izin" data-izin>
                                    <input type="checkbox" name="izin[]" value="<?= (int) $key ?>"
                                        <?= in_array((int) $key, $terpilih, true) ? ' checked' : '' ?><?= $alasan !== null ? ' disabled' : '' ?>>
                                    <span><?= e($item['nama_permission']) ?><small><?= e($kode) ?></small>
                                        <?php if ($alasan !== null): ?><small><?= e($alasan) ?></small><?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
                <div class="row-actions form-actions">
                    <a class="action" href="roles.php?aksi=matrix">Batalkan</a>
                    <?php if ($roleAktor !== $id): ?><button class="action primary" type="submit">Simpan Perubahan</button><?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <?php
}

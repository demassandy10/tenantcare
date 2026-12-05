<?php
declare(strict_types=1);

if (!defined('TENANTCARE_USERS')) {
    http_response_code(403);
    exit;
}

function opsiStatusPengguna(string $selected): void
{
    foreach (['Aktif', 'Nonaktif'] as $status) {
        ?>
        <option value="<?= e($status) ?>"<?= $selected === $status ? ' selected' : '' ?>><?= e($status) ?></option>
        <?php
    }
}

function tampilDaftarPengguna(array $daftar, array $filter, array $roles, array $permissions, int $aktor): void
{
    $label = ['total' => 'Total pengguna', 'admin' => 'Total administrator',
        'petugas' => 'Total petugas', 'tenant' => 'Total tenant'];
    $urlHalaman = static fn (int $page): string => 'users.php?' . http_build_query([
        'q' => $filter['q'], 'role' => $filter['role'], 'status' => $filter['status'], 'page' => $page,
    ]);
    ?>
    <header class="page-heading">
        <h1>Data Pengguna</h1>
        <?php if (hasPermission($permissions, 'users.create')): ?>
            <a class="action primary" href="users.php?aksi=create">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                    <path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                Tambah Pengguna
            </a>
        <?php endif; ?>
    </header>
    <dl class="stats" aria-label="Statistik pengguna">
        <?php foreach ($label as $key => $name): ?>
            <div class="stat"><dt><?= e($name) ?></dt><dd><?= (int) $daftar['statistik'][$key] ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <section class="panel">
        <h2 id="judul-daftar">Daftar pengguna</h2>
        <form class="filters" method="get" action="users.php">
            <label>Cari pengguna
                <input type="search" name="q" maxlength="100" placeholder="Nama, username, atau email" value="<?= e($filter['q']) ?>">
            </label>
            <label>Role
                <select name="role">
                    <option value="">Semua role</option>
                    <?php foreach ($roles as $id => $name): ?>
                        <option value="<?= (int) $id ?>"<?= $filter['role'] === (int) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Status akun
                <select name="status">
                    <option value="">Semua status</option>
                    <?php opsiStatusPengguna($filter['status']); ?>
                </select>
            </label>
            <button class="action primary" type="submit">Cari</button>
            <?php if ($filter['q'] !== '' || $filter['role'] !== null || $filter['status'] !== ''): ?>
                <a class="action" href="users.php">Atur ulang</a>
            <?php endif; ?>
        </form>

        <?php if ($daftar['rows'] === []): ?>
            <p class="empty" role="status">Tidak ada pengguna yang sesuai dengan pencarian.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="judul-daftar">
                <table class="users-table">
                    <thead><tr>
                        <?php foreach (['No.', 'Nama lengkap', 'Username', 'Email', 'Nomor HP', 'Role', 'Unit hunian', 'Status akun', 'Aksi'] as $kolom): ?>
                            <th scope="col"><?= e($kolom) ?></th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($daftar['rows'] as $index => $row): ?>
                        <tr>
                            <td><?= ($daftar['page'] - 1) * 10 + $index + 1 ?></td>
                            <td><strong><?= e($row['nama_lengkap']) ?></strong></td>
                            <td><?= e($row['username']) ?></td>
                            <td><?= e($row['email']) ?></td>
                            <td><?= e($row['no_hp'] ?? '—') ?></td>
                            <td><span class="status role-badge"><?= e($row['nama_role']) ?></span></td>
                            <td><?= e($row['nomor_unit'] ?? '—') ?></td>
                            <td><span class="status <?= $row['status_akun'] === 'Aktif' ? 'selesai' : 'menunggu' ?>"><?= e($row['status_akun']) ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="action" href="users.php?aksi=detail&amp;id=<?= (int) $row['id_user'] ?>">Detail</a>
                                    <?php if (hasPermission($permissions, 'users.update')): ?>
                                        <a class="action edit" href="users.php?aksi=edit&amp;id=<?= (int) $row['id_user'] ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if (hasPermission($permissions, 'users.delete') && (int) $row['id_user'] !== $aktor): ?>
                                        <a class="action danger" href="users.php?aksi=confirm&amp;id=<?= (int) $row['id_user'] ?>"
                                            data-aksi-hapus="users.php?aksi=delete&amp;id=<?= (int) $row['id_user'] ?>"
                                            data-pesan-hapus="<?= e('Hapus akun ' . $row['nama_lengkap'] . ' secara permanen?') ?>">Hapus</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <nav class="pagination" aria-label="Halaman daftar pengguna">
                <span><?= (int) $daftar['total'] ?> pengguna · Halaman <?= (int) $daftar['page'] ?> dari <?= (int) $daftar['halaman'] ?></span>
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
    <?php if (hasPermission($permissions, 'users.delete')): ?>
        <?php renderDialogHapus('Hapus pengguna?', 'users.php?aksi=delete'); ?>
    <?php endif; ?>
    <?php
}

function tampilFormPengguna(array $nilai, array $roles, array $unit, ?int $id, string $aksi, ?string $pesan, string $kembali): void
{
    $edit = $aksi === 'edit';
    $value = static fn (string $key): string => e((string) ($nilai[$key] ?? ''));
    ?>
    <header class="page-heading"><h1><?= $edit ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h1></header>
    <section class="panel user-form-panel">
        <?php if ($pesan !== null): ?>
            <p class="notice gagal" role="alert"><?= e($pesan) ?></p>
        <?php endif; ?>
        <form class="user-form" method="post" action="users.php?aksi=<?= e($aksi) ?><?= $edit ? '&amp;id=' . (int) $id : '' ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <label>Nama lengkap<input name="nama_lengkap" maxlength="100" value="<?= $value('nama_lengkap') ?>" required></label>
            <label>Username<input name="username" maxlength="50" value="<?= $value('username') ?>" required></label>
            <label>Email<input name="email" type="email" maxlength="254" value="<?= $value('email') ?>" required></label>
            <label>Nomor HP <small>(opsional)</small>
                <input name="no_hp" type="tel" maxlength="16" value="<?= $value('no_hp') ?>">
            </label>
            <label>Role
                <select id="role-pengguna" name="id_role" required>
                    <option value="">Pilih role</option>
                    <?php foreach ($roles as $idRole => $role): ?>
                        <option value="<?= (int) $idRole ?>" data-unit="<?= $role === 'Tenant' ? 'wajib' : 'opsional' ?>"
                            <?= (string) ($nilai['id_role'] ?? '') === (string) $idRole ? ' selected' : '' ?>><?= e($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label id="bidang-unit">Unit hunian <small>(wajib untuk Tenant)</small>
                <select name="id_unit" id="unit-pengguna">
                    <option value="">Pilih unit</option>
                    <?php foreach ($unit as $idUnit => $nomor): ?>
                        <option value="<?= (int) $idUnit ?>"<?= (string) ($nilai['id_unit'] ?? '') === (string) $idUnit ? ' selected' : '' ?>><?= e($nomor) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Password <?= $edit ? '<small>(opsional)</small>' : '' ?>
                <input name="password" type="password" minlength="8" autocomplete="new-password" <?= $edit ? '' : 'required' ?>>
                <small><?= $edit ? 'Kosongkan untuk mempertahankan password lama.' : 'Minimal 8 karakter.' ?></small>
            </label>
            <label>Konfirmasi password
                <input name="konfirmasi_password" type="password" autocomplete="new-password" <?= $edit ? '' : 'required' ?>>
            </label>
            <label>Status akun
                <select name="status_akun" required><?php opsiStatusPengguna((string) ($nilai['status_akun'] ?? '')); ?></select>
            </label>
            <div class="row-actions form-actions">
                <a class="action" href="<?= e($kembali) ?>">Batal</a>
                <button class="action primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Pengguna' ?></button>
            </div>
        </form>
    </section>
    <?php
}

function tampilDetailPengguna(array $target, array $permissions): void
{
    $kata = preg_split('/\s+/u', trim($target['nama_lengkap']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $inisial = implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), array_slice($kata, 0, 2)));
    $detail = ['Username' => $target['username'], 'Email' => $target['email'], 'Nomor HP' => $target['no_hp'],
        'Role' => $target['nama_role'], 'Unit hunian' => $target['nomor_unit'], 'Status akun' => $target['status_akun'],
        'Tanggal dibuat' => $target['created_at'], 'Terakhir diperbarui' => $target['updated_at']];
    ?>
    <header class="page-heading">
        <h1>Detail Pengguna</h1>
        <div class="row-actions">
            <a class="action" href="users.php">Kembali</a>
            <?php if (hasPermission($permissions, 'users.update')): ?>
                <a class="action edit" href="users.php?aksi=edit&amp;id=<?= (int) $target['id_user'] ?>">Edit</a>
            <?php endif; ?>
        </div>
    </header>
    <section class="panel">
        <div class="profile"><span class="avatar" aria-hidden="true"><?= e(mb_strtoupper($inisial)) ?></span>
            <h2><?= e($target['nama_lengkap']) ?></h2>
        </div>
        <dl class="user-detail">
            <?php foreach ($detail as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value ?? '—') ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
    <?php
}

function tampilKonfirmasiPengguna(array $target, string $kembali): void
{
    ?>
    <header class="page-heading"><h1>Hapus Pengguna</h1></header>
    <section class="panel">
        <p>Hapus akun <strong><?= e($target['nama_lengkap']) ?></strong> secara permanen?</p>
        <form class="row-actions form-actions" method="post" action="users.php?aksi=delete&amp;id=<?= (int) $target['id_user'] ?>">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <a class="action" href="<?= e($kembali) ?>">Batal</a>
            <button class="action danger" type="submit">Hapus Permanen</button>
        </form>
    </section>
    <?php
}

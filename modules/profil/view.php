<?php
declare(strict_types=1);

if (!defined('TENANTCARE_PROFIL')) {
    http_response_code(403);
    exit;
}

function tampilProfil(array $profil, array $namaIzin, bool $bisaUbah, ?string $pesan, string $aksi, array $nilai): void
{
    $detail = ['Username'=>$profil['username'], 'Email'=>$profil['email'], 'Nomor telepon'=>$profil['no_hp'] ?? '—',
        'Role'=>$profil['nama_role'], 'Deskripsi role'=>$profil['deskripsi_role'] ?? '—', 'Status akun'=>$profil['status_akun'],
        'Tanggal dibuat'=>$profil['created_at'], 'Terakhir diperbarui'=>$profil['updated_at']];
    ?>
    <header class="page-heading"><h1>Profil Saya</h1></header>
    <section class="panel" id="informasi-akun">
        <h2>Informasi akun</h2>
        <div class="profile"><span class="avatar" aria-hidden="true"><?= e(inisialNama($profil['nama_lengkap'])) ?></span>
            <h3><?= e($profil['nama_lengkap']) ?></h3></div>
        <dl class="user-detail">
            <?php foreach ($detail as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <?php if ($profil['nomor_unit'] !== null): ?>
            <h3>Unit hunian</h3>
            <dl class="user-detail">
                <div><dt>Nomor unit</dt><dd><?= e($profil['nomor_unit']) ?></dd></div>
                <div><dt>Blok</dt><dd><?= e($profil['blok']) ?></dd></div>
                <div><dt>Lantai</dt><dd><?= (int) $profil['lantai'] ?></dd></div>
            </dl>
        <?php endif; ?>
        <h3>Ringkasan hak akses</h3>
        <?php if ($namaIzin === []): ?><p class="empty">Akun ini belum memiliki permission tambahan.</p>
        <?php else: ?>
            <ul class="izin-profil"><?php foreach ($namaIzin as $kode => $nama): ?>
                <li><span class="status role-badge" title="<?= e($kode) ?>"><?= e($nama) ?></span></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </section>
    <?php if ($bisaUbah): ?>
        <section class="panel" id="edit-profil">
            <h2>Edit profil</h2>
            <?php if ($pesan !== null && $aksi === 'edit'): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
            <form class="user-form" method="post" action="profil.php?aksi=edit">
                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                <label>Nama lengkap<input name="nama_lengkap" autocomplete="name" maxlength="100" required value="<?= e($nilai['nama_lengkap']) ?>"></label>
                <label>Username<input name="username" autocomplete="username" maxlength="50" required value="<?= e($nilai['username']) ?>"></label>
                <label>Email<input name="email" type="email" autocomplete="email" maxlength="254" required value="<?= e($nilai['email']) ?>"></label>
                <label>Nomor telepon<input name="no_hp" type="tel" autocomplete="tel" maxlength="16" value="<?= e($nilai['no_hp'] ?? '') ?>"></label>
                <div class="row-actions form-actions"><button type="submit" class="action primary">Simpan Profil</button></div>
            </form>
        </section>
        <section class="panel" id="keamanan">
            <h2>Keamanan akun</h2>
            <?php if ($pesan !== null && $aksi === 'password'): ?><p class="notice gagal" role="alert"><?= e($pesan) ?></p><?php endif; ?>
            <form class="user-form" method="post" action="profil.php?aksi=password">
                <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                <?php foreach (['password_lama'=>'Password saat ini','password_baru'=>'Password baru','konfirmasi_password'=>'Konfirmasi password baru'] as $key => $label): ?>
                    <div class="kolom-kata-sandi">
                        <label for="<?= e($key) ?>"><?= e($label) ?></label>
                        <div class="row-actions">
                            <input id="<?= e($key) ?>" name="<?= e($key) ?>" type="password" required
                                autocomplete="<?= $key === 'password_lama' ? 'current-password' : 'new-password' ?>"
                                <?= $key === 'password_baru' ? ' minlength="8" aria-describedby="aturan-password"' : '' ?>>
                            <button class="action" type="button" data-password-toggle aria-controls="<?= e($key) ?>"
                                aria-label="<?= e('Tampilkan ' . strtolower($label)) ?>" hidden>Tampilkan</button>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="full-field">
                    <p id="aturan-password">Gunakan minimal 8 karakter, maksimal 72 byte, dan pilih password yang berbeda.</p>
                    <div id="indikator-password" hidden>
                        <label for="kekuatan-password">Perkiraan kekuatan password</label>
                        <meter id="kekuatan-password" min="0" max="4" value="0" low="2" high="3" optimum="4"></meter>
                        <output id="label-kekuatan" aria-live="polite">Belum diisi</output>
                    </div>
                </div>
                <div class="row-actions form-actions">
                    <a class="action" href="profil.php">Batalkan</a>
                    <button type="submit" class="action primary">Simpan Password</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <p class="panel empty">Akun Anda memiliki akses baca pada profil.</p>
    <?php endif;
}

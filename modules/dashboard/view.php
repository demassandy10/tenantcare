<?php
declare(strict_types=1);

if (!defined('TENANTCARE_DASHBOARD')) {
    http_response_code(403);
    exit;
}

function ringkasanDashboard(string $judul, array $jumlah): void
{
    $maksimum = max([1, ...array_values($jumlah)]);
    ?>
    <section class="panel">
        <h2><?= e($judul) ?></h2>
        <?php if ($jumlah === []): ?>
            <p class="empty">Data belum tersedia.</p>
        <?php else: ?>
            <ul class="chart">
                <?php foreach ($jumlah as $label => $nilai): ?>
                    <li>
                        <div><span><?= e($label) ?></span><strong><?= (int) $nilai ?></strong></div>
                        <progress class="<?= e(strtolower($label)) ?>" max="<?= $maksimum ?>" value="<?= (int) $nilai ?>"
                            aria-label="<?= e($label) ?>"></progress>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php
}
?>
<header class="page-heading dashboard-heading">
    <div>
        <h1>Dashboard</h1>
        <p>Selamat datang, <?= e($pengguna['nama_lengkap']) ?>.</p>
    </div>
    <span class="role-label"><?= e($pengguna['nama_role']) ?></span>
</header>

<?php if ($data['unit'] !== null): ?>
    <section class="panel unit">
        <h2>Unit hunian Anda</h2>
        <?php if ($data['unit']['nomor_unit'] !== null): ?>
            <strong><?= e($data['unit']['nomor_unit']) ?></strong>
            <span>Blok <?= e($data['unit']['blok']) ?> · Lantai <?= (int) $data['unit']['lantai'] ?></span>
        <?php else: ?>
            <p class="empty">Unit hunian belum terdaftar.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($data['stats'] !== []): ?>
    <dl class="stats" aria-label="Statistik dashboard">
        <?php foreach ($data['stats'] + $data['status'] as $label => $jumlah): ?>
            <div class="stat">
                <dt><?= e($label) ?></dt>
                <dd><?= (int) $jumlah ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
<?php endif; ?>

<?php if ($data['scope'] !== null): ?>
    <?php $judulTabel = match ($data['scope']) {
        'tugas' => 'Tugas pengaduan terbaru',
        'milik' => 'Riwayat pengaduan Anda',
        default => 'Pengaduan terbaru',
    }; ?>
    <section class="panel complaint-list">
        <h2 id="judul-pengaduan"><?= e($judulTabel) ?></h2>
        <?php if ($data['pengaduan'] === []): ?>
            <p class="empty" role="status">Belum ada pengaduan dalam cakupan Anda.</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="judul-pengaduan">
                <table aria-labelledby="judul-pengaduan">
                    <thead>
                        <tr>
                            <th scope="col">Pengaduan</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Prioritas</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['pengaduan'] as $item): ?>
                        <tr>
                            <td><strong><?= e($item['judul_pengaduan']) ?></strong><small><?= e($item['kode_pengaduan']) ?></small></td>
                            <td><?= e($item['nama_kategori']) ?></td>
                            <td><?= e($item['prioritas']) ?></td>
                            <td><span class="status <?= e(strtolower($item['status'])) ?>"><?= e($item['status']) ?></span></td>
                            <td><?= e(substr($item['tanggal_pengaduan'], 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <div class="panels">
        <?php ringkasanDashboard('Ringkasan status', $data['status']); ?>
        <?php if ($data['kategori'] !== null) { ringkasanDashboard('Pengaduan per kategori', $data['kategori']); } ?>
        <?php if ($data['prioritas'] !== null) { ringkasanDashboard('Ringkasan prioritas', $data['prioritas']); } ?>
    </div>
<?php elseif ($data['stats'] === [] && $data['log'] === null): ?>
    <p class="panel empty" role="status">Belum ada ringkasan yang tersedia untuk akun Anda.</p>
<?php endif; ?>

<?php if ($data['log'] !== null): ?>
    <section class="panel activity">
        <h2>Aktivitas terbaru</h2>
        <?php if ($data['log'] === []): ?>
            <p class="empty">Belum ada aktivitas.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($data['log'] as $item): ?>
                    <li>
                        <div>
                            <strong><?= e($item['aktivitas']) ?></strong>
                            <span><?= e($item['nama_lengkap'] ?? 'Akun tidak tersedia') ?> · <?= e($item['modul']) ?></span>
                        </div>
                        <time><?= e($item['created_at']) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

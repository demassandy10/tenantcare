<?php
declare(strict_types=1);

if (!defined('TENANTCARE_PROFIL')) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../../includes/validasi-akun.php';

const KOLOM_PROFIL = ['nama_lengkap', 'username', 'email', 'no_hp'];

function bacaProfil(PDO $db, int $id): ?array
{
    $stmt = $db->prepare(
        "SELECT u.nama_lengkap,u.username,u.email,u.no_hp,u.status_akun,u.created_at,u.updated_at,
            r.nama_role,r.deskripsi AS deskripsi_role,h.nomor_unit,h.blok,h.lantai
         FROM users u JOIN roles r USING (id_role)
         LEFT JOIN unit h ON h.id_unit=u.id_unit AND r.nama_role='Tenant'
         WHERE u.id_user=? AND u.status_akun='Aktif'"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function auditProfil(PDO $db, int $id, string $aktivitas, string $deskripsi): void
{
    $stmt = $db->prepare("INSERT INTO log_aktivitas (id_user,aktivitas,modul,deskripsi) VALUES (?,?,'profil',?)");
    $stmt->execute([$id, $aktivitas, $deskripsi]);
}

function ubahPasswordProfil(PDO $db, int $id, array $input, string $hash): void
{
    $lama = $input['password_lama'] ?? null;
    $baru = $input['password_baru'] ?? null;
    $ulang = $input['konfirmasi_password'] ?? null;
    if (!is_string($lama) || !is_string($baru) || !is_string($ulang)
        || $lama === '' || $baru === '' || $ulang === '' || strlen($lama) > 1024 || str_contains($lama, "\0")) {
        throw new DomainException('Isi ketiga kolom password dengan nilai yang valid.');
    }
    validasiPasswordBaru($baru);
    if ($baru !== $ulang) {
        throw new DomainException('Konfirmasi password baru harus sama.');
    }
    denganBatasPercobaan('profil-', (string) $id, 5, 300, static function (callable $gagal) use ($lama, $baru, $hash, $db, $id): void {
        if (!password_verify($lama, $hash)) {
            $gagal();
            throw new DomainException('Password saat ini tidak sesuai.');
        }
        if (password_verify($baru, $hash)) {
            throw new DomainException('Password baru harus berbeda dari password saat ini.');
        }
        $stmt = $db->prepare('UPDATE users SET password=? WHERE id_user=?');
        $stmt->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);
        auditProfil($db, $id, 'Mengubah password', 'Pengguna berhasil mengubah password akun.');
    });
}

function simpanProfil(PDO $db, int $id, string $aksi, array $input): void
{
    $allowed = $aksi === 'edit' ? KOLOM_PROFIL : ['password_lama','password_baru','konfirmasi_password'];
    if (array_diff_key($input, array_flip([...$allowed, 'csrf'])) !== []) {
        throw new DomainException('Formulir memuat kolom yang tidak dapat diubah.');
    }
    foreach ($allowed as $field) {
        if (array_key_exists($field, $input) && !is_string($input[$field])) {
            throw new DomainException('Formulir memuat nilai yang tidak valid.');
        }
    }
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("SELECT username,email,password FROM users WHERE id_user=? AND status_akun='Aktif' FOR UPDATE");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || !hasPermission(getUserPermissions($db, $id), 'profil.update')) {
            throw new DomainException('Akses ditolak.', 403);
        }
        if ($aksi === 'password') {
            ubahPasswordProfil($db, $id, $input, $row['password']);
        } else {
            $nilai = [];
            foreach (KOLOM_PROFIL as $k) {
                $nilai[$k] = nilaiForm($input, $k);
            }
            validasiIdentitasAkun($db, $nilai, $id);
            $stmt = $db->prepare('UPDATE users SET nama_lengkap=?,username=?,email=?,no_hp=? WHERE id_user=?');
            $stmt->execute([$nilai['nama_lengkap'], $nilai['username'], $nilai['email'], $nilai['no_hp'] === '' ? null : $nilai['no_hp'], $id]);
            auditProfil($db, $id, 'Memperbarui profil', 'Pengguna memperbarui informasi profil.');
            foreach (['username'=>'Mengubah username','email'=>'Mengubah email'] as $key => $label) {
                if ($row[$key] !== $nilai[$key]) {
                    auditProfil($db, $id, $label, 'Pengguna memperbarui ' . $key . ' akun.');
                }
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Username atau email sudah digunakan.');
        }
        throw $e;
    }
}

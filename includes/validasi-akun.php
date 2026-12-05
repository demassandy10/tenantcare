<?php
declare(strict_types=1);

function validasiIdentitasAkun(PDO $db, array $nilai, int $id): void
{
    if (!mb_check_encoding(implode('', $nilai), 'UTF-8')
        || $nilai['nama_lengkap'] === '' || mb_strlen($nilai['nama_lengkap']) > 100) {
        throw new DomainException('Nama lengkap wajib diisi dan maksimal 100 karakter.');
    }
    if (!preg_match('/\A[a-zA-Z0-9_.-]{1,50}\z/', $nilai['username'])) {
        throw new DomainException('Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
    }
    if (strlen($nilai['email']) > 254 || !filter_var($nilai['email'], FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Masukkan alamat email yang valid.');
    }
    if ($nilai['no_hp'] !== '' && !preg_match('/\A\+?[0-9]{8,15}\z/', $nilai['no_hp'])) {
        throw new DomainException('Nomor HP harus berisi 8–15 digit. Tanda + boleh digunakan di awal.');
    }
    $stmt = $db->prepare('SELECT 1 FROM users WHERE username = ? AND id_user <> ?');
    $stmt->execute([$nilai['username'], $id]);
    if ($stmt->fetchColumn() !== false) {
        throw new DomainException('Username sudah digunakan.');
    }
    $stmt = $db->prepare('SELECT 1 FROM users WHERE email = ? AND id_user <> ?');
    $stmt->execute([$nilai['email'], $id]);
    if ($stmt->fetchColumn() !== false) {
        throw new DomainException('Email sudah digunakan.');
    }
}

function validasiPasswordBaru(string $password): void
{
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 8 || strlen($password) > 72
        || str_contains($password, "\0")) {
        throw new DomainException('Gunakan password minimal 8 karakter dengan panjang maksimal 72 byte.');
    }
}

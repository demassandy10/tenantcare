<?php
declare(strict_types=1);

function waktuJakarta(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
}

function filterTanggal(array $input, string $field): string
{
    $nilai = $input[$field] ?? '';
    if (!is_string($nilai)) {
        throw new DomainException('Tanggal tidak valid.');
    }
    if ($nilai === '') {
        return '';
    }
    if (!preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $nilai, $m)
        || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        throw new DomainException('Tanggal tidak valid.');
    }
    return $nilai;
}

function validasiRentang(string $awal, string $akhir): void
{
    if ($awal !== '' && $akhir !== '' && $awal > $akhir) {
        throw new DomainException('Tanggal mulai harus sama dengan atau sebelum tanggal akhir.');
    }
}

function filterId(array $input, string $field): ?int
{
    $nilai = $input[$field] ?? '';
    if ($nilai === '') {
        return null;
    }
    $id = idPositif($nilai);
    if ($id === null) {
        throw new DomainException('Pilihan filter tidak valid.');
    }
    return $id;
}

function kueriTerikat(PDO $db, string $sql, array $params = []): PDOStatement
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

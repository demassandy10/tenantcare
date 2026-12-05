<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inisialNama(string $nama): string
{
    $kata = preg_split('/\s+/u', trim($nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $inisial = implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), array_slice($kata, 0, 2)));
    return mb_strtoupper($inisial);
}

function nilaiForm(array $data, string $key): string
{
    return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
}

function idPositif(mixed $value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    return $id === false ? null : $id;
}

function arahkan(string $halaman): never
{
    header('Location: ' . $halaman, true, 303);
    exit;
}

function layananSementaraTidakTersedia(): never
{
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Layanan autentikasi sedang tidak tersedia. Silakan coba lagi.');
}

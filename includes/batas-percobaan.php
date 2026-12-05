<?php
declare(strict_types=1);

final class PercobaanDibatasi extends RuntimeException
{
}

function denganBatasPercobaan(string $jenis, string $kunci, int $maks, int $jendela, callable $aksi): mixed
{
    $bucket = substr(hash('sha256', $kunci), 0, 2);
    $lokasi = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tenantcare-'
        . substr(hash('sha256', __DIR__), 0, 16) . '-' . $jenis . $bucket . '.limit';
    $file = fopen($lokasi, 'c+b');
    if ($file === false) {
        throw new RuntimeException('Penyimpanan pembatas percobaan tidak tersedia.');
    }

    try {
        if (!flock($file, LOCK_EX)) {
            throw new RuntimeException('Pembatas percobaan tidak tersedia.');
        }
        $sekarang = time();
        $data = stream_get_contents($file);
        $percobaan = $data === '' ? [] : json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        $percobaan = array_filter($percobaan, static fn (array $item): bool => $item['akhir'] > $sekarang);
        $batas = $percobaan[$kunci] ?? ['akhir' => $sekarang + $jendela, 'jumlah' => 0];
        if ($batas['jumlah'] >= $maks) {
            throw new PercobaanDibatasi('Terlalu banyak percobaan. Silakan coba lagi dalam beberapa menit.', $batas['akhir'] - $sekarang);
        }

        $catatGagal = static function () use ($file, $percobaan, $batas, $kunci): void {
            $batas['jumlah']++;
            $percobaan[$kunci] = $batas;
            $isi = json_encode($percobaan, JSON_THROW_ON_ERROR);
            rewind($file);
            if (fwrite($file, $isi) !== strlen($isi) || !ftruncate($file, strlen($isi)) || !fflush($file)) {
                throw new RuntimeException('Gagal menyimpan pembatas percobaan.');
            }
        };
        return $aksi($catatGagal);
    } finally {
        fclose($file);
    }
}

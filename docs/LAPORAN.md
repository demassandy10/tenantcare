# Laporan Pengaduan TenantCare

## Cara menggunakan

Buka **Laporan Pengaduan** dari dashboard atau `http://localhost/tenantcare/laporan.php`. Laporan awal memakai bulan berjalan di Asia/Jakarta. Pilih Hari ini, Minggu ini, Bulan ini, Bulan lalu, Semua periode, atau Rentang tanggal. Minggu dihitung dari Senin sampai Minggu. Tanggal akhir mencakup seluruh hari.

Filter mencakup kategori, status, prioritas, petugas, blok, unit, dan pencarian kode atau judul. Tabel memuat 10 baris per halaman dan dapat diurutkan dari terbaru atau terlama. **Detail** membuka pengaduan yang sudah ada.

## Hak akses dan perhitungan

- Laporan, cetak, dan CSV memerlukan `laporan.view`, `pengaduan.read`, dan cakupan pengaduan. `pengaduan.view_all` diperlukan untuk laporan semua pengaduan. Cakupan milik dan penugasan tetap membatasi seluruh hasil.
- Persentase penyelesaian adalah jumlah Selesai dibagi total pengaduan hasil filter, dikalikan 100. Jika total nol, hasilnya 0%.
- Durasi dihitung dari pengajuan sampai penyelesaian. Rata-rata hanya memakai pengaduan Selesai dengan tanggal selesai yang sama dengan atau sesudah pengajuan. Hasil ditampilkan dalam jam atau hari. Tanpa durasi yang valid, ringkasan menampilkan **Belum Ada Data**.
- Grafik batang menampilkan angka per status, kategori, dan waktu. Rentang hingga selisih 60 hari memakai tren harian. Rentang lebih panjang, terbuka, atau semua periode memakai pengelompokan bulanan.
- Ringkasan petugas mengikuti filter dan petugas yang tercatat sekarang. Laporan seluruh pengaduan juga menampilkan Petugas dengan nol tugas. Durasi dimulai saat pengaduan dibuat. Tidak ada pemeringkatan petugas.

## Cetak dan CSV

- Pilih **Cetak Laporan**, lalu **Cetak atau Simpan PDF**. Pilih printer atau **Save as PDF** pada dialog browser. Halaman cetak menggunakan A4 landscape, tabel lengkap sesuai filter, dan identitas pengguna serta waktu persiapan cetak. CSS cetak menyembunyikan navigasi, membungkus teks, dan meminta browser mengulang header tabel.
- Pilih **Export CSV** untuk mengunduh seluruh hasil filter, termasuk urutan dan pencarian. File berekstensi `.csv`, berformat UTF-8 dengan BOM, dan memakai koma. Jika Excel membuka Text Import Wizard, pilih **Delimited**, **UTF-8**, lalu pemisah **Comma**.
- Kolom berawalan tanda formula dinetralkan sebagai teks. Export dan permintaan buka halaman cetak memakai POST, CSRF, serta audit. Audit cetak mencatat permintaan halaman.

## Struktur file

`laporan.php` memeriksa sesi, izin dan metode, lalu mengarahkan ke laporan, cetak, atau CSV. `modules/laporan/data.php` berbagi sumber query untuk tabel, statistik, grafik, dan ringkasan petugas. `modules/laporan/view.php` merender tampilan. `assets/css/laporan.css`, `assets/css/print.css`, dan `assets/js/laporan.js` menangani gaya dan dialog cetak. Data berasal dari `db_tenantcare` tanpa tabel baru.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Periode, pencarian, kategori, status, prioritas, petugas, blok, dan unit | PASS | Filter diterapkan pada query dan akhir periode mencakup pukul 23:59:59. |
| Statistik, grafik, dan ringkasan petugas | PASS | 12 baris uji menghasilkan 25,0% penyelesaian dan rata-rata 6,0 jam dari durasi valid. Grafik harian dan bulanan tampil. |
| Paginasi | PASS | Dua halaman memuat 10 dan 2 baris. |
| Halaman cetak | PASS | HTML memuat semua 12 baris dan tidak memiliki sidebar. |
| Simpan PDF dan pemeriksaan visual cetak | NOT TESTED | Pratinjau Chrome tidak dapat dibuka melalui otomasi karena jendela diminimalkan dan host browser tidak tersedia. |
| Export dan formula CSV | PASS | Format, BOM, urutan, seluruh hasil filter, dan perlakuan judul berawalan formula diverifikasi. |
| Buka CSV di Microsoft Excel | PASS | File terbuka dengan kolom terpisah setelah memilih pemisah koma. |
| RBAC dan audit | PASS | Akses tanpa izin ditolak. CSV dan cetak role tambahan tetap terbatas pada miliknya. Aksi cetak dan CSV tercatat. |

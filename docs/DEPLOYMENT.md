# Paket deployment TenantCare

Paket lokal tersedia di `tenantcare-deploy/`. Hanya isi folder `public/` yang dipasang pada document root aplikasi. Folder `database/`, `private-example/`, dan panduan berada di luar document root. Paket memuat mode production secara default. Source pengembangan dan database XAMPP tetap terpisah.

```text
tenantcare-deploy/
├── public/                 # .htaccess, halaman PHP, config runtime, includes, modules, errors, assets
├── private-example/        # production.example.php dengan nilai kosong
├── database/
│   ├── deployment.sql      # skema dan matriks izin awal
│   ├── demo.template.sql   # input untuk generator, jangan diimpor langsung
│   └── siapkan-akun.php    # generator CLI untuk demo atau administrator awal
└── HOSTING_GUIDE.md
```

## Persyaratan

- PHP 8.1 atau lebih baru. Kode menggunakan `array_is_list()`, tipe `never`, dan parameter akhir baris `fputcsv()`. Lingkungan lokal teruji dengan PHP 8.2.12.
- Ekstensi PHP `PDO`, `pdo_mysql`, `mbstring`, dan `session`. Fungsi JSON dan random PHP juga digunakan.
- MariaDB 10.4 atau MySQL 8.0 sebagai target kompatibilitas. Paket diuji dengan MariaDB, sedangkan MySQL 8.0 belum diuji. Aplikasi memakai InnoDB, foreign key, utf8mb4, dan CTE.
- Apache 2.4 dengan `mod_rewrite` dan dukungan `.htaccess` untuk aturan paket, HTTPS valid, direktori penyimpanan sesi dan direktori sementara yang dapat ditulis oleh PHP.
- Untuk server selain Apache, atur larangan URL folder internal, larangan unduh file cadangan, directory listing, dan halaman error pada konfigurasi server. Verifikasi dengan request langsung sebelum aplikasi dibuka untuk publik.

## XAMPP lokal

Jalankan Apache dan MySQL, buka `http://localhost/tenantcare/`, dan gunakan `db_tenantcare`. Untuk instalasi lokal baru, impor `database/tenantcare.sql` ke database kosong. Ikuti README untuk pengembangan. Gunakan Apache ketika menguji proteksi akses file, karena server bawaan PHP tidak membaca `.htaccess`.

## Hosting dan backup

Gunakan backup dari panel database atau ekspor melalui phpMyAdmin. Simpan dump di direktori privat di luar document root dan verifikasi pemulihan pada database kosong terpisah. Ambil backup sebelum impor atau perubahan izin. Paket SQL berasal dari skema proyek dan data awal, sehingga paket ini tidak memuat dump database aktif.

[Panduan hosting](HOSTING_GUIDE.md) · [Keamanan production](PRODUCTION_SECURITY.md) · [Checklist deployment](DEPLOYMENT_CHECKLIST.md)

## Hasil uji paket

- PASS — impor skema dan data awal pada database MariaDB dengan nama berbeda. Skema saja menghasilkan sembilan tabel dan belum mempunyai akun. Generator demo menghasilkan enam akun, lima pengaduan, dan empat tanggapan.
- PASS — mode production paket menolak pembuatan sesi melalui HTTP. Konfigurasi cookie Secure, HttpOnly, SameSite, dan path subfolder diperiksa dengan indikator HTTPS di PHP CLI.
- PASS — paket dalam mode lokal uji di Apache XAMPP menerima tiga akun demo acak. Dashboard, pengguna, unit, kategori, pengaduan, RBAC, laporan, log, dan profil merespons HTTP 200.
- NOT TESTED — sesi HTTPS end-to-end, verifikasi visual dan Save as PDF, import dari antarmuka phpMyAdmin hosting, dan URL publik. Sertifikat bawaan XAMPP terdeteksi kedaluwarsa, sehingga simulasi cookie hanya membuktikan konfigurasi PHP.

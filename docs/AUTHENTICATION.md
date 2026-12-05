# Autentikasi TenantCare

## Menjalankan di XAMPP

1. Nyalakan Apache dan MySQL di XAMPP Control Panel. Konfigurasi lokal default memakai MariaDB di `localhost:3306` dengan database `db_tenantcare`.
2. Buka `http://localhost/tenantcare/` atau `http://localhost/tenantcare/login.php`.
3. Masuk dengan salah satu akun demo. Periksa nama dan role pada dashboard sementara, pilih **Keluar**, lalu buka kembali `dashboard.php` untuk memeriksa bahwa sesi sudah berakhir.

Lihat panduan database jika perlu mengatur koneksi atau mengimpor data pada instalasi baru. [Dokumentasi database](DATABASE.md)

## Alur login dan logout

`index.php` memeriksa sesi dan mengarahkan pengguna ke login atau dashboard. Login menerima username atau email serta kata sandi. PHP memvalidasi input dan CSRF, lalu mencari akun serta role dari relasi `users` dan `roles` menggunakan prepared statement native PDO. Akun wajib berstatus `Aktif` dan lolos `password_verify()`. Setelah itu PHP memperbarui ID sesi, mencatat login di `log_aktivitas`, dan membuka dashboard sementara.

Logout menerima POST dengan token CSRF yang valid. Aplikasi mencatat logout, membersihkan data dan cookie sesi, menghancurkan sesi, lalu kembali ke login. Jika pencatatan gagal saat database bermasalah, sesi tetap diakhiri.

## Session dan keamanan

- Session menyimpan `id_user`, `id_role`, `nama_lengkap`, `username`, `nama_role`, dan waktu aktivitas terakhir. Kata sandi dan hash hanya dipakai pada saat verifikasi.
- Halaman yang memerlukan login membaca ulang status akun serta role dari MariaDB. Sesi berakhir setelah 30 menit tanpa aktivitas.
- Cookie sesi memakai `HttpOnly`, `SameSite=Lax`, dan `Secure` saat PHP mendeteksi HTTPS. ID sesi hanya diterima dari cookie dan diperbarui saat login berhasil.
- Login dan logout memakai token CSRF. Tujuan redirect ditentukan oleh aplikasi. Output dari data pengguna di-escape dengan `htmlspecialchars()`.
- Lima kegagalan login dari IP yang sama dalam jendela lima menit membatasi percobaan berikutnya dengan HTTP 429. Penghitung disimpan di direktori sementara server dan memakai penguncian file.
- Pesan kegagalan akun tidak membedakan username yang tidak dikenal, kata sandi yang salah, dan akun nonaktif.

## Akun demo

| Role | Username | Kata sandi |
| --- | --- | --- |
| Administrator | `admin` | `Admin123!` |
| Petugas | `petugas` | `Petugas123!` |
| Tenant | `tenant` | `Tenant123!` |

Akun ini untuk pengembangan dan pengujian. Kredensial tidak ditampilkan pada halaman login.

## Hasil pengujian

Pengujian HTTP menggunakan Apache XAMPP, PHP 8.2.12, dan MariaDB 10.4.32 pada database `db_tenantcare`.

| Skenario | Status | Hasil |
| --- | --- | --- |
| Login Administrator, Petugas, dan Tenant | PASS | Ketiganya masuk ke dashboard |
| Login lewat email | PASS | Email akun tenant diterima |
| Kata sandi salah dan username tidak terdaftar | PASS | Keduanya ditolak dengan pesan yang sama |
| Formulir kosong | PASS | HTTP 422 |
| Akun nonaktif | PASS | Kata sandi benar tetap ditolak. Status akun uji dipulihkan |
| Input dengan tanda kutip | PASS | Diperlakukan sebagai nilai parameter dan ditolak dengan HTTP 422 |
| Percobaan eksploitasi SQL injection | NOT TESTED | Pengujian input terbatas pada tanda kutip biasa |
| Dashboard tanpa login | PASS | Dialihkan ke login |
| Logout POST dan akses dashboard setelah logout | PASS | Cookie dihapus dan dashboard mengarahkan ke login |
| Logout lewat GET | PASS | HTTP 405 |
| CSRF login dan logout tidak valid | PASS | HTTP 403 |
| Role dari database dan rotasi ID sesi | PASS | Ketiga role sesuai dan ID berubah setelah login |
| Catatan login dan logout | PASS | Keduanya terbaca dari `log_aktivitas` |
| Sesi tidak aktif 30 menit | PASS | Diuji lewat PHP CLI dengan waktu aktivitas mundur |
| Pembatas percobaan login | PASS | Diuji lewat PHP CLI dengan MariaDB. Percobaan keenam mendapat HTTP 429 |
| Interaksi tombol kata sandi dan tata letak di browser | NOT TESTED | Halaman dan aset diperiksa melalui HTTP |
| Cookie Secure melalui HTTPS | NOT TESTED | Pengujian HTTP lokal memakai port 80 |

# Dashboard TenantCare

Nyalakan Apache dan MySQL di XAMPP, buka `http://localhost/tenantcare/`, lalu masuk menggunakan akun demo. Dashboard memakai data `db_tenantcare` melalui PDO. [Akun demo dan alur login](AUTHENTICATION.md)

## Isi dashboard

| Role | Cakupan dan isi |
| --- | --- |
| Administrator | Statistik pengguna, tenant, petugas, unit, dan seluruh pengaduan. Ringkasan status, lima laporan terbaru, jumlah per kategori, serta lima aktivitas terbaru. |
| Petugas | Jumlah dan status tugas, lima pengaduan terbaru, serta prioritas untuk penugasan ke akun tersebut. |
| Tenant | Nama, unit hunian, jumlah dan status pengaduan, serta lima pengaduan terakhir yang dibuat oleh akun tersebut. |

Statistik akun menggunakan `users` dan `roles`. Data hunian berasal dari `unit`. Kartu status, prioritas, tabel, serta ringkasan kategori memakai `pengaduan` dan `kategori`. Aktivitas dibaca dari `log_aktivitas`. Ringkasan tanpa hasil menampilkan angka nol atau pesan keadaan kosong.

## Struktur layout

- `dashboard.php` memeriksa sesi, izin, dan memuat dashboard.
- `includes/layout.php` merender topbar, breadcrumb, area konten, dan footer. `includes/sidebar.php` merender menu dan form Keluar.
- `modules/dashboard/data.php` memuat statistik sesuai izin dan cakupan. `modules/dashboard/view.php` merender kartu, tabel, grafik HTML, dan pesan keadaan kosong.
- `assets/css/dashboard.css` mengatur layout, status dan tabel dengan CSS Native. `assets/js/dashboard.js` mengatur tombol Menu pada layar sempit.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Administrator | PASS | 6 pengguna, 3 tenant, 2 petugas, 5 unit dan 5 pengaduan cocok dengan kueri database. Panel kategori dan aktivitas tampil. |
| Petugas | PASS | Dua akun dibandingkan dengan kueri penugasan yang terpisah. Jumlah, status, prioritas, dan baris cocok. |
| Tenant | PASS | Dua akun dibandingkan dengan kueri kepemilikan yang terpisah. Unit, jumlah, status dan baris cocok. Salah satu akun login melalui email. |
| Logout POST dengan CSRF | PASS | Keluar berhasil dan dashboard kembali meminta login. Token tidak valid mendapat HTTP 403. |
| Tampilan dashboard desktop dan ponsel | NOT TESTED | Pemeriksaan HTTP berhasil. Otomasi browser belum berhasil menyelesaikan login interaktif. |

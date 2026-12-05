# Regression Testing

Sebelum perbaikan, Apache menampilkan directory listing internal. Smoke awal juga memverifikasi login, proteksi dashboard, rotasi sesi, dan validasi CRUD pada database QA. Percobaan harness awal keliru memeriksa cookie setelah permintaan halaman anonim dan memakai token CSRF dari sesi lama. Assertion dan token diperbaiki di harness. Pengujian ulang kemudian memastikan hasil aktual.

Setelah perubahan `.htaccess`, folder dan berkas internal mengembalikan 403, dan login serta aset publik mengembalikan 200. Pengujian ulang mencakup login/logout, CRUD utama, penanganan, RBAC dua sesi, laporan, log, profil, dan integritas MariaDB.

PHP lint lulus pada 46 file dan parser JavaScript menerima sembilan aset. EXPLAIN pada sampel query menunjukkan `idx_pengaduan_tenant` dan `idx_log_waktu` dipakai. Total aset CSS dan JS sekitar 23 KB sebelum perubahan. Sampel waktu respons lokal login setelah perubahan sekitar 26 ms. Pengukuran satu permintaan ini tidak mewakili performa produksi. Tidak ada perubahan skema atau data pada database utama, sebagaimana diverifikasi dengan membandingkan isi dump sebelum dan sesudah QA.

[Daftar pengujian](TEST_CASES.md) · [Temuan awal dan perbaikan](BUG_REPORT.md)

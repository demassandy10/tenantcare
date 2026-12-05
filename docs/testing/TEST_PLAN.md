# Rencana pengujian Tahap 13

Pengujian lokal TenantCare pada 30 November 2026, zona waktu Asia/Jakarta. Apache XAMPP menyediakan aplikasi, PHP 8.2.12 dan PDO mengakses MariaDB 10.4.32. Konfigurasi aplikasi utama tetap menunjuk ke `db_tenantcare`.

1. Periksa struktur, dokumentasi, konfigurasi, izin, status Apache/MariaDB, sintaks, dan akses berkas.
2. Buat backup di direktori sementara Windows di luar web root, lalu buat salinan database dan jalankan salinan aplikasi melalui Apache.
3. Jalankan Black Box HTTP dengan sesi berbeda, pemeriksaan database, dan uji keamanan defensif. Gunakan data tambahan hanya pada salinan.
4. Perbaiki temuan, ulangi pengujian terkait, dan bandingkan dump database utama dengan backup.
5. Periksa browser jika tersedia. Catat ketidaktersediaan sebagai NOT TESTED.

Database QA `db_tenantcare_testing_fb9abcfa50` disimpan untuk penelusuran. Salinan web sementara sudah dibersihkan. Backup: `C:\Users\demas\AppData\Local\Temp\db_tenantcare_testing_fb9abcfa50.sql`. SHA-256: `01C54FCD07DA7C8A5E3DDE9FD4AF4EBE432CE18A4A2340A1BC23733999FB07F9`.

Kriteria siap finalisasi mencakup alur utama yang berhasil, CRUD dan RBAC yang dapat dipakai, database konsisten, keamanan dan UI yang diperiksa, serta tanpa temuan Critical atau High terbuka. Pengujian visual atau keamanan penting yang belum dijalankan menunda kesimpulan siap hosting.

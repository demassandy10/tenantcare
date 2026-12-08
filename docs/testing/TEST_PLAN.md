# Rencana pengujian Tahap 13

Pengujian lokal SelaHuni pada 30 November 2026, zona waktu Asia/Jakarta. Apache XAMPP menyediakan aplikasi, PHP 8.2.12 dan PDO mengakses MariaDB 10.4.32. Konfigurasi aplikasi utama tetap menunjuk ke `selahuni`.

1. Periksa struktur, dokumentasi, konfigurasi, izin, status Apache/MariaDB, sintaks, dan akses berkas.
2. Buat backup di direktori sementara Windows di luar web root, lalu buat salinan database dan jalankan salinan aplikasi melalui Apache.
3. Jalankan Black Box HTTP dengan sesi berbeda, pemeriksaan database, dan uji keamanan defensif. Gunakan data tambahan hanya pada salinan.
4. Perbaiki temuan, ulangi pengujian terkait, dan bandingkan dump database utama dengan backup.
5. Periksa browser jika tersedia. Catat ketidaktersediaan sebagai NOT TESTED.

Database QA dan cadangan awal disimpan secara lokal untuk penelusuran. Salinan web sementara sudah dibersihkan.

Kriteria siap finalisasi mencakup alur utama yang berhasil, CRUD dan RBAC yang dapat dipakai, database konsisten, keamanan dan UI yang diperiksa, serta tanpa temuan Critical atau High terbuka. Pengujian visual atau keamanan penting yang belum dijalankan menunda kesimpulan siap hosting.

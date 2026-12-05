# Keamanan production

- Production menolak sesi melalui HTTP. PHP membaca indikator HTTPS dari konfigurasi server dan mengaktifkan cookie Secure pada HTTPS. HttpOnly, SameSite Lax, mode sesi ketat, rotasi ID login, timeout dan pembatas percobaan tetap aktif.
- PDO memakai prepared statement native. RBAC, CSRF, cakupan kepemilikan, dan penugasan diperiksa di server. Password memakai hash dan verifikasi PHP.
- Runtime mematikan tampilan error PHP dan mengaktifkan error log. Halaman 403, 404, dan 500 menampilkan pesan ringkas. Atur error log PHP ke lokasi privat dari panel. Jangan gunakan `display_errors` pada production. Pengembangan lokal membaca log XAMPP ketika mendiagnosis masalah.
- Preset XAMPP hanya dipakai dalam mode lokal. Production memerlukan host, nama database, pengguna yang bukan root, port valid, dan password. Simpan konfigurasi dengan environment atau file PHP di luar document root. Jangan menaruh kredensial di Git.
- `.htaccess` menonaktifkan listing dan menolak akses web ke konfigurasi, modul, dokumentasi, SQL, backup dan dotfile. Folder paket dan file privat harus berada di luar root publik. Pastikan penyedia menerapkan aturan server tersebut dan gunakan URL uji yang aman.
- Simpan dump, file akun, dan log di direktori privat. Bagikan akun demo hanya kepada dosen. Administrator dapat mengubah data dan izin, jadi gunakan instance demo yang terpisah dari production berisi data nyata, buat backup, dan rotasi password setelah penilaian.
- Pemeriksaan Tahap 13 memverifikasi sesi dan akses HTTP lokal. HTTPS hosting, konfigurasi server penyedia, serta pengujian pasca-deploy masih harus diverifikasi.

[Panduan hosting](HOSTING_GUIDE.md) · [Uji keamanan Tahap 13](testing/SECURITY_TESTING.md)

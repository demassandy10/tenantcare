# Profil dan Keamanan Akun TenantCare

## Cara menggunakan

Masuk melalui `http://localhost/tenantcare/`, lalu pilih **Profil Saya** di sidebar atau di menu akun navbar. Profil menampilkan inisial nama, informasi kontak, waktu pembuatan dan pembaruan akun, role dan deskripsinya, status akun, serta daftar izin dari database. Tenant yang terhubung ke unit juga melihat nomor unit, blok, dan lantai.

Seluruh akun yang telah login dapat membaca profil sendiri. **Edit profil** dan **Ubah Password** tersedia jika akun memiliki `profil.update`. Ini berlaku pada Administrator, Petugas, Tenant, dan role tambahan.

## Edit profil

Pengguna hanya mengirim nama lengkap, username, email, dan nomor telepon. Server mengambil ID akun dari sesi yang telah diverifikasi, memangkas spasi, dan memakai aturan validasi yang sama dengan Data Pengguna. Nama maksimal 100 karakter, username maksimal 50 karakter dan hanya menerima huruf, angka, titik, garis bawah, serta tanda hubung. Email wajib valid dan maksimal 254 karakter. Nomor telepon opsional dengan 8–15 digit dan awalan `+` opsional. Username dan email unik, dengan pengecualian akun yang sedang diedit.

Server menolak parameter tambahan seperti ID pengguna, role, izin, unit hunian, status, dan tanggal pembuatan. Mutasi memakai POST, CSRF, serta daftar kolom yang eksplisit. Navbar dan dashboard membaca nama dan username yang terbaru pada permintaan berikutnya.

## Ubah password

Buka **Keamanan akun** atau pilih **Ubah Password** di navbar. Isi password saat ini, password baru, dan konfirmasinya. Syarat password baru adalah minimal 8 karakter, maksimal 72 byte, berbeda dari password lama, dan sama dengan konfirmasi. Tombol Tampilkan dan indikator kekuatan hanya membantu saat mengisi.

Server memverifikasi password saat ini dengan `password_verify()` dan menyimpan password baru menggunakan `password_hash()` dengan `PASSWORD_DEFAULT`. Lima verifikasi password saat ini yang gagal untuk akun yang sama dalam lima menit membatasi percobaan berikutnya dengan HTTP 429. Pembatas memakai penyimpanan sementara dengan penguncian file. Pengujian yang gagal tidak mengakhiri sesi.

Perubahan dan audit tersimpan bersama dalam transaksi. Setelah berhasil, server menghancurkan sesi yang dipakai, menghapus cookie sesi, dan kembali ke halaman login. Cookie pemberitahuan terpisah dan berumur pendek menampilkan pesan satu kali. **Sesi aktif pada perangkat lain belum dicabut** oleh implementasi ini.

## Data dan struktur

- `profil.php` menangani sesi, izin, CSRF, dan rute.
- `modules/profil/data.php` membaca akun, menjalankan mutasi, dan mencatat audit. `modules/profil/view.php` merender profil dan formulir.
- `includes/validasi-akun.php` berbagi aturan dengan CRUD Data Pengguna. `includes/batas-percobaan.php` berbagi mekanisme pembatas dengan login.
- `assets/css/profil.css` dan `assets/js/profil.js` mengatur formulir dan kontrol password. Dropdown navbar memakai layout dan aset dashboard.
- Data berasal dari `users`, `roles`, `unit`, `permissions`, dan `role_permissions` pada `db_tenantcare`. `log_aktivitas` menyimpan perubahan profil, username, email, dan password tanpa menyimpan nilai password atau kontak.

## Pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Profil Administrator, Petugas, Tenant, dan role tambahan | PASS | Semua akun dapat membaca profil sendiri. Informasi unit Tenant sesuai database. |
| Edit nama, username, email, telepon dan navbar | PASS | Perubahan tersimpan dan langsung terlihat di navbar serta dashboard. |
| Validasi identitas | PASS | Username dan email duplikat, format email atau telepon salah, dan parameter sensitif ditolak. |
| Verifikasi password | PASS | Password lama salah, password baru terlalu pendek atau sama dengan lama, dan konfirmasi berbeda ditolak. |
| Password baru dan sesi | PASS | Hash baru tersimpan. Password lama gagal login, password baru berhasil. Cookie dihapus dan pesan login tampil satu kali. |
| Pembatas percobaan | PASS | Percobaan keenam mendapat HTTP 429. Sesi tetap aktif setelah gagal. |
| RBAC, metode, CSRF, dan manipulasi akun | PASS | Role baca saja tidak dapat mengubah data. GET, token salah, dan ID akun di URL ditolak. |
| Audit | PASS | Empat aktivitas profil tercatat tanpa kredensial atau kontak. |
| Dropdown, tampil/sembunyi, dan indikator kekuatan | PASS | Logika JavaScript diuji secara terpisah, termasuk klik luar, Escape, pengembalian fokus, dan perubahan indikator. |
| Pemeriksaan visual interaktif desktop dan ponsel | NOT TESTED | Halaman dan rute diperiksa melalui HTTP, perilaku JavaScript diuji tanpa browser. |
| Pemeriksaan regresi terbatas | PASS | Autentikasi dan CRUD pengguna diuji. Dashboard, Unit, Kategori, Pengaduan, RBAC, Laporan, dan Log Aktivitas dapat dibuka. |

Pengujian perubahan memakai akun tambahan. Password akun demo tidak diubah dan data akun tambahan dibersihkan setelah pengujian.

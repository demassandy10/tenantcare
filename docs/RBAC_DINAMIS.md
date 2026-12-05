# RBAC Dinamis TenantCare

## Cara menggunakan

Jalankan Apache dan MySQL di XAMPP, lalu masuk di `http://localhost/tenantcare/` sebagai Administrator.

1. Buka **Manajemen Role** di sidebar. Tambahkan nama role dan deskripsi opsional.
2. Pilih **Atur Hak Akses** pada baris role atau buka **Hak Akses** dan pilih role. Gunakan pencarian, pilihan per modul, atau pilihan massal untuk checkbox yang dapat diubah, lalu simpan.
3. Buka **Data Pengguna** untuk memberikan role kepada akun yang akan memakainya. Perubahan role atau izin berlaku pada permintaan berikutnya.

## Role dan permission

Role mengelompokkan izin untuk akun. Permission adalah kode yang diperiksa server pada fitur atau tindakan. `users.id_role` merujuk ke `roles`. `role_permissions` menghubungkan role dan `permissions` melalui primary key gabungan `id_role` dan `id_permission`. Daftar izin diambil dari database. [Matriks lengkap 29 permission](DATABASE.md#role-dan-permission)

| Kelompok | Permission |
| --- | --- |
| Dashboard | `dashboard.view` |
| Data Pengguna | `users.create`, `users.read`, `users.update`, `users.delete` |
| Data Unit Hunian | `unit.create`, `unit.read`, `unit.update`, `unit.delete` |
| Kategori Pengaduan | `kategori.create`, `kategori.read`, `kategori.update`, `kategori.delete` |
| Data Pengaduan | `pengaduan.create`, `pengaduan.read`, `pengaduan.update`, `pengaduan.delete`, `pengaduan.view_all`, `pengaduan.view_own`, `pengaduan.view_assigned` |
| Penanganan Pengaduan | `pengaduan.assign`, `pengaduan.update_status` |
| Tanggapan | `tanggapan.create`, `tanggapan.read` |
| Manajemen Role dan Hak Akses | `roles.manage`, `permissions.manage` |
| Laporan, Log Aktivitas, dan Profil | `laporan.view`, `log.view`, `profil.update` |

## Pengelolaan dan perlindungan

- `roles.manage` memberi akses untuk mencari, menambah, melihat, mengedit, dan menghapus role. Nama wajib, unik, dan maksimal 50 karakter. Deskripsi opsional maksimal 255 karakter. Role baru mulai tanpa izin. Daftar dan detail menunjukkan jumlah akun. Identitas akun dalam detail membutuhkan `users.read`.
- Administrator, Petugas, dan Tenant dilindungi dari hapus dan penggantian nama. Deskripsinya dapat diedit. Role tambahan dapat dihapus jika tidak digunakan dan seluruh izinnya berada dalam kewenangan pelaku. MariaDB menghapus pasangan role-permission terkait dalam transaksi.
- `permissions.manage` memberi akses ke matriks. Server memvalidasi ID role, ID permission, token CSRF, dan versi pilihan. Transaksi menambah serta mencabut pasangan yang berubah. Pilihan terkunci dipertahankan. Nama dan kode izin tetap berasal dari katalog database.
- Hak akses role akun sendiri tidak dapat diubah. Izin inti Administrator yang terkunci adalah `dashboard.view`, `roles.manage`, dan `permissions.manage`. CRUD pengguna tetap menjaga Administrator aktif terakhir dan menolak perubahan role akun sendiri.
- Hak yang diberikan melalui matriks harus dimiliki pelaku. Penetapan role tambahan pada akun juga memerlukan seluruh izin role tersebut. Untuk penetapan role operasional bawaan, izin baca seluruh pengaduan mencakup cakupan baca Tenant dan Petugas yang relevan. Aturan unit Tenant, penugasan Petugas, dan status pengaduan tetap diperiksa secara terpisah.
- Dashboard dan sidebar membaca izin setiap permintaan. Role tambahan dengan `dashboard.view` melihat ringkasan sesuai cakupan dan daftar izinnya. Jika izin dashboard tidak tersedia, halaman 403 tetap menyediakan tombol Keluar.
- Audit tersimpan di `log_aktivitas` dengan pelaku, role, kode izin yang berubah, dan waktu. Perubahan role akun dicatat melalui Data Pengguna.

## File

`roles.php` mengatur rute dan otorisasi. `modules/roles/data.php` menangani transaksi dan audit. `modules/roles/view.php` merender CRUD serta matriks. `assets/css/rbac.css` dan `assets/js/rbac.js` mengatur tampilan dan interaksi matriks. Layout, sidebar, autentikasi, dan konfirmasi hapus memakai komponen bersama. Skema dan pemetaan izin bawaan tetap sama.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| CRUD role | PASS | Daftar, buat, detail, edit, hapus, nama duplikat, role bawaan, dan role terpakai diperiksa. |
| Matriks dan validasi | PASS | Tambah/cabut izin, ID salah atau ganda, CSRF, dan manipulasi checkbox terlindungi ditolak. |
| Perlindungan Administrator dan eskalasi | PASS | Role sendiri tidak bisa diubah. Operator terbatas tidak bisa memberi izin di luar kewenangannya. Izin bawaan tetap utuh. |
| Data Pengguna, dashboard, dan sidebar | PASS | Role tambahan dapat dipilih dan dipakai login. Role terhapus hilang dari pilihan. Dashboard dan menu mengikuti izin. |
| Audit | PASS | Mutasi role, perubahan izin, dan perubahan role pengguna tercatat. |
| Regresi empat CRUD dan penanganan | PASS | Operasi CRUD dan alur pengaduan diuji ulang menggunakan MariaDB XAMPP. |
| Pemeriksaan visual desktop dan ponsel | NOT TESTED | Pengujian menggunakan HTTP dan database. |

**End-to-end — PASS.** Administrator membuat role Supervisor dengan `dashboard.view`, `pengaduan.read`, `pengaduan.view_all`, dan `tanggapan.read`, lalu membuat akun Supervisor. Supervisor dapat melihat dashboard dan pengaduan. Edit, hapus, Data Pengguna, serta pengelolaan RBAC mendapat HTTP 403. Setelah Administrator mencabut `pengaduan.view_all` dari sesi terpisah, tautan dan akses hilang pada permintaan berikutnya. Pemberian kembali izin memulihkan akses pada sesi Supervisor yang sama. Akun serta role uji dibersihkan setelah pengujian.

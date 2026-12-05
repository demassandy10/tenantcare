# Manajemen Pengguna TenantCare

## Cara menggunakan

1. Nyalakan Apache dan MySQL di XAMPP.
2. Buka `http://localhost/tenantcare/` dan masuk dengan akun Administrator.
3. Pilih **Data Pengguna** di sidebar atau buka `http://localhost/tenantcare/users.php`.
4. Gunakan **Tambah Pengguna**, **Detail**, **Edit**, atau **Hapus** sesuai kebutuhan. Pencarian menerima nama, username, atau email. Filter role dan status dapat digabungkan. Daftar menampilkan hingga 10 akun per halaman.

## Operasi dan izin

| Operasi | Izin | Perilaku |
| --- | --- | --- |
| Create | `users.create` | Menambah akun, menyimpan hash kata sandi, dan mencatat aktivitas. |
| Read | `users.read` | Melihat statistik, daftar, dan detail, termasuk unit dan waktu perubahan. Kata sandi tidak dimuat ke halaman daftar atau detail. |
| Update | `users.update` | Mengubah profil, role, unit, atau status. Kata sandi lama dipertahankan jika isian kata sandi kosong. |
| Delete | `users.delete` | Menghapus permanen akun tanpa relasi setelah konfirmasi. Penghapusan memakai POST dan CSRF. |

Keempat izin awal dimiliki Administrator. Server memeriksa izin pada setiap rute. Akun dengan izin pengelolaan terbatas hanya dapat memberikan dan mengelola role yang seluruh izinnya tercakup oleh kewenangan pelaku. Akses baca semua pengaduan mencakup akses baca milik sendiri dan akses tugas. Perlindungan ini juga berlaku untuk penggantian kata sandi akun dengan role lebih tinggi.

## Validasi dan riwayat

- Nama lengkap wajib diisi. Username unik dan hanya menerima huruf, angka, titik, garis bawah, dan tanda hubung. Email harus valid dan unik. Nomor HP opsional dengan 8–15 digit serta awalan `+` opsional.
- Role dan unit diperiksa di database. Tenant wajib punya unit. Untuk role lain, aplikasi menyimpan unit sebagai NULL. Status hanya menerima Aktif atau Nonaktif.
- Kata sandi minimal 8 karakter dan maksimal 72 byte. Konfirmasi harus sama. Kata sandi disimpan dengan `password_hash()`.
- Perubahan role diperiksa terhadap relasi pelapor dan penugasan. Penghapusan akun sendiri, penghapusan atau penurunan role Administrator aktif terakhir, dan penghapusan akun dengan riwayat pengaduan, tanggapan, atau log ditolak. Akun berelasi dapat dinonaktifkan.
- Penambahan, perubahan data, perubahan role, perubahan status, perubahan kata sandi, dan penghapusan dicatat di `log_aktivitas`. Log mencatat pelaku, target, jenis tindakan, dan waktu. Perubahan data dan pencatatan log berada dalam transaksi yang sama.

## Struktur dan sumber data

- `users.php` menangani rute, sesi, izin, CSRF, notifikasi, dan validasi ID.
- `modules/users/data.php` menangani kueri, aturan bisnis, transaksi, dan audit.
- `modules/users/view.php` merender daftar, detail, formulir, dan konfirmasi.
- `assets/css/users.css` mengatur tampilan. `assets/js/users.js` mengatur pemilihan unit Tenant. Dialog hapus memakai `assets/js/konfirmasi-hapus.js` bersama Data Unit Hunian.

Modul menggunakan `users`, `roles`, `role_permissions`, `permissions`, `unit`, `pengaduan`, `tanggapan`, dan `log_aktivitas` pada `db_tenantcare`. Tidak diperlukan perubahan skema.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Daftar dan detail | PASS | Data dibaca langsung dari MariaDB. Hash tidak tampil. |
| Tambah Administrator, Petugas, Tenant | PASS | Akun tersimpan dan unit mengikuti role. |
| Username atau email duplikat, konfirmasi berbeda, Tenant tanpa unit | PASS | Ditolak dengan HTTP 422. |
| Edit data, role, status, dan kata sandi | PASS | Perubahan tersimpan. Kata sandi kosong mempertahankan hash lama. |
| Login akun baru dan penonaktifan | PASS | Kata sandi baru diterima. Setelah dinonaktifkan, login dan sesi aktif ditolak. |
| Ubah role akun berelasi | PASS | Fungsi mutasi menolak perubahan role yang bertentangan dengan pengaduan. |
| Hapus permanen akun tanpa relasi | PASS | Akun uji hilang dari tabel setelah POST. |
| Hapus diri, akun dengan pengaduan, atau akun dengan aktivitas | PASS | Server menolak dan menampilkan pemberitahuan. |
| Hapus atau ubah status Administrator aktif terakhir | PASS | Uji fungsi pelindung di MariaDB dalam transaksi yang dibatalkan. |
| Pencarian, filter, dan paginasi | PASS | Nama, username, email, role, dan status dapat dicari. Dua halaman uji memuat 10 dan 2 akun. |
| Akses langsung Petugas dan Tenant | PASS | Rute dan tindakan yang diperiksa mengembalikan HTTP 403. |
| Pemberian atau pengelolaan role melampaui kewenangan | PASS | Ditolak oleh fungsi mutasi walaupun operator memiliki izin create dan update. |
| CSRF tidak valid, hapus lewat GET, ID tidak valid | PASS | Ditolak dengan HTTP 403, 405, dan 404. |
| Log aktivitas | PASS | Keenam jenis tindakan tercatat. Kata sandi dan hash tidak ditemukan dalam log pengujian. |
| Perilaku unit Tenant dan modal konfirmasi | PASS | Fungsi JavaScript diuji tanpa browser. Halaman konfirmasi juga diuji melalui HTTP. |
| Pemeriksaan visual desktop dan ponsel | NOT TESTED | Tidak dilakukan di browser. |

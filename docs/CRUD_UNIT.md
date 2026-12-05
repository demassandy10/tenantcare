# Data Unit Hunian TenantCare

## Cara menggunakan

Nyalakan Apache dan MySQL di XAMPP, masuk dengan akun Administrator, lalu pilih **Data Unit Hunian** di sidebar atau buka `http://localhost/tenantcare/unit.php`. Cari berdasarkan nomor unit, gunakan filter blok, lantai, atau status hunian, kemudian pilih tindakan yang tersedia. Daftar menampilkan maksimal 10 unit per halaman. Kartu statistik mencakup seluruh unit.

## Operasi dan izin

| Operasi | Izin | Perilaku |
| --- | --- | --- |
| Create | `unit.create` | Menambah unit dan mencatat aktivitas. |
| Read | `unit.read` | Menampilkan daftar dan detail seperti status hunian, jumlah penghuni aktif, dan waktu perubahan. |
| Update | `unit.update` | Mengubah nomor, blok, lantai, dan keterangan dengan ID tetap. |
| Delete | `unit.delete` | Menghapus permanen unit tanpa relasi setelah konfirmasi POST dan CSRF. |

Keempat izin dimiliki Administrator pada konfigurasi awal. Setiap rute memeriksa izin pada sisi server. Identitas penghuni hanya ditampilkan dengan `users.read`. Ringkasan pengaduan memerlukan `pengaduan.read` dan cakupan baca yang sesuai. Kuantitasnya dibatasi oleh unit dan, untuk izin terbatas, kepemilikan atau penugasan akun aktif.

## Validasi dan relasi

- Nomor unit wajib, unik sesuai kolasi database, dan maksimal 20 karakter. Blok wajib dan maksimal 30 karakter. Lantai wajib berupa bilangan bulat dalam rentang SMALLINT, dari -32768 sampai 32767.
- Keterangan opsional dan maksimal 255 karakter. Aplikasi memangkas spasi di awal dan akhir input. Validasi berjalan di server.
- Unit berstatus **Berpenghuni** jika memiliki minimal satu akun Tenant aktif. Akun nonaktif tidak dihitung tetapi tetap melindungi unit dari penghapusan. Status hunian dihitung dari `users` dan `roles` saat halaman dibuka.
- Data Pengguna membaca pilihan unit langsung dari `unit`. Unit baru tersedia segera, perubahan nomor tampil pada akun yang terhubung, dan unit terhapus hilang dari pilihan. Administrator dan Petugas tetap dapat dibuat tanpa unit.
- Relasi `users.id_unit` dan `pengaduan.id_unit` memakai ID unit. Edit mempertahankan ID. Unit dengan akun pengguna atau riwayat pengaduan ditolak saat dihapus. Kesalahan foreign key ditampilkan sebagai pesan umum yang menjelaskan relasinya.
- Tambah, edit, dan hapus menulis pelaku, modul, ID unit, nomor unit, dan aktivitas ke `log_aktivitas` dalam transaksi yang sama dengan mutasi. Waktu dicatat oleh database.

## Struktur file

- `unit.php` menangani rute, sesi, izin, CSRF, validasi ID, dan notifikasi.
- `modules/unit/data.php` menangani kueri, validasi, mutasi, dan audit.
- `modules/unit/view.php` merender tabel, detail, dan formulir.
- Layout bersama, CSS manajemen, dan `assets/js/konfirmasi-hapus.js` dipakai oleh Data Unit Hunian dan Data Pengguna.

Modul memakai `unit`, `users`, `roles`, `role_permissions`, `permissions`, `pengaduan`, dan `log_aktivitas` dalam `db_tenantcare`. Skema database tidak memerlukan perubahan.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Daftar, detail, dan statistik | PASS | Pada data demo terverifikasi 5 unit, 3 berpenghuni, 2 kosong, dan 3 Tenant aktif. |
| Tambah unit dan validasi input | PASS | Unit tersimpan. Duplikat, nomor atau blok kosong, lantai pecahan, dan lantai di luar rentang ditolak. |
| Edit dan integrasi Data Pengguna | PASS | Spasi dipangkas, nomor baru tampil di Data Pengguna, dan ID serta relasi pengguna dan pengaduan tetap. |
| Hapus unit tanpa relasi | PASS | Akun Administrator dapat menghapus unit lewat POST. Unit terhapus hilang dari pilihan pada Data Pengguna. |
| Hapus unit terkait pengguna atau pengaduan | PASS | Ditolak dengan pesan yang sesuai. Penolakan juga berlaku untuk akun nonaktif yang masih terhubung. |
| Pencarian, filter, dan paginasi | PASS | Pencarian nomor, filter blok, lantai dan hunian, serta halaman berisi 10 dan 2 unit uji terverifikasi. |
| Pembatasan izin | PASS | Akses Petugas dan Tenant mendapat HTTP 403. Role uji terbatas tidak melihat identitas penghuni. Ringkasan pengaduan mengikuti cakupan penugasan. |
| CSRF, metode, dan ID | PASS | Token salah, hapus lewat GET, serta ID berbentuk array ditolak. |
| Log aktivitas | PASS | Ketiga jenis mutasi tercatat di MariaDB. |
| Modal dan halaman konfirmasi | PASS | Fungsi modal bersama diuji tanpa browser. Halaman konfirmasi diuji melalui HTTP. |
| Pemeriksaan visual desktop dan ponsel | NOT TESTED | Belum diuji di browser. |

Data pengujian tambahan dibersihkan setelah pemeriksaan. Unit, akun demo, dan pengaduan yang sudah ada tetap tersedia.

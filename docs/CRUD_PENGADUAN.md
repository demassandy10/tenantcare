# CRUD Pengaduan TenantCare

## Cara menggunakan

Nyalakan Apache dan MySQL di XAMPP, lalu masuk melalui `http://localhost/tenantcare/`. Ketiga daftar memakai `http://localhost/tenantcare/pengaduan.php` dengan cakupan berbeda. Tenant memilih **Buat Pengaduan** atau membuka `pengaduan.php?aksi=create`, mengisi kategori, judul, deskripsi dan prioritas, lalu kembali ke **Pengaduan Saya** setelah menyimpan.

| Role bawaan | Daftar dan detail | Tindakan |
| --- | --- | --- |
| Administrator | Data Pengaduan mencakup seluruh pengaduan. | Edit atau hapus pengaduan yang memenuhi syarat. |
| Tenant | Pengaduan Saya mencakup pengaduan milik akun sendiri. | Buat pengaduan jika memiliki unit yang valid. Edit atau hapus pengaduan sendiri yang memenuhi syarat. |
| Petugas | Tugas Pengaduan mencakup penugasan untuk akun petugas itu. | Lihat daftar dan detail. |

Izin tindakan memakai `pengaduan.create`, `pengaduan.read`, `pengaduan.update`, dan `pengaduan.delete`. Cakupan baca memakai `pengaduan.view_all`, `pengaduan.view_own`, atau `pengaduan.view_assigned`. Daftar, detail, dan mutasi memeriksa izin pada server. Tanggapan yang tersimpan ditampilkan dengan `tanggapan.read` dan cakupan pengaduan yang sesuai.

## Validasi dan penyimpanan

- Identitas dan unit pengajuan diambil dari akun Tenant aktif. Keduanya tidak dapat diisi lewat formulir. Kategori berasal dari database. Judul wajib diisi sampai 150 karakter, deskripsi wajib diisi sampai 65.535 byte, dan prioritas harus Rendah, Sedang, atau Tinggi.
- Pengaduan baru berstatus Menunggu, dengan petugas dan tanggal selesai kosong. Tanggal berasal dari server dengan zona waktu Asia/Jakarta (WIB). Kode memakai format `PGD-YYYYMMDD-XXXXXXXXXXXX`. Akhiran heksadesimal acak membedakan pengajuan, sedangkan indeks unik dan pengulangan saat bentrok menjaga keunikan di database.
- Kategori, judul, deskripsi, dan prioritas dapat diubah ketika pengaduan masih Menunggu, belum ditugaskan, serta belum memiliki tanggapan atau tanggal selesai. Penghapusan permanen memakai syarat yang sama, konfirmasi, POST, dan CSRF.
- Saat edit atau hapus, transaksi mengunci baris pengaduan dan memeriksa ulang kondisi serta tanggapan. Kode, pelapor, unit, status, dan waktu pengajuan asli dipertahankan saat edit.
- Mutasi dan log aktivitas disimpan dalam transaksi yang sama. Log menyimpan akun pelaku, jenis tindakan, modul, kode, dan waktu. Deskripsi pengaduan tidak disalin ke log.

## Struktur dan integrasi

- `pengaduan.php` mengatur rute, autentikasi, izin, CSRF, dan notifikasi.
- `modules/pengaduan/data.php` berisi query, validasi, transaksi, dan audit.
- `modules/pengaduan/view.php` merender daftar, detail, formulir, indikator status, dan konfirmasi melalui layout bersama.
- `pengaduan` terhubung ke `users` sebagai pelapor dan petugas, ke `unit` dan `kategori`, serta ke `tanggapan`. `log_aktivitas` mencatat tindakan pelaku.

Dashboard, detail unit, dan statistik kategori membaca langsung dari `db_tenantcare`. Pengajuan dan penghapusan memengaruhi statistik serta daftar terbaru pada permintaan berikutnya. Penugasan, tanggapan, dan perubahan status tersedia melalui [alur penanganan Tahap 9](PENANGANAN_PENGADUAN.md).

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Create Tenant dan kode serentak | PASS | Dua sesi mengirim bersama dan mendapat kode berbeda. Status, unit, kategori, dan waktu WIB sesuai. |
| Validasi Create | PASS | Judul atau deskripsi kosong, kategori tidak valid, dan akun tanpa unit ditolak. |
| Daftar dan detail berdasarkan cakupan | PASS | Administrator melihat semua. Dua Tenant dan dua Petugas terverifikasi. Petugas tanpa tugas melihat pesan kosong. |
| Detail, tanggapan, dan escaping | PASS | Status aktif ditandai, tanggapan yang tersimpan tersedia, dan markup deskripsi di-escape. |
| Edit dan hapus pengaduan yang memenuhi syarat | PASS | Tenant dan Administrator berhasil. Penghapusan diverifikasi langsung di MariaDB. |
| Perlindungan pengaduan yang sudah ditangani | PASS | Pengaduan selesai, penugasan, dan tanggapan yang sudah tersimpan terlindungi. |
| Akses URL dan manipulasi field | PASS | URL pengaduan akun lain mendapat 403. Field pelapor, unit, status, petugas dan tanggal yang disisipkan ditolak. |
| CSRF dan metode hapus | PASS | Token salah mendapat 403. GET hapus mendapat 405. |
| Pencarian, filter, dan paginasi | PASS | Pencarian dan filter gabungan kategori, status, prioritas, serta tanggal diuji. Hasil paginasi memuat 10 dan 1 baris. |
| Integrasi statistik dan audit | PASS | Statistik Administrator dan Tenant berubah. Ringkasan unit dan kategori tampil, serta ketiga jenis log tercatat. |
| Regresi tiga CRUD terdahulu | PASS | Data Pengguna, Data Unit Hunian dan Kategori Pengaduan diuji ulang dengan Apache XAMPP dan MariaDB. |
| Visual desktop dan ponsel | NOT TESTED | Pemeriksaan dilakukan melalui HTTP, tanpa pengujian visual browser. |

Pengujian memakai data tambahan yang dibersihkan setelah pemeriksaan. Data demo tetap tersedia.

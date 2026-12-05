# Penanganan Pengaduan TenantCare

## Cara menggunakan

1. Jalankan Apache dan MySQL di XAMPP, lalu buka `http://localhost/tenantcare/`.
2. Tenant mengajukan pengaduan dari **Buat Pengaduan** dan membuka detail melalui **Pengaduan Saya**.
3. Administrator membuka **Data Pengaduan** dan memilih **Tugaskan Petugas**, **Ganti Petugas**, atau **Tolak Pengaduan** pada detail sesuai status. Pilihan penugasan hanya memuat Petugas aktif dan jumlah tugas aktifnya.
4. Petugas membuka **Tugas Pengaduan**, memulai penanganan, memberi tanggapan selama Diproses, lalu menyelesaikan dengan tanggapan akhir. Tugas aktif diurutkan berdasarkan prioritas tertinggi, lalu waktu pengajuan terlama.
5. Tenant membuka kembali pengaduannya untuk melihat petugas, status, tanggapan, waktu selesai, atau alasan penolakan. **Riwayat Penanganan** di sidebar Petugas berisi penugasan mereka yang berstatus Selesai dan Ditolak.

## Izin dan alur status

Setiap tindakan memerlukan `pengaduan.read` dan izin di bawah.

| Tindakan | Izin dan cakupan | Aturan |
| --- | --- | --- |
| Tugaskan | `pengaduan.assign` dan `pengaduan.view_all` | Menunggu dan belum memiliki petugas. Status tetap Menunggu. |
| Ganti | `pengaduan.assign` dan `pengaduan.view_all` | Menunggu atau Diproses dan sudah ditugaskan. Alasan wajib, status dan tanggapan dipertahankan. |
| Mulai | `pengaduan.update_status` dan `pengaduan.view_assigned` | Petugas yang ditugaskan mengubah Menunggu menjadi Diproses. |
| Tanggapi | `tanggapan.create` dan `pengaduan.view_assigned` | Petugas yang ditugaskan dapat menambah tanggapan pada status Diproses. |
| Selesaikan | `pengaduan.update_status`, `tanggapan.create`, dan `pengaduan.view_assigned` | Petugas yang ditugaskan mengubah Diproses menjadi Selesai dengan tanggapan akhir. Waktu selesai dicatat dalam WIB. |
| Tolak | `pengaduan.update_status`, `tanggapan.create`, dan `pengaduan.view_all` | Menunggu atau Diproses menjadi Ditolak. Alasan tersimpan sebagai tanggapan Administrator. |
| Baca tanggapan | `tanggapan.read` dan cakupan pengaduan | Tenant hanya melihat miliknya, Petugas hanya melihat penugasan aktif atas akunnya, dan Administrator melihat semua. |

Selesai dan Ditolak adalah status akhir. Hak akses Petugas lama berakhir saat tugas dialihkan. Izin bawaan mencukupi sehingga pemetaan RBAC dan skema database tetap sama.

## Data dan struktur

`pengaduan.id_petugas` menghubungkan penugasan ke `users`. `tanggapan` menghubungkan isi ke pengaduan dan akun penulis. Timeline mengurutkan tanggapan berdasarkan waktu database dan ID, serta menampilkan role penulis saat ini. Waktu tahapan status tidak direka. `log_aktivitas` menyimpan pelaku, aktivitas, kode, rincian, dan waktu. Penggantian mencatat petugas lama, petugas baru, dan alasannya.

Mutasi memerlukan POST, CSRF, dan token formulir sekali pakai yang terikat ke aksi, pengaduan, status, dan penugasan saat formulir ditampilkan. Transaksi mengunci baris pengaduan dan memeriksa ulang cakupan, status, serta penugasan. Tanggapan, perubahan status, dan audit dilakukan dalam transaksi yang sama. Dashboard memakai query yang sudah ada sehingga data diperbarui saat halaman dimuat ulang.

- `pengaduan.php` menangani rute, izin, dan respons formulir.
- `modules/pengaduan/penanganan.php` menangani kebijakan tindakan, token, pilihan petugas, transaksi, dan audit.
- `modules/pengaduan/data.php` memuat tugas, riwayat, dan tanggapan dari MariaDB.
- `modules/pengaduan/view.php` merender daftar, tindakan, dan timeline.
- `assets/js/penanganan.js` membuka modal penolakan. Formulir cadangan tetap tersedia melalui panel yang dapat dibuka.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Penugasan Administrator | PASS | Petugas aktif bisa dipilih. Akun nonaktif ditolak, status tetap Menunggu, dan tugas tampil di dashboard. |
| Penggantian petugas | PASS | Alasan wajib. Status dan tanggapan dipertahankan. Petugas lama kehilangan akses, termasuk saat mengirim formulir yang dibuka sebelum penggantian. |
| Petugas mulai, menanggapi, dan menyelesaikan | PASS | Status berubah ke Diproses dan Selesai. Tanggapan akhir wajib dan waktu selesai WIB tersimpan. |
| Pengajuan langsung Menunggu ke Selesai | PASS | Token tindakan yang salah ditolak dan aksi selesai tidak tersedia pada Menunggu. |
| Penolakan dari Menunggu dan Diproses | PASS | Alasan penolakan terlihat oleh Tenant, riwayat sebelumnya tetap ada, dan tanggal selesai kosong. |
| Status akhir, akses Tenant dan Petugas | PASS | Aksi lanjutan tidak tersedia pada status akhir. Tenant tidak bisa mengubah status atau menghapus pengaduan yang telah ditugaskan. Petugas tidak dapat menangani tugas yang telah dialihkan. |
| Riwayat dan dashboard | PASS | Riwayat final sesuai penugasan saat ini. Timeline berurutan dan total dashboard ketiga role cocok dengan query MariaDB. |
| CSRF, formulir ulang, dan formulir kedaluwarsa | PASS | CSRF salah, pengiriman ulang token yang sama, dan formulir lama setelah pengalihan ditolak. |
| Audit | PASS | Tujuh jenis aktivitas tercatat. Log penggantian memuat petugas lama, baru, dan alasan. |
| Regresi empat CRUD | PASS | Pengguna, Unit Hunian, Kategori, dan Pengaduan diuji ulang di Apache XAMPP dan MariaDB. |
| Tampilan visual desktop dan ponsel | NOT TESTED | Pemeriksaan dilakukan melalui HTTP. |

**End-to-end — PASS.** Tenant login, membuat pengaduan, dan logout. Administrator login, menugaskan Petugas, dan logout. Petugas login, mulai menangani, mengirim tanggapan, menyelesaikan, lalu logout. Tenant login lagi dan melihat status Selesai, tanggapan akhir, serta tanggal penyelesaian. Pengujian memakai data tambahan yang dibersihkan setelah pemeriksaan.

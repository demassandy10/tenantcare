# Log Aktivitas TenantCare

Buka **Log Aktivitas** di sidebar atau `http://localhost/tenantcare/aktivitas.php`. Halaman daftar dan detail memerlukan `log.view`. Cari nama atau deskripsi, atau filter pengguna, modul, jenis aktivitas, dan tanggal. Urutan terbaru memakai waktu dan ID log. Tabel menampilkan 20 aktivitas per halaman. Statistik total, hari ini, bulan ini, dan jumlah pelaku yang tercatat memakai seluruh log. Waktu tampil dalam WIB.

## Struktur dan perlindungan

| Kolom | Keterangan |
| --- | --- |
| `id_log` | Primary key |
| `id_user` | Foreign key ke pengguna, dapat kosong |
| `aktivitas` | Jenis tindakan |
| `modul` | Area aplikasi |
| `deskripsi` | Rincian yang dicatat tindakan |
| `created_at` | Waktu pencatatan |

`LEFT JOIN` mempertahankan tampilan log ketika akun sudah tidak tersedia. Nama role yang terlihat adalah role saat ini. Halaman dan detail bersifat baca saja. Aplikasi menampilkan data dengan escaping dan menggunakan query berparameter. Password, hash, ID sesi, atau token CSRF tidak disalin ke log.

Audit meliputi login dan logout, perubahan pengguna/unit/kategori/pengaduan, penugasan dan pengalihan, tanggapan dan status, perubahan role dan permission, ekspor CSV, dan permintaan halaman cetak. Mutasi yang sudah memakai transaksi tetap mencatat audit dalam transaksi yang sama. Membuka daftar laporan atau log tidak menambahkan audit berulang.

`aktivitas.php` memeriksa sesi dan izin. `modules/aktivitas/data.php` membaca data, sedangkan `modules/aktivitas/view.php` menampilkan daftar dan detail memakai layout bersama.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Daftar, pencarian, filter, dan detail | PASS | Nama, deskripsi, pengguna, modul, aktivitas, dan tanggal diperiksa melalui HTTP. |
| Pagination | PASS | Halaman pertama dan kedua masing-masing memuat 20 aktivitas. |
| Read-only | PASS | POST ditolak dan rute hapus tidak tersedia. |
| RBAC dinamis | PASS | Akses tanpa `log.view` ditolak. Pemberian izin berlaku pada sesi yang sama. |
| Audit laporan | PASS | Export dan permintaan halaman cetak tercatat. Halaman biasa tidak membuat log laporan baru. |
| Regresi fitur sebelumnya | PASS | Autentikasi ketiga role, CRUD pengguna, unit, kategori, pengaduan dan role, akses matriks RBAC, serta alur penanganan diuji ulang di XAMPP. |
| Pemeriksaan visual desktop dan ponsel | NOT TESTED | Pemeriksaan dilakukan melalui HTTP. |

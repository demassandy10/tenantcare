# Kategori Pengaduan TenantCare

## Cara menggunakan

Nyalakan Apache dan MySQL di XAMPP, masuk sebagai Administrator, lalu pilih **Kategori Pengaduan** di sidebar atau buka `http://localhost/tenantcare/kategori.php`. Cari kategori berdasarkan nama. Daftar menampilkan paling banyak 10 kategori per halaman.

| Operasi | Izin | Perilaku |
| --- | --- | --- |
| Create | `kategori.create` | Menambahkan nama dan deskripsi opsional. |
| Read | `kategori.read` | Melihat kategori, deskripsi, serta waktu dibuat dan diperbarui. |
| Update | `kategori.update` | Mengubah nama dan deskripsi sambil mempertahankan ID kategori. |
| Delete | `kategori.delete` | Menghapus permanen kategori tanpa relasi lewat konfirmasi POST dengan CSRF. |

Keempat izin dimiliki Administrator pada konfigurasi awal. Server memeriksa izin setiap rute. Jumlah pengaduan dan statistik penggunaan memerlukan `pengaduan.read` serta cakupan pengaduan yang sesuai. Statistik role dengan cakupan terbatas hanya menghitung pengaduan yang dapat dilihat akun tersebut.

## Validasi, audit, dan integrasi

- Nama kategori wajib diisi, maksimal 80 karakter, dan unik tanpa membedakan huruf besar dan kecil. Aplikasi memangkas spasi pada awal dan akhir input. Deskripsi opsional maksimal 255 karakter.
- Keunikan dijaga oleh indeks unik dengan kolasi `utf8mb4_unicode_ci`. Foreign key melindungi kategori yang masih dirujuk oleh `pengaduan.id_kategori`. Mutasi kategori dan penulisan log berlangsung dalam transaksi yang sama.
- Pengaduan yang merujuk ke kategori tetap terhubung ketika nama kategori berubah. Dashboard membaca nama terbaru melalui relasi dengan tabel kategori.
- Fungsi `opsiKategoriPengaduan()` disiapkan untuk formulir pengaduan pada tahap berikutnya. Fungsi ini membaca kategori terkini dari database dengan izin `pengaduan.create`. Halaman pengelolaan tetap memerlukan `kategori.read` atau izin tindakan terkait.

## Struktur file

- `kategori.php` menangani sesi, rute, CSRF, izin, dan notifikasi.
- `modules/kategori/data.php` menangani query PDO, validasi, mutasi, audit, dan pilihan kategori untuk integrasi berikutnya.
- `modules/kategori/view.php` merender daftar, detail, formulir, dan konfirmasi.
- Layout, CSS manajemen, dan JavaScript modal hapus digunakan bersama Data Pengguna dan Data Unit Hunian.

Data diambil dari `kategori` dan `pengaduan` pada `db_tenantcare`. RBAC memakai tabel pengguna, role, dan permission yang sudah tersedia. Mutasi tercatat di `log_aktivitas`. Skema database tidak memerlukan perubahan.

## Hasil pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Daftar, detail, dan statistik | PASS | 6 kategori, 5 digunakan, 1 belum digunakan. Detail kategori kosong menampilkan pesan. |
| Tambah dan validasi | PASS | Data tersimpan. Nama kosong, lebih dari 80 karakter, dan duplikat beda kapital ditolak. |
| Edit nama dan deskripsi | PASS | Nilai tersimpan dan dua relasi pengaduan uji tetap utuh. |
| Hapus | PASS | Kategori tanpa relasi terhapus permanen. Kategori yang masih digunakan ditolak. |
| Pencarian dan paginasi | PASS | Halaman hasil uji menampilkan 10 kategori dan 1 kategori. |
| RBAC dan cakupan pengaduan | PASS | Petugas dan Tenant tanpa izin mendapat HTTP 403. Role uji tanpa izin pengaduan tidak melihat statistik penggunaan. Ringkasan role dengan akses tugas hanya menghitung penugasannya. |
| CSRF, metode HTTP, dan ID | PASS | Token salah, hapus melalui GET, dan ID berbentuk array ditolak. |
| Escaping markup | PASS | Markup uji keluar sebagai teks yang di-escape di daftar dan detail. |
| Log aktivitas | PASS | Tambah, edit, dan hapus tercatat di MariaDB. |
| Pilihan kategori untuk Tenant | PASS | Uji PHP dengan MariaDB memverifikasi pilihan mengikuti tambah, edit, dan hapus tanpa `kategori.read`. |
| Regresi Data Pengguna dan Data Unit Hunian | PASS | Create, Read, Update, dan Delete dijalankan ulang lewat Apache XAMPP dan MariaDB. |
| Pemeriksaan visual desktop dan ponsel | NOT TESTED | Tampilan belum diperiksa di browser. Halaman konfirmasi diperiksa melalui HTTP. |

Data pengujian tambahan dibersihkan setelah pemeriksaan. Enam kategori awal, enam akun demo, lima unit, dan lima pengaduan tetap tersedia.

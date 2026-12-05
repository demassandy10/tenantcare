# Database TenantCare

`db_tenantcare` menyimpan akun, hak akses, unit apartemen, pengaduan, tanggapan dan log aktivitas. Kesembilan tabel menggunakan InnoDB, `utf8mb4`, dan kolasi `utf8mb4_unicode_ci`.

## Tabel dan kolom

Kolom bertanda PK adalah primary key, FK adalah foreign key, dan UQ adalah unique constraint. Kolom bertanda NULL bersifat opsional.

### `roles`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_role` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `nama_role` | `VARCHAR(50)` | UQ, Wajib |
| `deskripsi` | `VARCHAR(255)` | NULL |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP`, diperbarui otomatis |

### `permissions`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_permission` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `kode_permission` | `VARCHAR(80)` | UQ, Wajib |
| `nama_permission` | `VARCHAR(100)` | Wajib |
| `modul` | `VARCHAR(50)` | Wajib |
| `deskripsi` | `VARCHAR(255)` | NULL |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |

### `role_permissions`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_role` | `INT UNSIGNED` | PK komposit, FK ke `roles.id_role`, Wajib |
| `id_permission` | `INT UNSIGNED` | PK komposit, FK ke `permissions.id_permission`, Wajib |

### `unit`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_unit` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `nomor_unit` | `VARCHAR(20)` | UQ, Wajib |
| `lantai` | `SMALLINT` | Wajib |
| `blok` | `VARCHAR(30)` | Wajib |
| `keterangan` | `VARCHAR(255)` | NULL |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP`, diperbarui otomatis |

### `users`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_user` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `id_role` | `INT UNSIGNED` | FK ke `roles.id_role`, Wajib |
| `id_unit` | `INT UNSIGNED` | FK ke `unit.id_unit`, NULL |
| `nama_lengkap` | `VARCHAR(100)` | Wajib |
| `username` | `VARCHAR(50)` | UQ, Wajib |
| `email` | `VARCHAR(254)` | UQ, Wajib |
| `password` | `VARCHAR(255)` | Wajib |
| `no_hp` | `VARCHAR(20)` | NULL |
| `status_akun` | `ENUM('Aktif', 'Nonaktif')` | Wajib, default `'Aktif'` |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP`, diperbarui otomatis |

### `kategori`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_kategori` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `nama_kategori` | `VARCHAR(80)` | UQ, Wajib |
| `deskripsi` | `VARCHAR(255)` | NULL |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP`, diperbarui otomatis |

### `pengaduan`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_pengaduan` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `kode_pengaduan` | `VARCHAR(30)` | UQ, Wajib |
| `id_tenant` | `INT UNSIGNED` | FK ke `users.id_user`, Wajib |
| `id_unit` | `INT UNSIGNED` | FK ke `unit.id_unit`, Wajib |
| `id_kategori` | `INT UNSIGNED` | FK ke `kategori.id_kategori`, Wajib |
| `id_petugas` | `INT UNSIGNED` | FK ke `users.id_user`, NULL |
| `judul_pengaduan` | `VARCHAR(150)` | Wajib |
| `deskripsi_pengaduan` | `TEXT` | Wajib |
| `prioritas` | `ENUM('Rendah', 'Sedang', 'Tinggi')` | Wajib, default `'Sedang'` |
| `status` | `ENUM('Menunggu', 'Diproses', 'Selesai', 'Ditolak')` | Wajib, default `'Menunggu'` |
| `tanggal_pengaduan` | `DATETIME` | Wajib, default `CURRENT_TIMESTAMP` |
| `tanggal_selesai` | `DATETIME` | NULL |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP`, diperbarui otomatis |

### `tanggapan`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_tanggapan` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `id_pengaduan` | `INT UNSIGNED` | FK ke `pengaduan.id_pengaduan`, Wajib |
| `id_user` | `INT UNSIGNED` | FK ke `users.id_user`, Wajib |
| `isi_tanggapan` | `TEXT` | Wajib |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP`, diperbarui otomatis |

### `log_aktivitas`

| Kolom | Tipe data | Ketentuan |
| --- | --- | --- |
| `id_log` | `INT UNSIGNED` | PK, Wajib, otomatis |
| `id_user` | `INT UNSIGNED` | FK ke `users.id_user`, NULL |
| `aktivitas` | `VARCHAR(100)` | Wajib |
| `modul` | `VARCHAR(50)` | Wajib |
| `deskripsi` | `TEXT` | NULL |
| `created_at` | `TIMESTAMP` | Wajib, default `CURRENT_TIMESTAMP` |

## Relasi dan aturan penghapusan

| Foreign key | Referensi | ON DELETE |
| --- | --- | --- |
| `role_permissions.id_role` | `roles.id_role` | `CASCADE` |
| `role_permissions.id_permission` | `permissions.id_permission` | `CASCADE` |
| `users.id_role` | `roles.id_role` | `RESTRICT` |
| `users.id_unit` | `unit.id_unit` | `RESTRICT` |
| `pengaduan.id_unit` | `unit.id_unit` | `RESTRICT` |
| `pengaduan.id_kategori` | `kategori.id_kategori` | `RESTRICT` |
| `pengaduan.id_tenant` | `users.id_user` | `RESTRICT` |
| `pengaduan.id_petugas` | `users.id_user` | `RESTRICT` |
| `tanggapan.id_pengaduan` | `pengaduan.id_pengaduan` | `RESTRICT` |
| `tanggapan.id_user` | `users.id_user` | `RESTRICT` |
| `log_aktivitas.id_user` | `users.id_user` | `SET NULL` |

Semua relasi memakai `ON UPDATE RESTRICT` karena ID referensi bersifat tetap. `CASCADE` hanya menghapus pasangan role dan permission. Log tetap tersimpan jika akun yang boleh dihapus sudah dihapus, dengan `id_user` menjadi NULL. Unit, kategori, pengguna, dan pengaduan yang masih dirujuk ditahan oleh foreign key. Akun bersejarah dapat dinonaktifkan melalui `status_akun`. Indeks mendukung daftar pengaduan per tenant, penugasan petugas, penyaringan status, serta urutan waktu untuk tanggapan dan log.

```mermaid
erDiagram
    roles ||--o{ users : peran
    roles ||--o{ role_permissions : memiliki
    permissions ||--o{ role_permissions : diberikan
    unit o|--o{ users : hunian
    unit ||--o{ pengaduan : lokasi
    kategori ||--o{ pengaduan : mengelompokkan
    users ||--o{ pengaduan : melaporkan
    users o|--o{ pengaduan : menangani
    pengaduan ||--o{ tanggapan : menerima
    users ||--o{ tanggapan : menulis
    users o|--o{ log_aktivitas : melakukan
```

## Role dan permission

| Permission | Administrator | Petugas | Tenant |
| --- | --- | --- | --- |
| `dashboard.view` | Ya | Ya | Ya |
| `users.create` | Ya | — | — |
| `users.read` | Ya | — | — |
| `users.update` | Ya | — | — |
| `users.delete` | Ya | — | — |
| `unit.create` | Ya | — | — |
| `unit.read` | Ya | — | — |
| `unit.update` | Ya | — | — |
| `unit.delete` | Ya | — | — |
| `kategori.create` | Ya | — | — |
| `kategori.read` | Ya | — | — |
| `kategori.update` | Ya | — | — |
| `kategori.delete` | Ya | — | — |
| `pengaduan.create` | Ya | — | Ya |
| `pengaduan.read` | Ya | Ya | Ya |
| `pengaduan.update` | Ya | — | Ya |
| `pengaduan.delete` | Ya | — | Ya |
| `pengaduan.view_all` | Ya | — | — |
| `pengaduan.view_own` | — | — | Ya |
| `pengaduan.view_assigned` | — | Ya | — |
| `pengaduan.assign` | Ya | — | — |
| `pengaduan.update_status` | Ya | Ya | — |
| `tanggapan.create` | Ya | Ya | — |
| `tanggapan.read` | Ya | Ya | Ya |
| `roles.manage` | Ya | — | — |
| `permissions.manage` | Ya | — | — |
| `laporan.view` | Ya | — | — |
| `log.view` | Ya | — | — |
| `profil.update` | Ya | Ya | Ya |

`pengaduan.read` mengizinkan tindakan baca. Cakupannya mengikuti `view_all`, `view_assigned`, atau `view_own`. Saat fitur dibuat, server wajib memeriksa kepemilikan atau penugasan untuk semua operasi pengaduan dan tanggapan. Tenant hanya dapat mengubah atau menghapus pengaduannya yang masih berstatus `Menunggu`. Pemeriksaan penghapusan dan perubahan status perlu dilakukan secara atomik agar status dan penugasan tetap konsisten saat ada permintaan bersamaan. Server juga perlu memvalidasi unit tenant, kelayakan petugas yang ditugaskan, serta melindungi akses administrator utama saat izin dikelola.

Pengguna, unit, kategori, dan pengaduan mendukung empat operasi CRUD dengan batasan relasi tersebut. Pengaduan `Menunggu` tanpa tanggapan dapat dihapus selama pemeriksaan izin dan status terpenuhi.

## Akun demo

| Role | Username | Password |
| --- | --- | --- |
| Administrator | `admin` | `Admin123!` |
| Petugas | `petugas` | `Petugas123!` |
| Petugas | `petugas2` | `Petugas234!` |
| Tenant | `tenant` | `Tenant123!` |
| Tenant | `tenant2` | `Tenant234!` |
| Tenant | `tenant3` | `Tenant345!` |

Semua akun di atas khusus pengembangan dan pengujian. Database menyimpan hasil `password_hash()`. Siapkan akun administrator produksi dengan kredensial berbeda dan jangan pasang akun demo di produksi.

## Impor melalui phpMyAdmin

1. Jalankan Apache dan MySQL dari XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin/` dan pilih tab **Import** dari halaman utama phpMyAdmin.
3. Pilih `database/tenantcare.sql`, gunakan format SQL dan encoding UTF-8, lalu jalankan impor.
4. Buka `db_tenantcare` dan periksa bahwa sembilan tabel tampil.

Gunakan skrip ini sekali pada instalasi baru atau database kosong. Jika sembilan tabel sudah tersedia, database sudah diinisialisasi. Untuk akun hosting tanpa izin membuat database, buat atau pilih database kosong dari panel hosting, sesuaikan nama di pengaturan koneksi, dan impor salinan SQL setelah menghapus perintah `CREATE DATABASE` dan `USE` dari salinan tersebut.

## Koneksi PDO

`config/database.php` menyediakan fungsi `koneksiDatabase()`. Default lokal di `config/database.example.php` adalah `localhost:3306`, database `db_tenantcare`, dan pengguna `root` dengan password kosong. Untuk konfigurasi lain, salin file contoh menjadi `config/database.local.php`, lalu sesuaikan nilai `host`, `port`, `database`, `username`, dan `password`. File lokal ini diabaikan oleh Git.

PDO memakai `utf8mb4`, mode exception, hasil asosiatif, dan prepared statement native. Kegagalan membuat koneksi menghasilkan pesan umum. Pada hosting, gunakan akun database khusus dengan hak yang dibutuhkan. Jalankan server bawaan PHP hanya di loopback untuk pengembangan lokal. Pada hosting, pastikan file SQL dan konfigurasi lokal tidak dapat diunduh lewat HTTP.

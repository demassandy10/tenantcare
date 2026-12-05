# Kontrol akses TenantCare

Administrator dapat mengelola role dan permission melalui **Manajemen Role** dan **Hak Akses**. [Panduan RBAC Dinamis](RBAC_DINAMIS.md)

RBAC menghubungkan akun dengan satu role lewat `users.id_role`. Tabel `role_permissions` menghubungkan role dan kode izin di `permissions`. Dashboard memvalidasi akun aktif dan memuat izin terbaru pada setiap permintaan.

## Role dan izin

| Role bawaan | Izin awal |
| --- | --- |
| Administrator | `dashboard.view`, CRUD `users`, `unit`, `kategori` dan `pengaduan`, `pengaduan.view_all`, `pengaduan.assign`, `pengaduan.update_status`, `tanggapan.create`, `tanggapan.read`, `roles.manage`, `permissions.manage`, `laporan.view`, `log.view`, `profil.update` |
| Petugas | `dashboard.view`, `pengaduan.read`, `pengaduan.view_assigned`, `pengaduan.update_status`, `tanggapan.create`, `tanggapan.read`, `profil.update` |
| Tenant | `dashboard.view`, `pengaduan.create`, `pengaduan.read`, `pengaduan.update`, `pengaduan.delete`, `pengaduan.view_own`, `tanggapan.read`, `profil.update` |

CRUD pada matriks berarti kode `create`, `read`, `update`, dan `delete` untuk modul terkait. [Matriks seluruh kode izin](DATABASE.md#role-dan-permission)

## Pemeriksaan sisi server

Setelah autentikasi, panggil `getUserPermissions()` dengan ID akun yang sudah diverifikasi. Gunakan `requirePermission()` sebelum memuat data halaman atau menjalankan tindakan. Fungsi ini mengirim HTTP 403 jika izin tidak ada. Dashboard memperlakukan kegagalan membaca izin sebagai daftar izin kosong. Aturan ini berlaku juga untuk Administrator.

```php
$pengguna = wajibMasuk();
$db = koneksiDatabase();
$permissions = getUserPermissions($db, (int) $pengguna['id_user']);
requirePermission($permissions, 'dashboard.view');

if (hasPermission($permissions, 'log.view')) {
    // Muat ringkasan log.
}
```

`hasAnyPermission()` memeriksa apakah setidaknya satu kode tersedia. `hasAllPermissions()` memerlukan seluruh kode, seperti kombinasi `pengaduan.read` dan `pengaduan.view_assigned` untuk menu tugas.

## Cakupan pengaduan

`filterPengaduan()` menerima izin dan ID akun terverifikasi, lalu menghasilkan kondisi SQL untuk alias tabel `p` dan parameter PDO. Izin `pengaduan.read` diperlukan bersama salah satu cakupan berikut.

- `pengaduan.view_all` memberi cakupan semua pengaduan.
- `pengaduan.view_own` membatasi kueri ke `p.id_tenant`.
- `pengaduan.view_assigned` membatasi kueri ke `p.id_petugas`.
- Jika izin milik dan tugas diberikan bersama, kueri mencakup gabungan keduanya. Tanpa izin baca atau cakupan, kondisi SQL menolak semua baris.

Modul yang akan mengubah data tetap perlu memeriksa izin tindakan, cakupan baris, dan status yang diizinkan.

## Pengujian

| Skenario | Status | Hasil |
| --- | --- | --- |
| Dashboard tanpa sesi | PASS | HTTP 303 ke login |
| Administrator tanpa `dashboard.view` | PASS | HTTP 403 pada sesi yang sama |
| Izin dikembalikan | PASS | Dashboard kembali HTTP 200 tanpa login ulang |
| URL langsung komponen dashboard | PASS | Layout, sidebar, modul data dan modul tampilan semuanya HTTP 403 |
| Sidebar sesuai izin database | PASS | Menu yang sesuai tampil untuk ketiga role |
| Menu Segera Hadir | PASS | Item ditampilkan tanpa tautan |

Uji perubahan izin memakai akun Administrator demo. Izin bawaan dikembalikan setelah pengujian.

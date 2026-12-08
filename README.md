# SelaHuni

SelaHuni adalah proyek akhir UAS Pemrograman Web 2 dengan judul **Rancangan Aplikasi Sistem Informasi Complaint Tenant Berbasis Web**. Aplikasi ini dirancang untuk membantu penghuni apartemen menyampaikan pengaduan kepada pengelola dan memantau penyelesaiannya oleh petugas.

## Teknologi

- PHP Native, HTML5, CSS3 Native, dan Vanilla JavaScript.
- MySQL atau MariaDB melalui PDO dengan database sesuai konfigurasi instalasi.
- XAMPP atau Laragon sebagai server lokal dan Visual Studio Code sebagai editor.

## Struktur folder

```text
tenantcare/
├── assets/
│   ├── css/                # style.css, login.css, dashboard.css, users.css
│   ├── icons/
│   └── js/                 # login.js, dashboard.js, users.js, konfirmasi-hapus.js
├── config/
│   ├── app.php
│   ├── database.php
│   ├── database.example.php
│   └── session.php
├── database/tenantcare.sql
├── docs/
├── includes/               # autentikasi, RBAC, dan layout
├── modules/                # dashboard, pengguna, unit, kategori, dan pengaduan
├── errors/403.php
├── .gitignore
├── .htaccess
├── beranda.php
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── users.php
├── unit.php
├── kategori.php
├── pengaduan.php
├── roles.php
├── laporan.php
├── aktivitas.php
├── profil.php
├── DEVELOPMENT.md
└── README.md
```

`index.php` adalah halaman default di Apache dan mengarahkan pengguna ke login atau dashboard sesuai sesi. `beranda.php` menampilkan informasi publik SelaHuni. `includes/` berisi fungsi autentikasi dan CSRF yang dapat dipakai kembali. `database/` menyimpan skema dan data awal.

## Menjalankan di XAMPP

1. Letakkan folder proyek di `C:\xampp\htdocs\tenantcare`.
2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buka `http://localhost/tenantcare/` atau `http://localhost/tenantcare/login.php`. Jika Apache memakai port khusus, tambahkan port tersebut pada alamat.

Halaman publik `beranda.php` dapat dibuka dengan MySQL dalam keadaan mati. Untuk menjalankan lewat server bawaan PHP di loopback, jalankan perintah berikut dari folder proyek, lalu buka `http://127.0.0.1:8000/`.

```powershell
& C:\xampp\php\php.exe -S 127.0.0.1:8000
```

Lihat [roadmap pengembangan](DEVELOPMENT.md) untuk progres setiap tahap.

Lihat [panduan autentikasi](docs/AUTHENTICATION.md) untuk akun demo, alur login dan logout, serta hasil pengujian.

Setelah login, dashboard menampilkan data sesuai izin akun. Menu untuk fitur yang akan dibuat tampil sebagai **Segera Hadir**. Lihat [panduan dashboard](docs/DASHBOARD.md) dan [dokumentasi RBAC](docs/RBAC.md).

Administrator dapat membuka **Data Pengguna** di sidebar untuk menambah, melihat, mengubah, dan menghapus akun. Lihat [panduan manajemen pengguna](docs/CRUD_USERS.md).

Menu **Data Unit Hunian** menyediakan daftar, detail, tambah, edit, dan hapus unit. Status hunian dihitung dari akun Tenant aktif yang terhubung. Lihat [panduan Data Unit Hunian](docs/CRUD_UNIT.md).

Menu **Kategori Pengaduan** menyediakan daftar, detail, tambah, edit, dan hapus kategori. Jumlah pengaduan mengikuti izin akun. Lihat [panduan Kategori Pengaduan](docs/CRUD_KATEGORI.md).

Tenant dapat memilih **Buat Pengaduan** dan melihat **Pengaduan Saya**. Administrator mengakses **Data Pengaduan**, sedangkan Petugas mengakses **Tugas Pengaduan**. Lihat [panduan pengaduan](docs/CRUD_PENGADUAN.md).

Administrator menugaskan, mengganti petugas, atau menolak pengaduan dari halaman detail. Petugas dapat memulai, menanggapi, dan menyelesaikan tugas. Tenant dapat memantau hasilnya melalui **Pengaduan Saya**. Lihat [panduan penanganan](docs/PENANGANAN_PENGADUAN.md).

Menu **Manajemen Role** dan **Hak Akses** tersedia untuk akun dengan izin terkait. Perubahan izin berlaku pada permintaan berikutnya. [Panduan RBAC Dinamis](docs/RBAC_DINAMIS.md)

**Laporan Pengaduan** menyediakan statistik, grafik, ringkasan petugas, cetak, dan CSV. **Log Aktivitas** menyediakan audit yang dapat dicari dan difilter. [Panduan laporan](docs/LAPORAN.md) · [Panduan log aktivitas](docs/LOG_AKTIVITAS.md)

**Profil Saya** tersedia dari sidebar dan menu akun. Akun dengan izin yang sesuai dapat memperbarui informasi profil dan password. [Panduan profil](docs/PROFIL.md)

## Pengujian sistem

Tahap 13 memverifikasi empat CRUD utama, autentikasi tiga role, RBAC dinamis, dan alur penanganan pada salinan database XAMPP. Detail hasil serta pemeriksaan visual dan HTTPS yang masih terbuka tersedia di [ringkasan pengujian](docs/testing/TEST_SUMMARY.md).

## Menyiapkan database

Jalankan MySQL di XAMPP dan impor `database/tenantcare.sql` sekali melalui tab **Import** di phpMyAdmin pada instalasi baru atau database kosong. Untuk mengganti pengaturan koneksi, salin `config/database.example.php` menjadi `config/database.local.php` dan sesuaikan nilainya. Lihat [dokumentasi database](docs/DATABASE.md) untuk ERD, pemetaan izin, akun demo, dan langkah konfigurasi.

## Menyiapkan hosting

Paket lokal `tenantcare-deploy/` memisahkan runtime publik, SQL impor, serta contoh konfigurasi privat. Ikuti [panduan deployment](docs/DEPLOYMENT.md), [panduan hosting](docs/HOSTING_GUIDE.md), dan [checklist pasca-deploy](docs/DEPLOYMENT_CHECKLIST.md). Pengujian pada penyedia hosting belum dilakukan.

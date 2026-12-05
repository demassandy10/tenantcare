# Roadmap Pengembangan TenantCare

## Tahap 1 — Inisialisasi proyek dan struktur folder

- [x] Memeriksa isi folder sebelum mengubah file.
- [x] Menyiapkan folder aset, konfigurasi, komponen bersama, modul, database, dan dokumentasi.
- [x] Menyiapkan konfigurasi dasar dan aturan pengabaian file lokal.
- [x] Membuat halaman awal dengan CSS dan JavaScript terpisah.
- [x] Mendokumentasikan struktur proyek dan cara menjalankannya.
- [x] Memverifikasi halaman awal berjalan tanpa koneksi database. Halaman `beranda.php`, CSS, dan JavaScript mengembalikan HTTP 200 pada server bawaan PHP 8.2.12 dengan opsi `-n`, tanpa driver `pdo_mysql` dan `mysqli`.

## Tahap 2 — Perancangan database dan relasi tabel

- [x] Membuat skema, 11 foreign key, indeks, tiga role, dan 29 permission.
- [x] Menyiapkan data demo, konfigurasi PDO, dan dokumentasi database.
- [x] Mengimpor SQL ke MariaDB 10.4.32 lokal dan memeriksa tipe serta aturan foreign key.
- [x] Memeriksa koneksi PDO, data demo, keenam hash password, dan pemetaan izin ketiga role.
- [x] Menguji operasi CRUD pada empat tabel utama dan penolakan penghapusan data yang masih dirujuk.
- [x] Menetapkan `tenantcare` sebagai database proyek di XAMPP. Ekspor struktur dan data dari `db_tenantcare` dan `tenantcare` identik setelah penyalinan. Database lama tetap tersedia.
- [x] Memverifikasi ulang koneksi PDO dan query SELECT pada MariaDB 10.4.32 di port 3306. Terbaca 9 tabel, 11 foreign key, 6 pengguna, 3 role, 29 permission, dan 42 pasangan role-permission. Enam akun demo lolos `password_verify()`.
- [x] Memastikan halaman awal merespons HTTP 200 melalui Apache XAMPP.

## Tahap 3 — Login, logout, session, dan autentikasi

- [x] Memverifikasi koneksi PDO dan hash akun demo pada `db_tenantcare` di XAMPP, sesuai spesifikasi Tahap 3.
- [x] Membuat halaman login, dashboard sementara, dan logout POST dengan CSRF.
- [x] Memeriksa role dan status akun dari database, rotasi ID sesi, batas 30 menit, dan pembatasan percobaan login.
- [x] Menguji alur HTTP pada Apache XAMPP dan pencatatan login serta logout di MariaDB.
- [x] Mencatat hasil PASS dan NOT TESTED di [dokumentasi autentikasi](docs/AUTHENTICATION.md).

## Tahap 4 — Fondasi RBAC dan dashboard tiga role

- [x] Memuat izin akun aktif dari MariaDB pada setiap permintaan dan menerapkan HTTP 403 jika izin dashboard tidak tersedia.
- [x] Membuat dashboard ketiga role dengan layout bersama, navigasi berdasarkan izin, dan statistik langsung dari database.
- [x] Menguji cakupan pengaduan untuk dua akun petugas dan dua akun tenant, serta statistik Administrator.
- [x] Menguji perubahan izin pada sesi aktif, memulihkan izin awal, dan memverifikasi login, CSRF, dan logout.
- [x] Menulis dokumentasi RBAC dan dashboard dengan hasil pengujian.
- [ ] Verifikasi visual dashboard pada desktop dan ponsel. Pemeriksaan HTTP berhasil, tetapi otomasi Chrome belum menyelesaikan login interaktif.

## Tahap 5 — CRUD data pengguna

- [x] Mengaktifkan Data Pengguna dengan empat izin RBAC dan layout bersama.
- [x] Menyediakan daftar, pencarian, filter, paginasi, detail, tambah, edit, dan hapus permanen.
- [x] Memvalidasi role, unit, dan kata sandi serta melindungi penghapusan akun sendiri, akun berelasi, dan Administrator aktif terakhir.
- [x] Mencatat pengelolaan akun dalam transaksi MariaDB dan menguji operasi CRUD melalui Apache XAMPP.
- [x] Mendokumentasikan fitur dan hasil pengujian di [panduan manajemen pengguna](docs/CRUD_USERS.md).
- [ ] Verifikasi visual desktop dan ponsel di browser. Fungsi JavaScript sudah diuji terpisah.

## Tahap 6 — CRUD data unit hunian

- [x] Mengaktifkan menu Data Unit Hunian dan memeriksa empat izin RBAC.
- [x] Membuat daftar, statistik, detail, tambah, edit, dan hapus unit dengan validasi dan log dalam transaksi.
- [x] Memverifikasi integrasi dengan pilihan unit dan data Tenant serta perlindungan relasi akun dan pengaduan.
- [x] Menguji CRUD, pencarian, filter, paginasi, izin, CSRF, dan audit melalui Apache XAMPP dan MariaDB.
- [x] Mendokumentasikan fitur dan hasil pengujian di [panduan Data Unit Hunian](docs/CRUD_UNIT.md).
- [ ] Verifikasi visual desktop dan ponsel di browser. Fungsi modal sudah diuji terpisah.

## Tahap 7 — CRUD kategori pengaduan

- [x] Mengaktifkan menu Kategori Pengaduan dengan empat izin RBAC.
- [x] Membuat daftar, pencarian, paginasi, detail, tambah, edit, dan hapus kategori dengan log transaksi.
- [x] Memeriksa keunikan nama, relasi pengaduan, CSRF, escaping, dan visibilitas statistik berdasarkan izin.
- [x] Menyiapkan pilihan kategori untuk tahap pengaduan dengan izin `pengaduan.create`.
- [x] Menguji ketiga CRUD melalui Apache XAMPP dan MariaDB. [Hasil pengujian](docs/CRUD_KATEGORI.md)
- [ ] Verifikasi visual desktop dan ponsel di browser.

## Tahap 8 — CRUD data pengaduan

- [x] Mengaktifkan pengajuan Tenant dan daftar pengaduan sesuai cakupan ketiga role.
- [x] Membuat detail, pencarian, filter, paginasi, edit, dan hapus dengan pemeriksaan ulang dalam transaksi.
- [x] Memverifikasi pengajuan serentak, perlindungan akses antar akun, validasi input, CSRF, statistik, dan audit di XAMPP.
- [x] Menguji ulang CRUD pengguna, unit, dan kategori.
- [x] Mendokumentasikan alur dan [hasil pengujian](docs/CRUD_PENGADUAN.md).
- [ ] Verifikasi visual desktop dan ponsel di browser.

## Tahap 9 — Penugasan dan tanggapan petugas

- [x] Menambahkan penugasan dan penggantian petugas aktif.
- [x] Menambahkan mulai, tanggapan, penyelesaian, penolakan, dan riwayat berdasarkan izin serta status.
- [x] Memverifikasi transaksi, audit, CSRF, pengiriman ulang formulir, dan perubahan cakupan setelah pengalihan.
- [x] Menguji alur end-to-end dan regresi empat CRUD di XAMPP. [Hasil pengujian](docs/PENANGANAN_PENGADUAN.md)
- [ ] Verifikasi visual desktop dan ponsel di browser.

## Tahap 10 — Pengelolaan RBAC dinamis

- [x] Membuat CRUD role dan matriks permission dari katalog MariaDB.
- [x] Menjaga role bawaan, izin inti Administrator, kewenangan pemberian izin, dan role akun sendiri.
- [x] Mengintegrasikan role dinamis dengan Data Pengguna, dashboard, dan sidebar.
- [x] Menguji skenario Supervisor pada sesi terpisah, termasuk pencabutan dan pemulihan izin tanpa login ulang.
- [x] Menguji audit, regresi empat CRUD, serta alur penanganan. [Hasil pengujian](docs/RBAC_DINAMIS.md)
- [ ] Verifikasi visual desktop dan ponsel di browser.

## Tahap 11 — Laporan dan log aktivitas

- [x] Membuat laporan dengan filter, statistik, grafik, durasi, ringkasan petugas, dan paginasi.
- [x] Membuat halaman cetak dan ekspor CSV seluruh hasil serta audit aksesnya.
- [x] Membuat Log Aktivitas baca saja dengan pencarian, filter, detail, dan paginasi.
- [x] Menguji XAMPP, RBAC dinamis, kompatibilitas Excel, dan regresi fitur sebelumnya. [Laporan](docs/LAPORAN.md) · [Log Aktivitas](docs/LOG_AKTIVITAS.md)
- [ ] Verifikasi visual desktop dan ponsel, serta simpan PDF lewat dialog Chrome.

## Tahap 12 — Pengaturan profil

- [x] Membuat Profil Saya, informasi unit Tenant, dan daftar izin akun.
- [x] Membuat edit profil serta perubahan password dengan validasi, CSRF, RBAC, dan audit.
- [x] Membatasi verifikasi password dan mengakhiri sesi yang dipakai setelah perubahan berhasil.
- [x] Menghubungkan menu akun dan sidebar, serta menguji logika JavaScript.
- [x] Menguji profil dan regresi terbatas di XAMPP. [Hasil pengujian dan batasan sesi](docs/PROFIL.md)
- [ ] Pemeriksaan visual interaktif di desktop dan ponsel.

## Tahap 13 — Pengujian sistem dan perbaikan bug

- [x] Membuat backup dan mengisolasi pengujian pada salinan Apache dan database.
- [x] Menjalankan lint, Black Box HTTP, uji keamanan defensif, uji integritas, dan end-to-end.
- [x] Memperbaiki dua temuan konfigurasi Apache dan memverifikasi ulang proteksi serta regresi.
- [x] Memastikan dump database utama identik dengan backup sebelum pengujian.
- [x] Mendokumentasikan 83 test case, 70 PASS, 0 FAIL akhir, dan 13 NOT TESTED. [Ringkasan](docs/testing/TEST_SUMMARY.md)
- [ ] Memverifikasi lima viewport, interaksi browser, Save as PDF, screenshot QA, dan cookie Secure melalui HTTPS. [Checklist manual](docs/testing/UI_RESPONSIVE_TESTING.md)

## Tahap 14 — Finalisasi tampilan dan persiapan hosting

- [x] Menyeragamkan logo, favicon, deskripsi, halaman error, dan tampilan beranda.
- [x] Memisahkan konfigurasi lokal dan production, memvalidasi BASE_URL, serta memeriksa proteksi berkas.
- [x] Membuat paket deployment terpisah dan menguji impor SQL pada database bernama berbeda.
- [x] Menguji login demo dengan password hasil generator dan rute utama pada salinan paket di Apache XAMPP.
- [x] Menyusun panduan serta checklist hosting dan screenshot. [Panduan deployment](docs/DEPLOYMENT.md)
- [ ] Menyelesaikan verifikasi visual, Save as PDF, HTTPS melalui browser, dan screenshot UAS.
- [ ] Mengunggah dan memeriksa pada penyedia hosting setelah disetujui.

## Tahap berikutnya

- [ ] Tahap 15 — Dokumentasi aplikasi.

Tahap 15 dimulai setelah persetujuan pengguna.

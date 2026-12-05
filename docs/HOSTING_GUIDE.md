# Panduan hosting bersama

1. Setelah penyedia dipilih, buat akun dan periksa dukungan PHP, ekstensi, MariaDB/MySQL, HTTPS, serta pengaturan environment pada panel.
2. Buat database kosong, buat pengguna database dari panel bila diperlukan, lalu kaitkan pengguna itu dengan database. Catat nama efektif yang mungkin memiliki prefix. Gunakan akun database khusus dengan kata sandi.
3. Di phpMyAdmin pilih database tujuan yang kosong. Impor `database/deployment.sql`. File tidak memilih atau membuat database.
4. Pilih penyiapan akun demo atau administrator awal. Jalankan generator PHP di komputer sendiri dengan direktori privat yang sudah dibuat, misalnya `php database/siapkan-akun.php demo DIREKTORI_PRIVAT` dari folder paket. Untuk produksi tanpa fixture demo gunakan mode `admin`. Jangan impor kedua mode tanpa meninjau konflik data. Impor SQL privat keluaran generator dari phpMyAdmin, lalu simpan daftar akun secara privat.
5. Pada File Manager, cari document root aktual domain atau subdomain yang ditunjukkan panel. Untuk subfolder, buat folder yang sesuai. Unggah **isi `public/` saja**, termasuk `.htaccess`. Jika memakai ZIP, ekstrak isi folder tersebut langsung ke tujuan dan pindahkan arsip ke lokasi privat atau hapus arsip unggahan setelah ekstraksi.
6. Atur environment dan koneksi melalui salah satu cara berikut.

| Pengaturan environment | Contoh fungsi |
| --- | --- |
| `TENANTCARE_ENV` | `production` |
| `TENANTCARE_BASE_URL` | `/` pada domain atau subdomain. `/tenantcare/` jika terpasang di subfolder tersebut. |
| `TENANTCARE_DB_HOST` dan `TENANTCARE_DB_PORT` | Host dan port dari panel, port biasanya `3306`. |
| `TENANTCARE_DB_DATABASE` | Nama database hasil panel, termasuk prefix jika ada. |
| `TENANTCARE_DB_USERNAME` dan `TENANTCARE_DB_PASSWORD` | Kredensial database khusus dari panel. |
| `TENANTCARE_CONFIG` | Alternatif konfigurasi berupa path absolut file PHP privat di luar document root. Salin `private-example/production.example.php`, isi, dan atur variabel ini dari panel. |

Variabel environment individual memiliki prioritas di atas file privat. `BASE_URL` adalah path URL publik, sementara domain atau subdomain ditentukan oleh konfigurasi hosting. Biarkan nilai kosong hanya bila path dapat dideteksi dari Apache. Production tidak memakai preset akun database lokal.

7. Aktifkan sertifikat HTTPS dari panel, aktifkan redirect platform ke HTTPS jika tersedia, lalu buka URL HTTPS asli. Jika penyedia memakai reverse proxy, minta mereka meneruskan indikator `HTTPS=on` ke PHP melalui pengaturan server yang tepercaya. Aplikasi tidak mengambil keputusan dari header proxy kiriman klien.
8. Uji akun Administrator, Petugas, dan Tenant dari file akun privat. Lanjutkan ke dashboard, CRUD, penanganan, RBAC, laporan, CSV, log, profil, dan logout.
9. Uji akses publik ke file SQL, konfigurasi, dokumentasi, dotfile, dan folder internal. Kembalilah ke panel error log bila muncul 403 tak terduga, 404 aset, atau 503 database. Cek `BASE_URL`, nama database, host, permission database, ekstensi, dan dukungan `.htaccess`. Jika 500 langsung terjadi, cek apakah Apache mengizinkan RewriteRule, FilesMatch, dan Options. Gunakan permission file normal sesuai penyedia, misalnya file 644 dan folder 755 bila cocok. File privat harus dibatasi pada pemilik dan proses PHP sesuai model hosting.

Tidak ada asumsi tentang nama panel atau folder seperti `public_html`. Cocokkan dengan penyedia yang dipilih.

[Checklist](DEPLOYMENT_CHECKLIST.md) · [Akun demo](DEMO_ACCOUNTS.example.md)

# Template akun demo untuk penilaian

Gunakan instance UAS dengan identitas fiktif. Setelah mengimpor skema, buat akun baru secara offline dari folder paket dengan `php database/siapkan-akun.php demo DIREKTORI_PRIVAT`. Generator menghasilkan SQL privat dan daftar akun dengan password acak berbeda. Impor hanya SQL yang dihasilkan, lalu kirim daftar akun melalui saluran privat.

| Role | Username demo | Password |
| --- | --- | --- |
| Administrator | `admin` | Isi dari file privat setelah dibangkitkan |
| Petugas | `petugas` | Isi dari file privat setelah dibangkitkan |
| Tenant | `tenant` | Isi dari file privat setelah dibangkitkan |

Fixture demo menambahkan satu Administrator, dua Petugas, tiga Tenant, lima unit, enam kategori, lima pengaduan dengan beberapa status, dan empat tanggapan. Data itu cukup untuk dashboard dan laporan. Untuk instalasi tanpa fixture demo, generator mode `admin` hanya membuat akun awal `pengelola`.

Administrator dapat mengubah data dan permission. Batasi distribusi akun, buat backup demo sebelum penilaian, dan rotasi password setelah penilaian. Jangan tempelkan daftar akun terisi ke repositori, halaman login, atau panduan publik.

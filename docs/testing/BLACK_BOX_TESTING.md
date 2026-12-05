# Black Box Testing

| Area | Hasil |
| --- | --- |
| Autentikasi | Login pengguna aktif dengan username atau email, kegagalan login, logout, dan pengalihan diuji dengan HTTP. Timeout dan limiter login diperiksa melalui PHP CLI. |
| CRUD utama | Pengguna, Unit, Kategori, dan Pengaduan masing-masing lulus tambah, baca, edit, dan hapus. Penghapusan data berelasi ditolak. Pencarian dan dua halaman yang memuat 10 dan 2 baris diuji di keempat modul. |
| Role dan izin | CRUD role dan Supervisor baca saja lulus. Pencabutan dan pemberian kembali izin terjadi di sesi Administrator yang berbeda dari sesi Supervisor. |
| Penanganan | Penugasan aktif, pengalihan, penolakan akun Petugas nonaktif, beberapa tanggapan, selesai, dan penolakan lulus. |
| Laporan dan log | Filter gabungan, persentase, rata-rata, grafik, data CSV lintas paginasi, halaman cetak, audit, daftar maupun detail log lulus. Dialog PDF masih perlu diverifikasi. |
| Profil | Detail, pengubahan identitas, navbar baru, validasi, password baru, penghentian sesi, dan limiter diverifikasi dengan akun tambahan. |

[Daftar pengujian per kasus](TEST_CASES.md)

# End-to-End Testing

**Hasil PASS melalui HTTP dan MariaDB XAMPP.** Semua mutasi berjalan pada database QA yang sama.

1. Administrator membuat unit, kategori, Tenant dan Petugas uji, lalu keluar.
2. Tenant masuk, membuat pengaduan, memverifikasi Menunggu, dan keluar.
3. Administrator masuk, melihat pengaduan, menugaskan Petugas, menguji pengalihan, lalu keluar.
4. Petugas yang akhirnya ditugaskan masuk, memulai penanganan, mengirim dua tanggapan, menyelesaikan dengan hasil akhir, dan keluar.
5. Tenant masuk kembali, melihat status Selesai, tanggal selesai, dan tanggapan. Pada pengaduan kedua, Tenant melihat alasan penolakan Administrator.
6. Administrator membuka dashboard, laporan, dan log. Halaman cetak dan CSV berasal dari data uji yang sama dengan filter sesuai pengaduan.

[Kasus TC-E2E-001 hingga TC-E2E-007](TEST_CASES.md)

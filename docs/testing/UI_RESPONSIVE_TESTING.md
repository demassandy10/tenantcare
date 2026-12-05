# UI, responsivitas, dan kompatibilitas

Formulir login lokal terbuka di Chrome dan field utama terlihat melalui Computer Use. Host otomasi browser tidak tersedia sehingga sesi visual seluruh aplikasi dan penyimpanan screenshot belum selesai.

| Ukuran viewport | Status |
| --- | --- |
| 360 × 800 | NOT TESTED |
| 390 × 844 | NOT TESTED |
| 768 × 1024 | NOT TESTED |
| 1366 × 768 | NOT TESTED |
| 1920 × 1080 | NOT TESTED |

Chrome berhasil membuka login. Interaksi lengkap di Chrome, Edge, dan Firefox belum terverifikasi. Halaman cetak HTML lulus uji HTTP tanpa sidebar. Media cetak, A4 landscape dan Save as PDF masih perlu dicek langsung.

## Checklist manual dan bukti

1. Buka login serta dashboard ketiga role pada seluruh ukuran di atas. Periksa overflow dokumen dan fokus keyboard. Ambil screenshot login dan dashboard tiap role.
2. Buka halaman daftar dan formulir Pengguna, Unit, Kategori, serta Pengaduan. Cek gulir tabel, filter, notifikasi, tombol, pagination dan modal. Ambil screenshot contoh untuk setiap modul.
3. Gunakan data uji untuk penugasan, tanggapan, Selesai, dan penolakan akses 403. Ambil screenshot setiap hasil.
4. Buka matriks RBAC, laporan, Log Aktivitas, serta Profil. Cek grafik, modal, dropdown keyboard, dan keterbacaan. Ambil screenshot desktop dan ponsel.
5. Periksa pratinjau cetak A4 landscape, header tabel, serta Save as PDF. Buka CSV di Excel untuk memeriksa pemisah dan literal formula. Simpan bukti yang relevan di `docs/testing/evidence/`.
6. Ulangi alur utama, dropdown, cetak, dan export pada Edge dan Firefox jika keduanya tersedia.

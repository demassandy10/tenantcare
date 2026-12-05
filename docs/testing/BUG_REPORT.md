# Bug Report Tahap 13

| Bug ID | Modul | Deskripsi Bug | Langkah Reproduksi | Expected Result | Actual Result | Severity | Status | Perbaikan |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BUG-SEC-001 | Apache | Directory listing menampilkan isi folder internal. | Buka `docs/`, `config/`, `database/`, `includes/`, atau `modules/` lewat localhost. | HTTP 403. | Sebelum perbaikan HTTP 200 dengan halaman `Index of`. Sesudah perbaikan HTTP 403. | Medium | Retest Passed | `.htaccess` menonaktifkan indeks dan menolak rute internal. |
| BUG-SEC-002 | Apache | File metadata repo dapat dibaca dan lapisan proteksi ekstensi untuk file backup umum belum tersedia. | Buka `.gitignore` lewat localhost, lalu periksa aturan file cadangan. | File internal dan backup ditolak. | Sebelum perbaikan `.gitignore` terbaca. Sesudah perbaikan `.gitignore` dan canary `.bak` mendapat 403. | Medium | Retest Passed | `.htaccess` melindungi dotfile, folder internal, dan ekstensi backup umum. |

Tidak ada kebocoran kredensial yang teramati pada kasus ini. File SQL dan dokumentasi Markdown sudah menghasilkan HTTP 403 sebelum perbaikan.

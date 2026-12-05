# Security Testing

Pengujian defensif terbatas di TenantCare localhost. Data uji tidak memuat payload eksploitasi.

| Area | Hasil |
| --- | --- |
| SQL dan input | Tinjauan PDO native, binding nilai pengguna, dan whitelist pengurutan. Input berupa tanda kutip biasa serta nilai filter dan formulir yang tidak valid diproses sebagai data. |
| Encoding output | Markup uji `<b>aman</b>` tampil sebagai teks yang di-escape. |
| CSRF dan metode | POST administratif, logout, profil, dan CSV tanpa token benar ditolak. GET tidak menjalankan hapus atau logout. |
| IDOR dan otorisasi | Tenant dan Petugas ditolak ketika membuka pengaduan di luar cakupan. Role tambahan tanpa izin tidak dapat mengubah profil, mencetak, atau export. |
| Eskalasi | Manipulasi role, izin, unit, status atau ID profil ditolak. Operator matriks tidak dapat memberi izin yang tidak dimiliki. |
| Sesi dan password | Rotasi ID, HttpOnly, SameSite Lax, penghentian sesi, hash dan limiter diperiksa. Cookie Secure lewat HTTPS end-to-end masih NOT TESTED. |
| File internal | Sebelum perbaikan, folder menampilkan indeks dan `.gitignore` bisa dibaca. Setelah perbaikan, folder internal, file SQL, konfigurasi dan file backup uji mendapat 403. |
| CSV | Field uji berawalan `=` diprefiks apostrof dan hasil dibaca sebagai teks dalam parser CSV. Verifikasi spreadsheet pada tahap ini belum dilakukan. |
| Integritas | 9 tabel dan primary key, 11 foreign key, nol orphan dan duplikasi; rollback uji berhasil. |

[Daftar test case](TEST_CASES.md) · [Bug report](BUG_REPORT.md)

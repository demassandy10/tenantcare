# Checklist deployment dan verifikasi UAS

## Pengujian pasca-deploy

Belum ada deployment eksternal. Seluruh poin pasca-deploy berstatus **NOT TESTED**.

- [ ] URL yang benar, sertifikat HTTPS, redirect HTTP, dan cookie Secure.
- [ ] Login, dashboard Administrator/Petugas/Tenant, serta logout.
- [ ] CRUD pengguna, unit, kategori, dan pengaduan.
- [ ] Penugasan, tanggapan, perubahan status, dan pembacaan hasil oleh Tenant.
- [ ] RBAC dinamis, pengaturan profil, dan log aktivitas.
- [ ] Laporan, pratinjau cetak, Save as PDF, dan export CSV.
- [ ] Akses URL file internal ditolak dan halaman 403, 404, 500 aman.
- [ ] Smartphone, tablet, laptop, desktop, serta navigasi keyboard.

## Persyaratan UAS

| Persyaratan | Status | Bukti |
| --- | --- | --- |
| Minimal tiga CRUD | Terpenuhi | Empat CRUD utama lulus Tahap 13. |
| Minimal tiga role | Terpenuhi | Administrator, Petugas, dan Tenant. |
| RBAC dinamis | Terpenuhi | Perubahan izin berlaku pada sesi aktif. |
| Database MySQL atau MariaDB | Terpenuhi | MariaDB XAMPP melalui PDO. |
| Dapat dipakai secara online | Belum Diverifikasi | Paket dibuat, deployment eksternal belum diuji. |
| URL hosting | Belum Terpenuhi | Penyedia belum dipilih atau diaktifkan. |
| Akun demo | Terpenuhi | Akun lokal tersedia. Akun hosting dibuat dengan password acak. |
| Source code | Terpenuhi | Proyek utama dan salinan runtime untuk hosting. |
| SQL | Terpenuhi | SQL skema lokal dan deployment tersedia. |
| Screenshot fitur | Belum Terpenuhi | Checklist pengambilan tersedia. |
| Dokumentasi Word | Belum Terpenuhi | Dijadwalkan pada tahap berikutnya. |

[Hasil pengujian Tahap 13](testing/TEST_SUMMARY.md)

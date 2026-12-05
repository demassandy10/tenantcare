-- Template lokal. Gunakan generator untuk menghasilkan SQL dengan password acak.
START TRANSACTION;

INSERT INTO unit (id_unit, nomor_unit, lantai, blok, keterangan) VALUES
    (1, 'A-301', 3, 'A', NULL),
    (2, 'A-402', 4, 'A', NULL),
    (3, 'B-501', 5, 'B', NULL),
    (4, 'B-502', 5, 'B', NULL),
    (5, 'C-601', 6, 'C', NULL);

INSERT INTO users (id_user, id_role, id_unit, nama_lengkap, username, email, password) VALUES
    (1, 1, NULL, 'Rani Wibowo', 'admin', 'admin@tenantcare.example', '__HASH_DEMO_1__'),
    (2, 2, NULL, 'Dimas Pratama', 'petugas', 'petugas@tenantcare.example', '__HASH_DEMO_2__'),
    (3, 2, NULL, 'Sari Lestari', 'petugas2', 'petugas2@tenantcare.example', '__HASH_DEMO_3__'),
    (4, 3, 1, 'Andi Nugraha', 'tenant', 'tenant@tenantcare.example', '__HASH_DEMO_4__'),
    (5, 3, 2, 'Maya Putri', 'tenant2', 'tenant2@tenantcare.example', '__HASH_DEMO_5__'),
    (6, 3, 3, 'Rizky Hidayat', 'tenant3', 'tenant3@tenantcare.example', '__HASH_DEMO_6__');

INSERT INTO kategori (id_kategori, nama_kategori, deskripsi) VALUES
    (1, 'Listrik', 'Penerangan dan pasokan listrik'),
    (2, 'Air', 'Pasokan air dan saluran'),
    (3, 'Kebersihan', 'Sampah dan kebersihan area bersama'),
    (4, 'Keamanan', 'Akses gedung dan perangkat keamanan'),
    (5, 'Fasilitas', 'Lift dan fasilitas umum'),
    (6, 'Lainnya', 'Pengaduan di luar kategori lain');

INSERT INTO pengaduan (id_pengaduan, kode_pengaduan, id_tenant, id_unit, id_kategori, id_petugas,
    judul_pengaduan, deskripsi_pengaduan, prioritas, status, tanggal_pengaduan, tanggal_selesai) VALUES
    (1, 'TC-20261101-001', 4, 1, 1, 2, 'Lampu koridor lantai 3 padam', 'Dua lampu di koridor dekat unit A-301 padam sejak semalam.', 'Sedang', 'Selesai', '2026-11-01 08:15:00', '2026-11-01 14:00:00'),
    (2, 'TC-20261102-002', 5, 2, 2, 3, 'Tekanan air kamar mandi rendah', 'Aliran air mengecil pada pagi dan sore hari.', 'Tinggi', 'Diproses', '2026-11-02 07:30:00', NULL),
    (3, 'TC-20261103-003', 6, 3, 3, NULL, 'Tempat sampah lantai 5 penuh', 'Tempat sampah di dekat lift perlu dikosongkan.', 'Rendah', 'Menunggu', '2026-11-03 09:10:00', NULL),
    (4, 'TC-20261104-004', 4, 1, 4, 2, 'Interkom lobi tidak berbunyi', 'Tamu tidak dapat menghubungi unit melalui interkom lobi.', 'Sedang', 'Diproses', '2026-11-04 17:20:00', NULL),
    (5, 'TC-20261105-005', 5, 2, 5, NULL, 'Permintaan pemeriksaan lift', 'Laporan ini menduplikasi pengaduan lift yang sudah ditangani pengelola.', 'Rendah', 'Ditolak', '2026-11-05 10:00:00', NULL);

INSERT INTO tanggapan (id_pengaduan, id_user, isi_tanggapan, created_at, updated_at) VALUES
    (1, 2, 'Lampu koridor sudah diganti dan diuji.', '2026-11-01 14:00:00', '2026-11-01 14:00:00'),
    (2, 3, 'Teknisi akan memeriksa tekanan pompa pada sore hari.', '2026-11-02 11:00:00', '2026-11-02 11:00:00'),
    (4, 2, 'Gangguan interkom telah diteruskan ke teknisi gedung.', '2026-11-04 18:00:00', '2026-11-04 18:00:00'),
    (5, 1, 'Laporan ditutup karena pemeriksaan yang sama sudah dijadwalkan.', '2026-11-05 11:00:00', '2026-11-05 11:00:00');

COMMIT;

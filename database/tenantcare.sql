-- Instalasi awal. Impor sekali ke database baru atau kosong.
CREATE DATABASE IF NOT EXISTS db_tenantcare
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_tenantcare;

CREATE TABLE roles (
    id_role INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_role VARCHAR(50) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
    id_permission INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_permission VARCHAR(80) NOT NULL UNIQUE,
    nama_permission VARCHAR(100) NOT NULL,
    modul VARCHAR(50) NOT NULL,
    deskripsi VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
    id_role INT UNSIGNED NOT NULL,
    id_permission INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_role, id_permission),
    KEY idx_role_permissions_permission (id_permission),
    CONSTRAINT fk_role_permissions_id_role
        FOREIGN KEY (id_role) REFERENCES roles (id_role)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_role_permissions_id_permission
        FOREIGN KEY (id_permission) REFERENCES permissions (id_permission)
        ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE unit (
    id_unit INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nomor_unit VARCHAR(20) NOT NULL UNIQUE,
    lantai SMALLINT NOT NULL,
    blok VARCHAR(30) NOT NULL,
    keterangan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_role INT UNSIGNED NOT NULL,
    id_unit INT UNSIGNED NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NULL,
    status_akun ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_users_role (id_role),
    KEY idx_users_unit (id_unit),
    CONSTRAINT fk_users_id_role
        FOREIGN KEY (id_role) REFERENCES roles (id_role)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_users_id_unit
        FOREIGN KEY (id_unit) REFERENCES unit (id_unit)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori (
    id_kategori INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(80) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengaduan (
    id_pengaduan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_pengaduan VARCHAR(30) NOT NULL UNIQUE,
    id_tenant INT UNSIGNED NOT NULL,
    id_unit INT UNSIGNED NOT NULL,
    id_kategori INT UNSIGNED NOT NULL,
    id_petugas INT UNSIGNED NULL,
    judul_pengaduan VARCHAR(150) NOT NULL,
    deskripsi_pengaduan TEXT NOT NULL,
    prioritas ENUM('Rendah', 'Sedang', 'Tinggi') NOT NULL DEFAULT 'Sedang',
    status ENUM('Menunggu', 'Diproses', 'Selesai', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    tanggal_pengaduan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_selesai DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_pengaduan_tenant (id_tenant, tanggal_pengaduan),
    KEY idx_pengaduan_petugas (id_petugas, status),
    KEY idx_pengaduan_unit (id_unit),
    KEY idx_pengaduan_kategori (id_kategori),
    KEY idx_pengaduan_status (status, tanggal_pengaduan),
    CONSTRAINT fk_pengaduan_id_unit
        FOREIGN KEY (id_unit) REFERENCES unit (id_unit)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_pengaduan_id_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_pengaduan_id_tenant
        FOREIGN KEY (id_tenant) REFERENCES users (id_user)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_pengaduan_id_petugas
        FOREIGN KEY (id_petugas) REFERENCES users (id_user)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tanggapan (
    id_tanggapan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengaduan INT UNSIGNED NOT NULL,
    id_user INT UNSIGNED NOT NULL,
    isi_tanggapan TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_tanggapan_pengaduan (id_pengaduan, created_at),
    KEY idx_tanggapan_user (id_user),
    CONSTRAINT fk_tanggapan_id_pengaduan
        FOREIGN KEY (id_pengaduan) REFERENCES pengaduan (id_pengaduan)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_tanggapan_id_user
        FOREIGN KEY (id_user) REFERENCES users (id_user)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE log_aktivitas (
    id_log INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NULL,
    aktivitas VARCHAR(100) NOT NULL,
    modul VARCHAR(50) NOT NULL,
    deskripsi TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_log_user (id_user),
    KEY idx_log_waktu (created_at),
    CONSTRAINT fk_log_aktivitas_id_user
        FOREIGN KEY (id_user) REFERENCES users (id_user)
        ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO roles (id_role, nama_role, deskripsi) VALUES
    (1, 'Administrator', 'Mengelola sistem TenantCare'),
    (2, 'Petugas', 'Menangani pengaduan yang ditugaskan'),
    (3, 'Tenant', 'Melaporkan dan memantau pengaduan sendiri');

INSERT INTO permissions (id_permission, kode_permission, nama_permission, modul) VALUES
    (1, 'dashboard.view', 'Lihat dashboard', 'dashboard'),
    (2, 'users.create', 'Tambah pengguna', 'users'),
    (3, 'users.read', 'Lihat pengguna', 'users'),
    (4, 'users.update', 'Ubah pengguna', 'users'),
    (5, 'users.delete', 'Hapus pengguna', 'users'),
    (6, 'unit.create', 'Tambah unit', 'unit'),
    (7, 'unit.read', 'Lihat unit', 'unit'),
    (8, 'unit.update', 'Ubah unit', 'unit'),
    (9, 'unit.delete', 'Hapus unit', 'unit'),
    (10, 'kategori.create', 'Tambah kategori', 'kategori'),
    (11, 'kategori.read', 'Lihat kategori', 'kategori'),
    (12, 'kategori.update', 'Ubah kategori', 'kategori'),
    (13, 'kategori.delete', 'Hapus kategori', 'kategori'),
    (14, 'pengaduan.create', 'Tambah pengaduan', 'pengaduan'),
    (15, 'pengaduan.read', 'Lihat pengaduan', 'pengaduan'),
    (16, 'pengaduan.update', 'Ubah pengaduan', 'pengaduan'),
    (17, 'pengaduan.delete', 'Hapus pengaduan', 'pengaduan'),
    (18, 'pengaduan.view_all', 'Akses seluruh pengaduan', 'pengaduan'),
    (19, 'pengaduan.view_own', 'Akses pengaduan sendiri', 'pengaduan'),
    (20, 'pengaduan.view_assigned', 'Akses pengaduan yang ditugaskan', 'pengaduan'),
    (21, 'pengaduan.assign', 'Tugaskan petugas', 'pengaduan'),
    (22, 'pengaduan.update_status', 'Ubah status pengaduan', 'pengaduan'),
    (23, 'tanggapan.create', 'Tambah tanggapan', 'tanggapan'),
    (24, 'tanggapan.read', 'Lihat tanggapan', 'tanggapan'),
    (25, 'roles.manage', 'Kelola role', 'roles'),
    (26, 'permissions.manage', 'Kelola izin', 'permissions'),
    (27, 'laporan.view', 'Lihat laporan', 'laporan'),
    (28, 'log.view', 'Lihat log', 'log'),
    (29, 'profil.update', 'Ubah profil', 'profil');

INSERT INTO role_permissions (id_role, id_permission) VALUES
    (1, 1),
    (1, 2),
    (1, 3),
    (1, 4),
    (1, 5),
    (1, 6),
    (1, 7),
    (1, 8),
    (1, 9),
    (1, 10),
    (1, 11),
    (1, 12),
    (1, 13),
    (1, 14),
    (1, 15),
    (1, 16),
    (1, 17),
    (1, 18),
    (1, 21),
    (1, 22),
    (1, 23),
    (1, 24),
    (1, 25),
    (1, 26),
    (1, 27),
    (1, 28),
    (1, 29),
    (2, 1),
    (2, 15),
    (2, 20),
    (2, 22),
    (2, 23),
    (2, 24),
    (2, 29),
    (3, 1),
    (3, 14),
    (3, 15),
    (3, 16),
    (3, 17),
    (3, 19),
    (3, 24),
    (3, 29);

INSERT INTO unit (id_unit, nomor_unit, lantai, blok, keterangan) VALUES
    (1, 'A-301', 3, 'A', NULL),
    (2, 'A-402', 4, 'A', NULL),
    (3, 'B-501', 5, 'B', NULL),
    (4, 'B-502', 5, 'B', NULL),
    (5, 'C-601', 6, 'C', NULL);

INSERT INTO users (id_user, id_role, id_unit, nama_lengkap, username, email, password) VALUES
    (1, 1, NULL, 'Rani Wibowo', 'admin', 'admin@tenantcare.example', '$2y$10$v6NWCqUhqZotxOjYlWcwPuZPYKVDglec4AY3Cbeuiv99cxdXOo5Zy'),
    (2, 2, NULL, 'Dimas Pratama', 'petugas', 'petugas@tenantcare.example', '$2y$10$IHQUZYThJxqjLhyQzVao1Oywpl09s4of4Ay9SG8c.zjccnloDf8MW'),
    (3, 2, NULL, 'Sari Lestari', 'petugas2', 'petugas2@tenantcare.example', '$2y$10$7qae7qOemXs2e58FJtEFSO0EfMCzHY9onx1RcpPwjhN.2fGyWF0yO'),
    (4, 3, 1, 'Andi Nugraha', 'tenant', 'tenant@tenantcare.example', '$2y$10$POSLE4j2kdSaZNqTlYfbqu3N8mnFmbDJVR.e8ZJSFEbztXKBv2R.2'),
    (5, 3, 2, 'Maya Putri', 'tenant2', 'tenant2@tenantcare.example', '$2y$10$bfFfypBKOb1I/iGxwB7CuuDPUg7nejMhONKxnwmVLjungnara44XS'),
    (6, 3, 3, 'Rizky Hidayat', 'tenant3', 'tenant3@tenantcare.example', '$2y$10$cRcjZ522tXR.qUI9as6IzeFT5xyqW/nenI3Zg4sakvFsVKdQZCcKa');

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

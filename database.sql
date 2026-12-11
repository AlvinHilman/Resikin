-- ============================================================
-- FILE: database.sql — Resikin v3.0 (UAS Edition)
-- Perubahan: Ditambahkan tabel 'ulasan'
-- ============================================================

CREATE DATABASE IF NOT EXISTS resikin_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE resikin_db;

-- ============================================================
-- TABEL: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT(11)      NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    no_hp       VARCHAR(20)  DEFAULT NULL,
    role        ENUM('pelanggan','admin') NOT NULL DEFAULT 'pelanggan',
    avatar      VARCHAR(10)  DEFAULT '👤',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: pesanan
-- ============================================================
CREATE TABLE IF NOT EXISTS pesanan (
    id              INT(11)       NOT NULL AUTO_INCREMENT,
    user_id         INT(11)       DEFAULT NULL,
    nama_pelanggan  VARCHAR(100)  NOT NULL,
    no_hp           VARCHAR(20)   NOT NULL,
    alamat          TEXT          NOT NULL,
    jenis_layanan   VARCHAR(100)  NOT NULL,
    tanggal_pesan   DATE          NOT NULL,
    total_harga     DECIMAL(12,2) NOT NULL,
    catatan         TEXT          DEFAULT NULL,
    status_pesanan  ENUM('Menunggu','Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_id (user_id),
    KEY idx_status  (status_pesanan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL: ulasan  ← BARU (Bagian 4 UAS)
-- Menyimpan rating & komentar untuk pesanan yang sudah Selesai
-- ============================================================
-- ============================================================
-- TABEL: ulasan  ← BARU (Bagian 4 UAS)
-- ============================================================
CREATE TABLE IF NOT EXISTS ulasan (
    id          INT(11)      NOT NULL AUTO_INCREMENT,
    user_id     INT(11)      NOT NULL  COMMENT 'FK ke tabel users',
    pesanan_id  INT(11)      NOT NULL  COMMENT 'FK ke tabel pesanan',
    rating      TINYINT(1)   NOT NULL  COMMENT 'Nilai 1-5 bintang' CHECK (rating BETWEEN 1 AND 5),
    komentar    TEXT         DEFAULT NULL  COMMENT 'Komentar opsional dari pelanggan',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- Satu pesanan hanya boleh diulas satu kali oleh satu user
    UNIQUE KEY uq_pesanan_user (pesanan_id, user_id),
    KEY idx_ulasan_user_id    (user_id),
    KEY idx_ulasan_pesanan_id (pesanan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COMMENT='Tabel penyimpanan ulasan/rating dari pelanggan';

-- ============================================================
-- DATA AWAL: Admin (password: admin123)
-- Hash dibuat dengan: password_hash('admin123', PASSWORD_DEFAULT)
-- ============================================================
INSERT INTO users (nama, email, password, no_hp, role, avatar) VALUES
('Administrator',
 'admin@resikin.id',
 '$2y$10$kh4XO1TrMNROALQZAqrhzepjJeniEXOLYocqukODHFPUs9Oy2Lep6',
 '081200000000',
 'admin', '⚙️');

-- ============================================================
-- DATA DEMO: Pesanan & Ulasan contoh
-- (Uncomment jika ingin seeding data awal untuk testing)
-- ============================================================
-- INSERT INTO users (nama,email,password,no_hp,role,avatar) VALUES
-- ('Budi Santoso','budi@email.com','$2y$10$...','08123456789','pelanggan','🧑'),
-- ('Siti Rahayu','siti@email.com','$2y$10$...','08234567890','pelanggan','👩');
--
-- INSERT INTO pesanan (user_id,nama_pelanggan,no_hp,alamat,jenis_layanan,tanggal_pesan,total_harga,status_pesanan)
-- VALUES (2,'Budi Santoso','08123456789','Jl. Mawar No.12 Surabaya','Paket Rumah Tipe 36','2025-07-15',250000,'Selesai'),
--        (3,'Siti Rahayu','08234567890','Jl. Melati No.5 Surabaya','Paket Deep Cleaning','2025-07-20',750000,'Selesai');
--
-- INSERT INTO ulasan (user_id,pesanan_id,rating,komentar) VALUES
-- (2,1,5,'Hasilnya luar biasa! Rumah jadi bersih banget. Petugas ramah dan profesional.'),
-- (3,2,5,'Sangat puas! Sudah langganan 3 bulan, tidak pernah mengecewakan.');

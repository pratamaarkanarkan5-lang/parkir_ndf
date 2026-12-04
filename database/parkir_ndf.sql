-- =====================================================
-- DATABASE UKK RPL 2026/2027 - PAKET 2: APLIKASI PARKIR
-- DBMS : MySQL / MariaDB
-- Level: Admin, Petugas, Owner
-- =====================================================

DROP DATABASE IF EXISTS parkir_ndf;
CREATE DATABASE parkir_ndf CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE parkir_ndf;

-- -----------------------------------------------------
-- 1. Tabel user (CRUD oleh Admin)
-- -----------------------------------------------------
CREATE TABLE tb_user (
    id_user      INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(50)  NOT NULL,
    username     VARCHAR(50)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,
    role         ENUM('admin','petugas','owner') NOT NULL,
    status_aktif TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. Tabel tarif parkir (CRUD oleh Admin)
-- -----------------------------------------------------
CREATE TABLE tb_tarif (
    id_tarif         INT AUTO_INCREMENT PRIMARY KEY,
    jenis_kendaraan  ENUM('motor','mobil','lainnya') NOT NULL UNIQUE,
    tarif_per_jam    DECIMAL(10,0) NOT NULL CHECK (tarif_per_jam >= 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. Tabel area parkir (CRUD oleh Admin)
-- -----------------------------------------------------
CREATE TABLE tb_area_parkir (
    id_area        INT AUTO_INCREMENT PRIMARY KEY,
    nama_area      VARCHAR(50) NOT NULL,
    kapasitas      INT NOT NULL CHECK (kapasitas > 0),
    terisi         INT NOT NULL DEFAULT 0,
    CONSTRAINT chk_terisi CHECK (terisi >= 0 AND terisi <= kapasitas)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. Tabel kendaraan (CRUD oleh Admin)
-- -----------------------------------------------------
CREATE TABLE tb_kendaraan (
    id_kendaraan    INT AUTO_INCREMENT PRIMARY KEY,
    plat_nomor      VARCHAR(15) NOT NULL UNIQUE,
    jenis_kendaraan ENUM('motor','mobil','lainnya') NOT NULL,
    warna           VARCHAR(20),
    pemilik         VARCHAR(50),
    id_user         INT NULL,
    CONSTRAINT fk_kendaraan_user FOREIGN KEY (id_user)
        REFERENCES tb_user(id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. Tabel transaksi parkir (diakses Petugas)
-- -----------------------------------------------------
CREATE TABLE tb_transaksi (
    id_parkir     INT AUTO_INCREMENT PRIMARY KEY,
    id_kendaraan  INT NOT NULL,
    id_tarif      INT NOT NULL,
    id_area       INT NOT NULL,
    id_user       INT NOT NULL,              -- petugas yang melayani
    waktu_masuk   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    waktu_keluar  DATETIME NULL,
    durasi_jam    INT NULL,
    biaya_total   DECIMAL(12,0) NULL,
    status        ENUM('masuk','keluar') NOT NULL DEFAULT 'masuk',
    CONSTRAINT fk_trx_kendaraan FOREIGN KEY (id_kendaraan) REFERENCES tb_kendaraan(id_kendaraan),
    CONSTRAINT fk_trx_tarif     FOREIGN KEY (id_tarif)     REFERENCES tb_tarif(id_tarif),
    CONSTRAINT fk_trx_area      FOREIGN KEY (id_area)      REFERENCES tb_area_parkir(id_area),
    CONSTRAINT fk_trx_user      FOREIGN KEY (id_user)      REFERENCES tb_user(id_user),
    INDEX idx_waktu_masuk (waktu_masuk),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 6. Tabel log aktivitas (diakses Admin)
-- -----------------------------------------------------
CREATE TABLE tb_log_aktivitas (
    id_log     INT AUTO_INCREMENT PRIMARY KEY,
    id_user    INT NULL,
    aktivitas  VARCHAR(255) NOT NULL,
    waktu      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user FOREIGN KEY (id_user)
        REFERENCES tb_user(id_user) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_log_waktu (waktu)
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL
-- Semua password contoh = "password" (hash bcrypt, cek dengan password_verify() di PHP)
-- =====================================================
INSERT INTO tb_user (nama_lengkap, username, password, role) VALUES
('Administrator', 'admin',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Petugas Satu',  'petugas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas'),
('Pemilik Parkir','owner',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner');

INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) VALUES
('motor', 2000),
('mobil', 5000),
('lainnya', 10000);

INSERT INTO tb_area_parkir (nama_area, kapasitas) VALUES
('Area A - Motor', 50),
('Area B - Mobil', 30),
('Area C - Lainnya', 5);

INSERT INTO tb_kendaraan (plat_nomor, jenis_kendaraan, warna, pemilik) VALUES
('AB 1234 CD', 'motor', 'Hitam', 'Budi'),
('AB 5678 EF', 'mobil', 'Putih', 'Siti'),
('AB 9012 GH', 'motor', 'Merah', 'Andi');

-- =====================================================
-- TRIGGER: update jumlah terisi pada area parkir
-- =====================================================
DELIMITER $$

CREATE TRIGGER trg_kendaraan_masuk
AFTER INSERT ON tb_transaksi
FOR EACH ROW
BEGIN
    IF NEW.status = 'masuk' THEN
        UPDATE tb_area_parkir SET terisi = terisi + 1 WHERE id_area = NEW.id_area;
    END IF;
END$$

CREATE TRIGGER trg_kendaraan_keluar
AFTER UPDATE ON tb_transaksi
FOR EACH ROW
BEGIN
    IF OLD.status = 'masuk' AND NEW.status = 'keluar' THEN
        UPDATE tb_area_parkir SET terisi = terisi - 1 WHERE id_area = NEW.id_area;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- CONTOH QUERY (dipanggil dari PHP)
-- =====================================================
-- Login:
--   SELECT * FROM tb_user WHERE username = ? AND status_aktif = 1;
--   (cek password dengan password_verify() di PHP)
--
-- Kendaraan masuk (trigger otomatis menambah kolom terisi):
--   INSERT INTO tb_transaksi (id_kendaraan, id_tarif, id_area, id_user)
--   VALUES (?, ?, ?, ?);
--
-- Kendaraan keluar (hitung durasi & biaya di PHP, trigger otomatis mengurangi terisi):
--   UPDATE tb_transaksi
--      SET waktu_keluar = NOW(), durasi_jam = ?, biaya_total = ?, status = 'keluar'
--    WHERE id_parkir = ?;
--
-- Cetak struk:
--   SELECT t.*, k.plat_nomor, k.jenis_kendaraan, a.nama_area, tf.tarif_per_jam, u.nama_lengkap AS petugas
--     FROM tb_transaksi t
--     JOIN tb_kendaraan   k  ON k.id_kendaraan = t.id_kendaraan
--     JOIN tb_area_parkir a  ON a.id_area      = t.id_area
--     JOIN tb_tarif       tf ON tf.id_tarif    = t.id_tarif
--     JOIN tb_user        u  ON u.id_user      = t.id_user
--    WHERE t.id_parkir = ?;
--
-- Rekap transaksi (Owner) berdasarkan rentang waktu:
--   SELECT DATE(waktu_keluar) AS tanggal, COUNT(*) AS jumlah, SUM(biaya_total) AS pendapatan
--     FROM tb_transaksi
--    WHERE status = 'keluar' AND waktu_keluar BETWEEN ? AND ?
--    GROUP BY DATE(waktu_keluar)
--    ORDER BY tanggal DESC
--    LIMIT 100;
--
-- Log aktivitas (Admin):
--   SELECT l.*, u.username FROM tb_log_aktivitas l
--     LEFT JOIN tb_user u ON u.id_user = l.id_user
--    ORDER BY l.waktu DESC LIMIT 100;

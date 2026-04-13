CREATE DATABASE IF NOT EXISTS db_ukk_siswa_parking;
USE db_ukk_siswa_parking;

CREATE TABLE IF NOT EXISTS tb_ukk_siswa_user (
    id_user INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(50) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    role ENUM('admin','petugas','owner') NOT NULL DEFAULT 'petugas',
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_ukk_siswa_tarif (
    id_tarif INT(11) AUTO_INCREMENT PRIMARY KEY,
    jenis_kendaraan ENUM('motor','mobil','lainnya') NOT NULL,
    tarif_per_jam DECIMAL(10,0) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_ukk_siswa_area_parkir (
    id_area INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama_area VARCHAR(50) NOT NULL,
    kapasitas INT(5) NOT NULL DEFAULT 0,
    terisi INT(5) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_ukk_siswa_kendaraan (
    id_kendaraan INT(11) AUTO_INCREMENT PRIMARY KEY,
    plat_nomor VARCHAR(15) NOT NULL,
    jenis_kendaraan VARCHAR(20) NOT NULL,
    warna VARCHAR(20),
    pemilik VARCHAR(100),
    id_user INT(11),
    FOREIGN KEY (id_user) REFERENCES tb_ukk_siswa_user(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_ukk_siswa_transaksi (
    id_parkir INT(11) AUTO_INCREMENT PRIMARY KEY,
    id_kendaraan INT(11) NOT NULL,
    waktu_masuk DATETIME NOT NULL,
    waktu_keluar DATETIME,
    id_tarif INT(11) NOT NULL,
    durasi_jam INT(5),
    biaya_total DECIMAL(10,0) DEFAULT 0,
    status ENUM('masuk','keluar') NOT NULL DEFAULT 'masuk',
    id_user INT(11),
    id_area INT(11),
    FOREIGN KEY (id_kendaraan) REFERENCES tb_ukk_siswa_kendaraan(id_kendaraan),
    FOREIGN KEY (id_tarif) REFERENCES tb_ukk_siswa_tarif(id_tarif),
    FOREIGN KEY (id_user) REFERENCES tb_ukk_siswa_user(id_user) ON DELETE SET NULL,
    FOREIGN KEY (id_area) REFERENCES tb_ukk_siswa_area_parkir(id_area) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_ukk_siswa_log_aktivitas (
    id_log INT(11) AUTO_INCREMENT PRIMARY KEY,
    id_user INT(11),
    aktivitas VARCHAR(100) NOT NULL,
    waktu_aktivitas DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES tb_ukk_siswa_user(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;


INSERT INTO tb_ukk_siswa_user (nama_lengkap, username, password, role) VALUES
('Administrator', 'admin', MD5('admin123'), 'admin'),
('Petugas Parkir', 'petugas', MD5('petugas123'), 'petugas'),
('Pemilik Parkir', 'owner', MD5('owner123'), 'owner');

INSERT INTO tb_ukk_siswa_tarif (jenis_kendaraan, tarif_per_jam) VALUES
('motor', 2000),
('mobil', 5000),
('lainnya', 3000);

INSERT INTO tb_ukk_siswa_area_parkir (nama_area, kapasitas, terisi) VALUES
('Area A - Motor', 50, 0),
('Area B - Mobil', 20, 0),
('Area C - Umum', 30, 0);

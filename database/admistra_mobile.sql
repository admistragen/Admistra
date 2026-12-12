-- =====================================================================
-- ADMISTRA — skema database bersama (web + 4 aplikasi mobile)
-- Impor lewat phpMyAdmin ke database "admistra" (MariaDB/XAMPP).
-- Aman diimpor ke database lama: hanya MENAMBAH tabel/kolom.
-- Catatan: API (api/index.php) juga membuat semua ini otomatis
-- saat pertama dipanggil, jadi impor ini opsional.
-- Setelah impor file ini, impor juga update_multi_desa.sql (v7).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS admistra CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE admistra;

CREATE TABLE IF NOT EXISTS pengaturan (
  kunci VARCHAR(60) PRIMARY KEY,
  nilai TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS penduduk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nik VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(150) NOT NULL,
  tempat_lahir VARCHAR(100) DEFAULT NULL,
  tanggal_lahir DATE DEFAULT NULL,
  jenis_kelamin ENUM('Laki-laki','Perempuan') DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE penduduk
  ADD COLUMN IF NOT EXISTS pekerjaan VARCHAR(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS status_perkawinan VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS status_ekonomi ENUM('Mampu','Tidak Mampu') DEFAULT 'Mampu',
  ADD COLUMN IF NOT EXISTS status_bantuan ENUM('Menerima','Tidak Menerima') DEFAULT 'Tidak Menerima',
  ADD COLUMN IF NOT EXISTS jenis_bantuan VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS kategori_desil ENUM('Desil 1','Desil 2','Desil 3','Desil 4','Desil 5','Desil 6','Desil 7','Desil 8','Desil 9','Desil 10') NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS uid_nfc VARCHAR(64) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS no_kk VARCHAR(20) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS agama VARCHAR(30) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS rt VARCHAR(5) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS rw VARCHAR(5) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS golongan_darah VARCHAR(5) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS kewarganegaraan VARCHAR(10) DEFAULT 'WNI',
  ADD COLUMN IF NOT EXISTS foto_wajah VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS wajah_data MEDIUMTEXT NULL,
  ADD COLUMN IF NOT EXISTS wajah_diperbarui DATETIME NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS foto_diperbarui DATETIME NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE penduduk MODIFY jenis_bantuan VARCHAR(255) NULL DEFAULT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uid_nfc ON penduduk (uid_nfc);

CREATE TABLE IF NOT EXISTS template_surat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_template VARCHAR(150) NOT NULL,
  jenis_surat VARCHAR(100) NOT NULL,
  isi_template MEDIUMTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE template_surat
  ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS dibuat_oleh INT NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS diubah_oleh INT NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS surat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nomor_surat VARCHAR(100) DEFAULT NULL UNIQUE,
  penduduk_id INT DEFAULT NULL,
  template_id INT DEFAULT NULL,
  dibuat_oleh INT DEFAULT NULL,
  jenis_surat VARCHAR(150) DEFAULT NULL,
  isi_surat LONGTEXT DEFAULT NULL,
  status ENUM('diproses','berhasil','ditolak') NOT NULL DEFAULT 'diproses',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE surat
  ADD COLUMN IF NOT EXISTS alasan_tolak VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS sumber VARCHAR(20) NOT NULL DEFAULT 'web',
  ADD COLUMN IF NOT EXISTS perangkat_id INT NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS jumlah_cetak INT NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'sekdes',
  jabatan VARCHAR(100) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'sekdes';
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS telepon VARCHAR(30) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS last_login DATETIME NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS foto VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS foto_diperbarui DATETIME NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS sesi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  aplikasi VARCHAR(20) NOT NULL,
  perangkat_info VARCHAR(150) NULL,
  ip VARCHAR(45) NULL,
  dicabut TINYINT(1) NOT NULL DEFAULT 0,
  last_seen DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS perangkat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jenis VARCHAR(20) NOT NULL DEFAULT 'kios',
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  lokasi VARCHAR(150) NULL,
  pin_hash VARCHAR(255) NOT NULL,
  token_hash CHAR(64) NULL UNIQUE,
  info VARCHAR(150) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  last_seen DATETIME NULL,
  diaktivasi_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tiket_kios (
  tiket_hash CHAR(64) PRIMARY KEY,
  perangkat_id INT NOT NULL,
  penduduk_id INT NOT NULL,
  skor DECIMAL(5,3) NULL,
  kadaluarsa DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS log_aktivitas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  aktor_tipe VARCHAR(10) NOT NULL DEFAULT 'user',
  aktor_id INT NOT NULL DEFAULT 0,
  aktor_nama VARCHAR(150) NULL,
  aksi VARCHAR(60) NOT NULL,
  keterangan VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY aksi (aksi),
  KEY created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun bawaan prototipe (GANTI kata sandi setelah masuk)
--   pusat / pusat123   -> aplikasi ADMISTRA Pusat
--   sekdes / sekdes123 -> aplikasi ADMISTRA Sekdes
--   kades / kades123   -> aplikasi ADMISTRA Kades
INSERT IGNORE INTO users (nama, username, password, role, jabatan, aktif) VALUES
  ('Admin Pusat Capil', 'pusat',  '$2y$10$oarXW8LeTA5vD.AnzeuCneKEK4myywZeX1Mk05MFtOUXPjx1ztw2G', 'admin_pusat', 'Admin Pusat', 1),
  ('Sekretaris Desa',   'sekdes', '$2y$10$UPdX4mcOUTgA.qpKZq91wu3NOHhQYK0iJYpEcIYaKGZqdXWE9wZfK', 'sekdes',      'Sekretaris Desa', 1),
  ('Kepala Desa',       'kades',  '$2y$10$6lnS8qjOtMvBkmWp7kSDMe0JN2N1jbSYC8RYt0f5onYYuAYu6A5l6', 'kades',       'Kepala Desa', 1);

-- Kios bawaan: kode KIOS-01, PIN 123456
INSERT IGNORE INTO perangkat (jenis, kode, nama, lokasi, pin_hash) VALUES
  ('kios', 'KIOS-01', 'Kios Balai Desa', 'Balai desa, dekat loket', '$2y$10$sLmkdE.P13IciuDidwcP9OkCki0dwqtXk3b3LU92cuWLfNEPKVuzq');

INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
  ('nama_desa', 'Desa Sukamaju'), ('kecamatan', 'Kecamatan Sukamaju'),
  ('kabupaten', 'Kabupaten Lampung Selatan'), ('alamat_kantor', 'Jl. Raya Desa No. 1'),
  ('nama_kades', 'Kepala Desa'), ('kode_surat', '470'), ('ambang_wajah', '0.82');

-- =====================================================================
-- ADMISTRA v7 — pembaruan MULTI-DESA (admin pusat = admin kabupaten)
-- Impor lewat phpMyAdmin ke database "admistra" (MariaDB/XAMPP).
-- OPSIONAL: API membuat perubahan ini otomatis saat pertama dibuka.
-- Aman diimpor berulang; data lama tidak dihapus.
-- =====================================================================

USE admistra;

CREATE TABLE IF NOT EXISTS desa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NULL,
  nama VARCHAR(120) NOT NULL,
  kecamatan VARCHAR(120) NULL,
  alamat_kantor VARCHAR(200) NULL,
  nama_kades VARCHAR(150) NULL,
  kode_surat VARCHAR(20) NOT NULL DEFAULT '470',
  telepon VARCHAR(30) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kolom desa_id di semua tabel data
ALTER TABLE penduduk       ADD COLUMN IF NOT EXISTS desa_id INT NULL DEFAULT NULL, ADD KEY IF NOT EXISTS desa_id (desa_id);
ALTER TABLE surat          ADD COLUMN IF NOT EXISTS desa_id INT NULL DEFAULT NULL, ADD KEY IF NOT EXISTS desa_id (desa_id);
ALTER TABLE template_surat ADD COLUMN IF NOT EXISTS desa_id INT NULL DEFAULT NULL, ADD KEY IF NOT EXISTS desa_id (desa_id);
ALTER TABLE users          ADD COLUMN IF NOT EXISTS desa_id INT NULL DEFAULT NULL, ADD KEY IF NOT EXISTS desa_id (desa_id);
ALTER TABLE perangkat      ADD COLUMN IF NOT EXISTS desa_id INT NULL DEFAULT NULL, ADD KEY IF NOT EXISTS desa_id (desa_id);
ALTER TABLE log_aktivitas  ADD COLUMN IF NOT EXISTS desa_id INT NULL DEFAULT NULL, ADD KEY IF NOT EXISTS desa_id (desa_id);

-- Nomor surat cukup unik di dalam satu desa
ALTER TABLE surat DROP INDEX IF EXISTS nomor_surat;
ALTER TABLE surat ADD UNIQUE KEY IF NOT EXISTS desa_nomor (desa_id, nomor_surat);

-- Desa pertama dari pengaturan lama (bila belum ada desa sama sekali)
INSERT INTO desa (nama, kecamatan, alamat_kantor, nama_kades, kode_surat)
SELECT
  COALESCE((SELECT nilai FROM pengaturan WHERE kunci = 'nama_desa'), 'Desa Sukamaju'),
  COALESCE((SELECT nilai FROM pengaturan WHERE kunci = 'kecamatan'), 'Kecamatan Sukamaju'),
  COALESCE((SELECT nilai FROM pengaturan WHERE kunci = 'alamat_kantor'), 'Jl. Raya Desa No. 1'),
  COALESCE((SELECT nilai FROM pengaturan WHERE kunci = 'nama_kades'), 'Kepala Desa'),
  COALESCE((SELECT nilai FROM pengaturan WHERE kunci = 'kode_surat'), '470')
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM desa);

-- Semua data lama dimasukkan ke desa pertama
SET @desa1 = (SELECT MIN(id) FROM desa);
UPDATE penduduk       SET desa_id = @desa1 WHERE desa_id IS NULL;
UPDATE surat          SET desa_id = @desa1 WHERE desa_id IS NULL;
UPDATE template_surat SET desa_id = @desa1 WHERE desa_id IS NULL;
UPDATE perangkat      SET desa_id = @desa1 WHERE desa_id IS NULL;
UPDATE users          SET desa_id = @desa1 WHERE desa_id IS NULL AND role IN ('sekdes','admin','kades');

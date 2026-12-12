-- =====================================================================
-- ADMISTRA — AKUN & DATA DEMO untuk juri
-- Cara pakai (phpMyAdmin): pilih database ADMISTRA Anda → tab Impor →
-- pilih berkas ini → Kirim.  Aman diimpor berulang.
-- PENTING: buka website sekali dulu (mis. halaman /panel/) supaya
-- tabel & kolom otomatis dibuat oleh sistem, baru impor berkas ini.
--
-- Semua akun demo kata sandinya: Demo@2026
--   demo.sekdes  → Sekretaris Desa  (Pekon Demo ADMISTRA)
--   demo.kades   → Kepala Desa      (Pekon Demo ADMISTRA)
--   demo.admin   → Admin Kabupaten  (melihat semua desa)
-- Data warga demo memakai NIK berawalan 18109999 (fiktif).
-- =====================================================================

INSERT INTO desa (kode, nama, kecamatan, alamat_kantor, nama_kades, kode_surat, aktif)
VALUES ('DEMO', 'Pekon Demo ADMISTRA', 'Kecamatan Demo', 'Jl. Balai Pekon No. 1', 'Budi Santoso', '470', 1)
ON DUPLICATE KEY UPDATE aktif = 1, id = LAST_INSERT_ID(id);
SET @desa_demo = LAST_INSERT_ID();

INSERT INTO users (nama, username, password, role, jabatan, aktif, desa_id) VALUES
 ('Sekretaris Pekon Demo', 'demo.sekdes', '$2y$10$Jmu2ytp038Np3AWmcawg8OmSFlbGJZcZy/rFwxvPmQ6wMWo7XJne2', 'sekdes', 'Sekretaris Desa', 1, @desa_demo),
 ('Budi Santoso',          'demo.kades',  '$2y$10$9j3tpfTE3YmSUb4VSIe5hu2UtTBWKwO7MPy2Oik3SI/HcX7VYEQk.', 'kades',  'Kepala Desa',     1, @desa_demo),
 ('Admin Kabupaten Demo',  'demo.admin',  '$2y$10$.v5VplBOUyrlq6Xmqnq39OX9vDUOSe8r8o0EogMg7Iq2usHud.iou', 'admin_pusat', 'Admin Kabupaten', 1, NULL)
ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role), jabatan = VALUES(jabatan),
 aktif = 1, desa_id = VALUES(desa_id);

INSERT INTO penduduk (nik, no_kk, nama, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, alamat, rt, rw,
  pekerjaan, status_perkawinan, kewarganegaraan, status_ekonomi, status_bantuan, jenis_bantuan, kategori_desil, desa_id) VALUES
 ('1810999901010001', '1810999901010000', 'Andi Pratama',   'Pringsewu', '1995-04-12', 'Laki-laki', 'Islam',   'Dusun I Pekon Demo', '001', '001', 'Wiraswasta',      'Belum Kawin', 'WNI', 'Mampu',       'Tidak Menerima', NULL,        'Desil 6', @desa_demo),
 ('1810999901010002', '1810999901010000', 'Siti Rahmawati', 'Pringsewu', '1988-09-03', 'Perempuan', 'Islam',   'Dusun I Pekon Demo', '001', '001', 'Mengurus Rumah Tangga', 'Kawin', 'WNI', 'Tidak Mampu', 'Menerima',  'PKH, BPNT', 'Desil 2', @desa_demo),
 ('1810999901010003', '1810999901010003', 'Joko Susilo',    'Lampung',   '1975-01-20', 'Laki-laki', 'Islam',   'Dusun II Pekon Demo','002', '001', 'Petani',          'Kawin',       'WNI', 'Tidak Mampu', 'Menerima',  'BLT, PBI-JK',  'Desil 1', @desa_demo),
 ('1810999901010004', '1810999901010004', 'Maria Lestari',  'Metro',     '1999-12-01', 'Perempuan', 'Katolik', 'Dusun II Pekon Demo','002', '002', 'Karyawan Swasta', 'Belum Kawin', 'WNI', 'Mampu',       'Tidak Menerima', NULL,        'Desil 8', @desa_demo),
 ('1810999901010005', '1810999901010003', 'Rizky Saputra',  'Pringsewu', '2008-06-15', 'Laki-laki', 'Islam',   'Dusun II Pekon Demo','002', '001', 'Pelajar/Mahasiswa','Belum Kawin', 'WNI', 'Tidak Mampu', 'Menerima',  'PIP',       'Desil 1', @desa_demo)
ON DUPLICATE KEY UPDATE desa_id = VALUES(desa_id);

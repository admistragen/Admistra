-- ADMISTRA: desil kesejahteraan & beberapa jenis bantuan (opsional, kolom juga dibuat otomatis)
ALTER TABLE penduduk ADD COLUMN IF NOT EXISTS kategori_desil ENUM('Desil 1','Desil 2','Desil 3','Desil 4','Desil 5','Desil 6','Desil 7','Desil 8','Desil 9','Desil 10') NULL DEFAULT NULL;
ALTER TABLE penduduk MODIFY jenis_bantuan VARCHAR(255) NULL DEFAULT NULL;

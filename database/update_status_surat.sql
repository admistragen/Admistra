-- ADMISTRA: kolom alasan penolakan surat (opsional, kolom juga dibuat otomatis)
ALTER TABLE surat ADD COLUMN alasan_tolak VARCHAR(255) NULL DEFAULT NULL AFTER status;

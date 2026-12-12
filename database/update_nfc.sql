-- ADMISTRA — tambahan kolom kartu NFC (opsional)
-- Kolom ini juga dibuat otomatis saat halaman Data penduduk atau kios dibuka.
ALTER TABLE `penduduk` ADD COLUMN `uid_nfc` VARCHAR(64) NULL DEFAULT NULL;
ALTER TABLE `penduduk` ADD UNIQUE KEY `uid_nfc` (`uid_nfc`);

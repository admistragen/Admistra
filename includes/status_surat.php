<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Status surat (selesai / diproses / ditolak)
|--------------------------------------------------------------------------
| Menyiapkan kolom alasan_tolak secara otomatis bila belum ada,
| sehingga tidak perlu mengimpor ulang database.
*/

if (!function_exists('surat_siapkan_status')) {

    function surat_siapkan_status(mysqli $conn)
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;

        $cek = $conn->query("SHOW COLUMNS FROM surat LIKE 'alasan_tolak'");
        if ($cek && $cek->num_rows === 0) {
            $conn->query("ALTER TABLE surat ADD COLUMN alasan_tolak VARCHAR(255) NULL DEFAULT NULL AFTER status");
        }
    }
}

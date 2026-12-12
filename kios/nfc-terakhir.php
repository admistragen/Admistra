<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Tap terbaru dari pemindai ESP32
|--------------------------------------------------------------------------
| Dipanggil halaman kios tiap 1 detik (5 detik bila pemindai tidak online).
| Balasan: {"online":true,"nama":"Pemindai Kios 1","ada_pemindai":true,
|           "tap":{"uid":"04A21B9F"} | null}
| Tap hanya berlaku 12 detik dan hanya diambil satu kali.
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/nfc.php';
    $conn->query("SET time_zone = '+07:00'");
    nfc_alat_siapkan($conn);

    $r = $conn->query("SELECT nama FROM nfc_pemindai
                       WHERE terakhir_aktif > NOW() - INTERVAL " . NFC_BATAS_ONLINE . " SECOND
                       ORDER BY terakhir_aktif DESC LIMIT 1");
    $alat = $r ? $r->fetch_assoc() : null;
    $jumlah = (int)$conn->query("SELECT COUNT(*) AS n FROM nfc_pemindai")->fetch_assoc()['n'];

    $tap = null;
    $r = $conn->query("SELECT id, uid FROM nfc_tap
                       WHERE dipakai = 0 AND created_at > NOW() - INTERVAL " . NFC_BATAS_TAP . " SECOND
                       ORDER BY id DESC LIMIT 1");
    $baris = $r ? $r->fetch_assoc() : null;
    if ($baris) {
        $id = (int)$baris['id'];
        $conn->query("UPDATE nfc_tap SET dipakai = 1 WHERE dipakai = 0 AND id <= $id");
        /* Bila tap sudah diambil kios lain lebih dulu, abaikan */
        if ($conn->affected_rows > 0) {
            $tap = ['uid' => $baris['uid']];
        }
    }

    echo json_encode([
        'online'       => (bool)$alat,
        'nama'         => $alat['nama'] ?? null,
        'ada_pemindai' => $jumlah > 0,
        'tap'          => $tap,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['online' => false, 'tap' => null, 'pesan' => $e->getMessage()]);
}

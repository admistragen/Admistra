<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Detak (heartbeat) pemindai ESP32, dikirim tiap 30 detik
|--------------------------------------------------------------------------
| POST api/nfc-heartbeat.php   Header X-Device-Key   Isi: versi=..&rssi=..
| Pemindai tampil "Online" di panel bila detak terakhir <= 75 detik.
*/

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/nfc.php';
    $conn->query("SET time_zone = '+07:00'");
    nfc_alat_siapkan($conn);

    $alat = nfc_pemindai_dari_kunci($conn);
    if (!$alat) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'pesan' => 'Kunci pemindai salah.']);
        exit;
    }

    $info = [];
    if (!empty($_POST['versi'])) {
        $info[] = 'Firmware ' . preg_replace('/[^0-9A-Za-z.\-]/', '', $_POST['versi']);
    }
    if (isset($_POST['rssi']) && $_POST['rssi'] !== '') {
        $info[] = 'Sinyal ' . (int)$_POST['rssi'] . ' dBm';
    }
    nfc_detak($conn, (int)$alat['id'], implode(' · ', $info));

    echo json_encode(['ok' => true, 'nama' => $alat['nama']], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'pesan' => 'Kesalahan server: ' . $e->getMessage()]);
}

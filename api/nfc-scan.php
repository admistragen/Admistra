<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Penerima tap dari pemindai ESP32 + RC522
|--------------------------------------------------------------------------
| POST api/nfc-scan.php
|   Header : X-Device-Key: <kunci pemindai>   (atau isian kunci=...)
|   Isi    : uid=04A21B9F
| Kode balasan (dibaca firmware untuk lampu/buzzer):
|   200 dikenali · 201 didaftarkan · 404 tidak dikenal
|   409 kartu milik warga lain · 401 kunci salah · 400 UID tidak valid
*/

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function nfc_jawab(int $kode, array $isi)
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    nfc_jawab(405, ['ok' => false, 'pesan' => 'Gunakan POST.']);
}

try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/nfc.php';
    $conn->query("SET time_zone = '+07:00'");
    nfc_alat_siapkan($conn);

    $alat = nfc_pemindai_dari_kunci($conn);
    if (!$alat) {
        nfc_jawab(401, ['ok' => false, 'status' => 'kunci_salah', 'pesan' => 'Kunci pemindai salah. Samakan DEVICE_KEY di firmware dengan kunci di menu Pemindai NFC.']);
    }
    nfc_detak($conn, (int)$alat['id']);

    [$kode, $status, $pesan, $nama] = nfc_proses_tap($conn, (int)$alat['id'], (string)($_POST['uid'] ?? ''));
    nfc_jawab($kode, ['ok' => $kode < 300, 'status' => $status, 'pesan' => $pesan, 'nama' => $nama]);
} catch (Throwable $e) {
    nfc_jawab(500, ['ok' => false, 'status' => 'galat', 'pesan' => 'Kesalahan server: ' . $e->getMessage()]);
}

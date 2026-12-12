<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Cek kartu NFC
|--------------------------------------------------------------------------
| POST kode=<UID kartu atau NIK>
| Balasan JSON: {"ok":true,"nik":"..."} atau {"ok":false,"pesan":"..."}
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/nfc.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);
    exit;
}

nfc_siapkan($conn);

$kode = $_POST['kode'] ?? '';
$nik = nfc_cari_nik($conn, $kode);

if ($nik) {
    echo json_encode(['ok' => true, 'nik' => $nik]);
} else {
    echo json_encode([
        'ok' => false,
        'pesan' => 'Kartu belum terdaftar. Silakan masukkan NIK secara manual atau daftarkan kartu di loket.',
    ]);
}

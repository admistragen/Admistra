<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA API — Pemindai NFC ESP32 (khusus Admin Pusat)
|--------------------------------------------------------------------------
| nfc/alat            GET  : daftar pemindai + 15 tap terakhir
| nfc/alat/simpan     POST : tambah / ubah pemindai (id, nama, lokasi)
| nfc/alat/kunci      POST : buat kunci baru (id)
| nfc/alat/hapus      POST : hapus pemindai (id)
| nfc/alat/uji        POST : tap tiruan tanpa alat (uid)
| nfc/daftar/mulai    POST : mode daftar 60 dtk untuk warga (id penduduk)
| nfc/daftar/status   GET  : status mode daftar (id)
| nfc/daftar/batal    POST : batalkan mode daftar (id)
*/

function nfc_siap_api()
{
    global $conn;
    nfc_alat_siapkan($conn);
}

/** Tebakan IP laptop server di jaringan WiFi (untuk SERVER_API firmware) */
function nfc_ip_server(): string
{
    $kandidat = [];
    $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    $kandidat[] = $host;
    $kandidat[] = $_SERVER['SERVER_ADDR'] ?? '';
    $kandidat[] = @gethostbyname(gethostname());
    foreach ($kandidat as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !preg_match('/^127\./', $ip)) {
            return $ip;
        }
    }
    return '';
}

function nfc_bentuk_alat(array $a): array
{
    $detik = $a['terakhir_aktif'] ? (time() - strtotime($a['terakhir_aktif'])) : null;
    return [
        'id'             => (int)$a['id'],
        'nama'           => $a['nama'],
        'lokasi'         => $a['lokasi'],
        'kunci'          => $a['kunci'],
        'ip'             => $a['ip'],
        'info'           => $a['info'],
        'terakhir_aktif' => $a['terakhir_aktif'],
        'online'         => $detik !== null && $detik <= NFC_BATAS_ONLINE,
    ];
}

function r_nfc_alat()
{
    wajib_peran(PERAN_PUSAT);
    nfc_siap_api();

    $alat = array_map('nfc_bentuk_alat', semua("SELECT * FROM nfc_pemindai ORDER BY id"));
    $tap = semua("
        SELECT t.id, t.uid, t.status, t.created_at, p.nama AS warga, p.nik, a.nama AS alat
        FROM nfc_tap t
        LEFT JOIN penduduk p ON p.id = t.penduduk_id
        LEFT JOIN nfc_pemindai a ON a.id = t.pemindai_id
        ORDER BY t.id DESC LIMIT 15
    ");
    $ip = nfc_ip_server();
    $dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admistra/api/index.php'))), '/');

    balas([
        'pemindai'   => $alat,
        'tap'        => $tap,
        'ip_server'  => $ip,
        'server_api' => $ip ? 'http://' . $ip . $dir . '/api' : '',
        'jalur_api'  => $dir . '/api',
    ]);
}

function r_nfc_alat_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    $id = (int)ambil('id');
    $nama = trim((string)ambil('nama'));
    $lokasi = trim((string)ambil('lokasi'));
    if ($nama === '') {
        gagal('Nama pemindai wajib diisi.');
    }
    if ($id) {
        jalankan("UPDATE nfc_pemindai SET nama = ?, lokasi = ? WHERE id = ?", [$nama, $lokasi, $id]);
        catat('ubah_pemindai_nfc', $nama, $u);
    } else {
        jalankan("INSERT INTO nfc_pemindai (nama, lokasi, kunci) VALUES (?, ?, ?)", [$nama, $lokasi, nfc_kunci_baru()]);
        catat('tambah_pemindai_nfc', $nama, $u);
    }
    balas(null);
}

function r_nfc_alat_kunci()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    $id = (int)ambil('id');
    $kunci = nfc_kunci_baru();
    jalankan("UPDATE nfc_pemindai SET kunci = ? WHERE id = ?", [$kunci, $id]);
    catat('kunci_pemindai_nfc', 'Pemindai #' . $id, $u);
    balas(['kunci' => $kunci]);
}

function r_nfc_alat_hapus()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    $id = (int)ambil('id');
    jalankan("DELETE FROM nfc_pemindai WHERE id = ?", [$id]);
    catat('hapus_pemindai_nfc', 'Pemindai #' . $id, $u);
    balas(null);
}

function r_nfc_alat_uji()
{
    global $conn;
    wajib_post();
    wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    $uid = (string)ambil('uid');
    [$kode, $status, $pesan, $nama] = nfc_proses_tap($conn, null, $uid);
    if ($kode === 400) {
        gagal($pesan);
    }
    balas(['status' => $status, 'pesan' => $pesan, 'nama' => $nama]);
}

function r_nfc_daftar_mulai()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    $pid = (int)ambil('id');
    $p = satu("SELECT id, nama FROM penduduk WHERE id = ?", [$pid]);
    if (!$p) {
        gagal('Warga tidak ditemukan.', 404);
    }
    jalankan("UPDATE nfc_mode_daftar SET selesai = 3 WHERE selesai = 0");
    jalankan("INSERT INTO nfc_mode_daftar (penduduk_id, oleh, berakhir, created_at) VALUES (?, ?, NOW() + INTERVAL " . NFC_LAMA_DAFTAR . " SECOND, NOW())", [$pid, (int)$u['id']]);
    $id = (int)nilai("SELECT MAX(id) FROM nfc_mode_daftar");
    $online = (int)nilai("SELECT COUNT(*) FROM nfc_pemindai WHERE terakhir_aktif > NOW() - INTERVAL " . NFC_BATAS_ONLINE . " SECOND");
    balas(['id' => $id, 'detik' => NFC_LAMA_DAFTAR, 'pemindai_online' => $online]);
}

function r_nfc_daftar_status()
{
    $u = wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    $d = satu("SELECT d.*, GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), d.berakhir)) AS sisa FROM nfc_mode_daftar d WHERE d.id = ?", [(int)ambil('id')]);
    if (!$d) {
        gagal('Mode daftar tidak ditemukan.', 404);
    }
    $selesai = (int)$d['selesai'];
    if ($selesai === 0 && (int)$d['sisa'] <= 0) {
        $selesai = 4; /* waktu habis */
    }
    if ($selesai === 1) {
        catat('daftar_nfc', 'Penduduk #' . $d['penduduk_id'] . ' · ' . $d['uid'] . ' (pemindai ESP32)', $u);
    }
    $online = (int)nilai("SELECT COUNT(*) FROM nfc_pemindai WHERE terakhir_aktif > NOW() - INTERVAL " . NFC_BATAS_ONLINE . " SECOND");
    balas([
        'keadaan'         => [0 => 'menunggu', 1 => 'berhasil', 2 => 'milik_lain', 3 => 'batal', 4 => 'habis'][$selesai] ?? 'batal',
        'sisa'            => (int)$d['sisa'],
        'uid'             => $d['uid'],
        'pesan'           => $d['pesan'],
        'pemindai_online' => $online,
    ]);
}

function r_nfc_daftar_batal()
{
    wajib_post();
    wajib_peran(PERAN_PUSAT);
    nfc_siap_api();
    jalankan("UPDATE nfc_mode_daftar SET selesai = 3 WHERE id = ? AND selesai = 0", [(int)ambil('id')]);
    balas(null);
}

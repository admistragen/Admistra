<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA API — Inti (koneksi, balasan JSON, autentikasi, log)
|--------------------------------------------------------------------------
| Dipakai bersama oleh 4 aplikasi mobile:
|   kios   -> header X-Kios-Token   (perangkat kios yang diaktivasi admin pusat)
|   sekdes -> header X-Admistra-Token (role: sekdes / admin lama)
|   kades  -> header X-Admistra-Token (role: kades)
|   pusat  -> header X-Admistra-Token (role: admin_pusat)
| Header khusus dipakai (bukan Authorization) karena Apache di XAMPP
| sering membuang header Authorization.
*/

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Admistra-Token, X-Kios-Token, X-Kios-Tiket');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../config/database.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'pesan' => 'Database tidak dapat dihubungi. Periksa config/database.php dan pastikan MySQL di XAMPP menyala.']);
    exit;
}

$conn->query("SET time_zone = '+07:00'");

/** Batas dianggap "online": aktivitas terakhir dalam 120 detik */
const BATAS_ONLINE_DETIK = 120;

/* ---------------------------------------------------------------
   Balasan
--------------------------------------------------------------- */

function balas($data = null, int $kode = 200)
{
    http_response_code($kode);
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function gagal(string $pesan, int $kode = 400, array $tambahan = [])
{
    http_response_code($kode);
    echo json_encode(array_merge(['ok' => false, 'pesan' => $pesan], $tambahan), JSON_UNESCAPED_UNICODE);
    exit;
}

/** Ambil masukan dari JSON body, POST form, atau GET */
function masukan(): array
{
    static $data = null;
    if ($data !== null) {
        return $data;
    }
    $data = $_GET;
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($tipe, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $data = array_merge($data, $json);
        }
    } else {
        $data = array_merge($data, $_POST);
    }
    return $data;
}

function ambil(string $kunci, $bawaan = '')
{
    $d = masukan();
    if (!array_key_exists($kunci, $d) || $d[$kunci] === null) {
        return $bawaan;
    }
    return is_string($d[$kunci]) ? trim($d[$kunci]) : $d[$kunci];
}

function wajib_post()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        gagal('Metode tidak diizinkan.', 405);
    }
}

/* ---------------------------------------------------------------
   Query ringkas
--------------------------------------------------------------- */

function q(string $sql, array $param = [])
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($param) {
        $tipe = '';
        foreach ($param as $p) {
            $tipe .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    return $stmt;
}

function semua(string $sql, array $param = []): array
{
    $stmt = q($sql, $param);
    $hasil = $stmt->get_result();
    $baris = $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $baris;
}

function satu(string $sql, array $param = [])
{
    $b = semua($sql, $param);
    return $b[0] ?? null;
}

function nilai(string $sql, array $param = [])
{
    $b = satu($sql, $param);
    return $b ? reset($b) : null;
}

function jalankan(string $sql, array $param = []): int
{
    global $conn;
    $stmt = q($sql, $param);
    $id = $conn->insert_id;
    $stmt->close();
    return (int)$id;
}

/* ---------------------------------------------------------------
   Pengaturan desa (tabel kunci-nilai)
--------------------------------------------------------------- */

function pengaturan(): array
{
    static $p = null;
    if ($p !== null) {
        return $p;
    }
    /* Pengaturan tingkat kabupaten (berlaku untuk semua desa) */
    $p = [
        'kabupaten'    => 'Kabupaten Pringsewu',
        'ambang_wajah' => '0.82',
    ];
    foreach (semua("SELECT kunci, nilai FROM pengaturan") as $b) {
        $p[$b['kunci']] = $b['nilai'];
    }
    return $p;
}

/**
 * Data satu desa untuk kop surat & laporan.
 * Kunci: nama_desa, kecamatan, kabupaten, alamat_kantor, nama_kades, kode_surat
 */
function desa_data($id): array
{
    static $cache = [];
    $id = (int)$id;
    if (isset($cache[$id])) {
        return $cache[$id];
    }
    $kab = pengaturan()['kabupaten'];
    $d = $id ? satu("SELECT * FROM desa WHERE id = ?", [$id]) : null;
    $cache[$id] = [
        'id'            => $id,
        'nama_desa'     => $d['nama'] ?? 'Semua desa',
        'kecamatan'     => $d['kecamatan'] ?? '',
        'kabupaten'     => $kab,
        'alamat_kantor' => $d['alamat_kantor'] ?? '',
        'nama_kades'    => $d['nama_kades'] ?? 'Kepala Desa',
        'kode_surat'    => ($d['kode_surat'] ?? '') ?: '470',
    ];
    return $cache[$id];
}

/* ---------------------------------------------------------------
   Autentikasi pengguna (sekdes / kades / admin pusat)
--------------------------------------------------------------- */

/** Peran yang boleh masuk ke tiap aplikasi */
function peran_aplikasi(string $aplikasi): array
{
    return [
        'sekdes' => ['sekdes', 'admin'],
        'kades'  => ['kades'],
        'pusat'  => ['admin_pusat'],
        // Aplikasi petugas: satu aplikasi untuk sekdes, kades, dan admin kabupaten
        'petugas' => ['sekdes', 'admin', 'kades', 'admin_pusat'],
        // Panel web: satu halaman masuk untuk ketiga peran
        'web'    => ['sekdes', 'admin', 'kades', 'admin_pusat'],
    ][$aplikasi] ?? [];
}

function label_peran(string $role): string
{
    return [
        'sekdes'      => 'Sekretaris Desa',
        'admin'       => 'Sekretaris Desa',
        'kades'       => 'Kepala Desa',
        'admin_pusat' => 'Admin Pusat',
    ][$role] ?? ucfirst($role);
}

function token_baru(): string
{
    return bin2hex(random_bytes(32));
}

/** Pengguna yang sedang masuk (atau null) */
function pengguna()
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    $u = null;
    $token = $_SERVER['HTTP_X_ADMISTRA_TOKEN'] ?? '';
    if ($token === '') {
        return null;
    }
    $sesi = satu("
        SELECT s.id AS sesi_id, s.aplikasi, u.id, u.nama, u.username, u.role, u.jabatan, u.aktif, u.telepon, u.foto, u.foto_diperbarui,
               u.desa_id, d.nama AS desa_nama, d.aktif AS desa_aktif
        FROM sesi s JOIN users u ON u.id = s.user_id LEFT JOIN desa d ON d.id = u.desa_id
        WHERE s.token_hash = ? AND s.dicabut = 0
        LIMIT 1
    ", [hash('sha256', $token)]);

    if (!$sesi) {
        gagal('Sesi berakhir. Silakan masuk kembali.', 401, ['kode' => 'SESI_HABIS']);
    }
    if ((int)$sesi['aktif'] !== 1) {
        gagal('Akun Anda dinonaktifkan oleh admin pusat.', 401, ['kode' => 'AKUN_NONAKTIF']);
    }
    if ($sesi['role'] !== 'admin_pusat' && $sesi['desa_id'] && (int)$sesi['desa_aktif'] !== 1) {
        gagal('Desa Anda sedang dinonaktifkan oleh admin pusat.', 401, ['kode' => 'AKUN_NONAKTIF']);
    }

    jalankan("UPDATE sesi SET last_seen = NOW(), ip = ? WHERE id = ?", [$_SERVER['REMOTE_ADDR'] ?? '', (int)$sesi['sesi_id']]);
    $u = $sesi;
    return $u;
}

/** Wajib masuk dengan salah satu peran */
function wajib_peran(array $peran): array
{
    $u = pengguna();
    if (!$u) {
        gagal('Silakan masuk terlebih dahulu.', 401, ['kode' => 'BELUM_MASUK']);
    }
    if (!in_array($u['role'], $peran, true)) {
        gagal('Anda tidak memiliki akses ke fitur ini.', 403);
    }
    return $u;
}

const PERAN_SEKDES = ['sekdes', 'admin'];
const PERAN_KADES  = ['kades'];
const PERAN_PUSAT  = ['admin_pusat'];
const PERAN_SEMUA  = ['sekdes', 'admin', 'kades', 'admin_pusat'];

/* ---------------------------------------------------------------
   Lingkup desa
   - Sekdes & kades: SELALU desa akunnya sendiri.
   - Admin pusat (kabupaten): semua desa, atau satu desa bila
     mengirim parameter desa_id.
--------------------------------------------------------------- */

function adalah_pusat(array $u): bool
{
    return in_array($u['role'], PERAN_PUSAT, true);
}

function desa_lingkup(array $u): ?int
{
    if (adalah_pusat($u)) {
        $d = (int)ambil('desa_id', 0);
        return $d > 0 ? $d : null;
    }
    $d = (int)($u['desa_id'] ?? 0);
    if ($d <= 0) {
        gagal('Akun Anda belum terhubung ke desa. Hubungi admin pusat.', 403);
    }
    return $d;
}

/** Potongan WHERE untuk lingkup desa: [sql, param] */
function filter_desa(?int $desa, string $kolom): array
{
    return $desa ? ["$kolom = ?", [$desa]] : ['1=1', []];
}

/** Tolak bila baris data milik desa lain (untuk sekdes/kades) */
function pastikan_desa(array $u, $desaBaris)
{
    if (adalah_pusat($u)) {
        return;
    }
    if ((int)$desaBaris !== (int)$u['desa_id']) {
        gagal('Data ini milik desa lain.', 403);
    }
}

/** Desa wajib dipilih (admin pusat saat menambah data). Satu desa saja → otomatis. */
function desa_wajib($nilai): int
{
    $id = (int)$nilai;
    if ($id <= 0) {
        $semua = semua("SELECT id FROM desa WHERE aktif = 1 LIMIT 2");
        if (count($semua) === 1) {
            return (int)$semua[0]['id'];
        }
        gagal('Pilih desa terlebih dahulu.');
    }
    if (!nilai("SELECT id FROM desa WHERE id = ?", [$id])) {
        gagal('Desa tidak ditemukan.', 404);
    }
    return $id;
}

/* ---------------------------------------------------------------
   Autentikasi kios
--------------------------------------------------------------- */

function kios_aktif(): array
{
    $token = $_SERVER['HTTP_X_KIOS_TOKEN'] ?? '';
    if ($token === '') {
        gagal('Kios belum diaktivasi.', 401, ['kode' => 'KIOS_BELUM_AKTIF']);
    }
    $k = satu("SELECT * FROM perangkat WHERE token_hash = ? AND jenis = 'kios' LIMIT 1", [hash('sha256', $token)]);
    if (!$k) {
        gagal('Aktivasi kios dicabut admin pusat. Aktivasi ulang kios ini.', 401, ['kode' => 'KIOS_DICABUT']);
    }
    jalankan("UPDATE perangkat SET last_seen = NOW() WHERE id = ?", [(int)$k['id']]);
    if ((int)$k['aktif'] !== 1) {
        gagal('Kios sedang dinonaktifkan oleh admin pusat. Silakan menuju loket pelayanan.', 423, ['kode' => 'KIOS_NONAKTIF']);
    }
    return $k;
}

/* ---------------------------------------------------------------
   Jejak audit
--------------------------------------------------------------- */

function catat(string $aksi, string $keterangan = '', ?array $aktor = null, string $tipe = 'user')
{
    $aktor = $aktor ?? (pengguna_tanpa_gagal() ?: null);
    jalankan("
        INSERT INTO log_aktivitas (aktor_tipe, aktor_id, aktor_nama, aksi, keterangan, ip, desa_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ", [
        $tipe,
        (int)($aktor['id'] ?? 0),
        mb_substr($aktor['nama'] ?? 'Sistem', 0, 150),
        mb_substr($aksi, 0, 60),
        mb_substr($keterangan, 0, 255),
        $_SERVER['REMOTE_ADDR'] ?? '',
        !empty($aktor['desa_id']) ? (int)$aktor['desa_id'] : null,
    ]);
}

function pengguna_tanpa_gagal()
{
    if (($_SERVER['HTTP_X_ADMISTRA_TOKEN'] ?? '') === '') {
        return null;
    }
    return pengguna();
}

/* ---------------------------------------------------------------
   Format
--------------------------------------------------------------- */

function tanggal_indo($tanggal = null): string
{
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = $tanggal ? strtotime($tanggal) : time();
    if (!$ts || $tanggal === '0000-00-00') {
        return '-';
    }
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function nama_bulan(int $n): string
{
    return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$n] ?? '';
}

function online($lastSeen): bool
{
    if (!$lastSeen) {
        return false;
    }
    return (time() - strtotime($lastSeen)) <= BATAS_ONLINE_DETIK;
}

function url_dasar(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admistra/api/index.php'))), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
}

/* ---------------------------------------------------------------
   Unggah & kirim foto (profil petugas, pas foto warga)
--------------------------------------------------------------- */

/** Ada berkas foto di kolom unggahan ini? Galat unggah PHP dilaporkan jelas. */
function ada_unggahan(string $kolom = 'foto'): bool
{
    if (!isset($_FILES[$kolom])) {
        return false;
    }
    $err = (int)($_FILES[$kolom]['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return false;
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        gagal('Foto melebihi batas unggah server (upload_max_filesize di php.ini XAMPP). Pakai foto yang lebih kecil.');
    }
    if ($err === UPLOAD_ERR_NO_TMP_DIR || $err === UPLOAD_ERR_CANT_WRITE) {
        gagal('Server tidak bisa menyimpan berkas sementara. Periksa folder tmp XAMPP.', 500);
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES[$kolom]['tmp_name'])) {
        gagal('Foto gagal diunggah (kode ' . $err . '). Coba lagi.');
    }
    return true;
}

/** Jenis gambar: pakai fileinfo bila ada, kalau tidak pakai getimagesize (XAMPP kadang mematikan fileinfo) */
function jenis_gambar(string $path): string
{
    if (class_exists('finfo')) {
        $m = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($m) {
            return $m;
        }
    }
    $info = @getimagesize($path);
    return $info['mime'] ?? '';
}

/**
 * Simpan foto unggahan ke uploads/<sub>/ dan kembalikan nama berkasnya.
 * Hanya JPG/PNG/WEBP, maks. 4 MB.
 */
function simpan_unggahan_foto(string $sub, string $awalan, string $kolom = 'foto'): string
{
    $f = $_FILES[$kolom];
    if ($f['size'] > 4 * 1024 * 1024) {
        gagal('Foto terlalu besar (maks. 4 MB).');
    }
    $mime = jenis_gambar($f['tmp_name']);
    $ext = ['image/jpeg' => '.jpg', 'image/png' => '.png', 'image/webp' => '.webp'][$mime] ?? null;
    if (!$ext) {
        gagal('Foto harus berformat JPG, PNG, atau WEBP.');
    }
    $dir = __DIR__ . '/../uploads/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        gagal('Folder uploads/' . $sub . ' tidak bisa dibuat. Buat folder itu secara manual di dalam folder admistra.', 500);
    }
    $nama = preg_replace('/[^A-Za-z0-9_-]/', '', $awalan) . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
        gagal('Foto gagal disimpan. Periksa izin folder uploads/' . $sub . '.', 500);
    }
    return $nama;
}

function hapus_berkas_foto(string $sub, $nama)
{
    if ($nama) {
        $path = __DIR__ . '/../uploads/' . $sub . '/' . basename($nama);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/** Kirim berkas foto ke klien lalu berhenti */
function kirim_foto(string $sub, $nama)
{
    $path = $nama ? __DIR__ . '/../uploads/' . $sub . '/' . basename($nama) : '';
    if (!$nama || !is_file($path)) {
        gagal('Foto tidak ada.', 404);
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    header('Content-Type: ' . (['png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'image/jpeg'));
    header('Cache-Control: private, max-age=86400');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Dukungan kartu NFC (e-KTP / kartu warga)
|--------------------------------------------------------------------------
| Kios membaca kartu lewat:
|   1. Pemindai ESP32 + RC522 (WiFi) -> api/nfc-scan.php, kios mengambil
|      tap terbaru lewat kios/nfc-terakhir.php,
|   2. Pembaca NFC USB (mode keyboard) yang "mengetik" UID/NIK + Enter, atau
|   3. Web NFC (Chrome Android) untuk perangkat yang punya chip NFC.
| UID kartu dipetakan ke NIK melalui kolom penduduk.uid_nfc yang
| didaftarkan admin pusat di menu Data penduduk.
|
| Catatan: RC522 / pembaca biasa hanya membaca UID kartu, bukan isi cip
| e-KTP. Isi cip hanya bisa dibaca card reader KTP-el ber-SAM (Dukcapil).
*/

/** Kunci bawaan pemindai pertama — sama dengan DEVICE_KEY di firmware */
if (!defined('NFC_KUNCI_BAWAAN')) {
    define('NFC_KUNCI_BAWAAN', 'ADM-KIOS1-2026');
}
/** Pemindai dianggap online bila heartbeat terakhir <= 75 detik */
if (!defined('NFC_BATAS_ONLINE')) {
    define('NFC_BATAS_ONLINE', 75);
}
/** Tap berlaku untuk kios selama 12 detik */
if (!defined('NFC_BATAS_TAP')) {
    define('NFC_BATAS_TAP', 12);
}
/** Lama mode daftar kartu lewat pemindai */
if (!defined('NFC_LAMA_DAFTAR')) {
    define('NFC_LAMA_DAFTAR', 60);
}

if (!function_exists('nfc_siapkan')) {

    /* Menambahkan kolom uid_nfc bila belum ada (sekali saja) */
    function nfc_siapkan(mysqli $conn)
    {
        $cek = $conn->query("SHOW COLUMNS FROM penduduk LIKE 'uid_nfc'");

        if ($cek && $cek->num_rows === 0) {
            $conn->query("ALTER TABLE penduduk ADD COLUMN uid_nfc VARCHAR(64) NULL DEFAULT NULL");
            $conn->query("ALTER TABLE penduduk ADD UNIQUE KEY uid_nfc (uid_nfc)");
        }
    }
}

if (!function_exists('nfc_normalisasi')) {

    /* "04:A2:1B:9F" / "04 a2 1b 9f" -> "04A21B9F" */
    function nfc_normalisasi($kode)
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string)$kode));
    }
}

if (!function_exists('nfc_varian')) {

    /*
     * Satu kartu bisa terbaca dalam beberapa format:
     *   ESP32/RC522      : hex, mis. "04A21B9F"
     *   pembaca USB murah: desimal 10 digit, kadang urutan byte terbalik
     * Fungsi ini mengembalikan semua bentuk agar kartu tetap dikenali.
     */
    function nfc_varian($kode)
    {
        $kode = nfc_normalisasi($kode);
        if ($kode === '') {
            return [];
        }
        $hasil = [$kode];

        $dariHex = function ($hex) use (&$hasil) {
            if (strlen($hex) % 2 !== 0 || strlen($hex) > 14) {
                return;
            }
            $byte = str_split($hex, 2);
            $balik = implode('', array_reverse($byte));
            $hasil[] = $hex;
            $hasil[] = $balik;
            foreach ([$hex, $balik] as $h) {
                $dec = (string)hexdec($h);
                $hasil[] = $dec;
                if (strlen($h) === 8) {
                    $hasil[] = str_pad($dec, 10, '0', STR_PAD_LEFT);
                }
            }
        };

        if (preg_match('/^[0-9A-F]+$/', $kode)) {
            $dariHex($kode);
        }
        /* Kode berupa angka desimal (bukan NIK 16 digit) -> ubah ke hex */
        if (preg_match('/^[0-9]{1,17}$/', $kode) && strlen($kode) !== 16) {
            $n = ltrim($kode, '0');
            $n = $n === '' ? '0' : $n;
            if (strlen($n) <= 17) {
                $hex = strtoupper(dechex((int)$n));
                $panjang = strlen($hex) <= 8 ? 8 : (strlen($hex) <= 14 ? 14 : strlen($hex));
                $dariHex(str_pad($hex, $panjang, '0', STR_PAD_LEFT));
            }
        }
        return array_values(array_unique($hasil));
    }
}

if (!function_exists('nfc_cari_penduduk')) {

    /* Baris penduduk (id, nik, nama) pemilik kartu, atau null */
    function nfc_cari_penduduk(mysqli $conn, $kode)
    {
        $varian = nfc_varian($kode);
        if (!$varian) {
            return null;
        }
        $tanda = implode(',', array_fill(0, count($varian), '?'));
        $stmt = $conn->prepare("SELECT id, nik, nama, uid_nfc FROM penduduk WHERE uid_nfc IN ($tanda) LIMIT 1");
        $stmt->bind_param(str_repeat('s', count($varian)), ...$varian);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $baris ?: null;
    }
}

if (!function_exists('nfc_cari_nik')) {

    /* Mengembalikan NIK dari kode kartu (NIK langsung atau UID terdaftar) */
    function nfc_cari_nik(mysqli $conn, $kode)
    {
        $kode = nfc_normalisasi($kode);

        if ($kode === '') {
            return null;
        }

        /* Sebagian pembaca e-KTP langsung mengeluarkan NIK 16 digit */
        if (preg_match('/^[0-9]{16}$/', $kode)) {
            $stmt = $conn->prepare("SELECT nik FROM penduduk WHERE nik = ? LIMIT 1");
            $stmt->bind_param('s', $kode);
            $stmt->execute();
            $baris = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($baris) {
                return $baris['nik'];
            }
        }

        $p = nfc_cari_penduduk($conn, $kode);
        return $p['nik'] ?? null;
    }
}

/* =====================================================================
   PEMINDAI ESP32 (WiFi)
===================================================================== */

if (!function_exists('nfc_alat_siapkan')) {

    /* Membuat tabel pemindai, log tap, dan mode daftar (sekali saja) */
    function nfc_alat_siapkan(mysqli $conn)
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;

        try {
            $ada = $conn->query("SHOW TABLES LIKE 'nfc_pemindai'");
            $adaTabel = $ada && $ada->num_rows > 0;
        } catch (Throwable $e) {
            $adaTabel = false;
        }

        if (!$adaTabel) {
            $conn->query("CREATE TABLE IF NOT EXISTS nfc_pemindai (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(100) NOT NULL,
                lokasi VARCHAR(150) DEFAULT NULL,
                kunci VARCHAR(40) NOT NULL UNIQUE,
                terakhir_aktif DATETIME NULL DEFAULT NULL,
                ip VARCHAR(45) DEFAULT NULL,
                info VARCHAR(150) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $conn->query("CREATE TABLE IF NOT EXISTS nfc_tap (
                id INT AUTO_INCREMENT PRIMARY KEY,
                pemindai_id INT NULL,
                uid VARCHAR(64) NOT NULL,
                status VARCHAR(20) NOT NULL,
                penduduk_id INT NULL,
                dipakai TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                KEY waktu (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $conn->query("CREATE TABLE IF NOT EXISTS nfc_mode_daftar (
                id INT AUTO_INCREMENT PRIMARY KEY,
                penduduk_id INT NOT NULL,
                oleh INT NULL,
                berakhir DATETIME NOT NULL,
                selesai TINYINT(1) NOT NULL DEFAULT 0,
                uid VARCHAR(64) DEFAULT NULL,
                pesan VARCHAR(200) DEFAULT NULL,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        $r = $conn->query("SELECT COUNT(*) AS n FROM nfc_pemindai");
        if ($r && (int)$r->fetch_assoc()['n'] === 0) {
            $stmt = $conn->prepare("INSERT INTO nfc_pemindai (nama, lokasi, kunci) VALUES ('Pemindai Kios 1', 'Kios balai desa', ?)");
            $k = NFC_KUNCI_BAWAAN;
            $stmt->bind_param('s', $k);
            $stmt->execute();
            $stmt->close();
        }

        nfc_siapkan($conn);
    }
}

if (!function_exists('nfc_kunci_baru')) {
    function nfc_kunci_baru()
    {
        return 'ADM-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
    }
}

if (!function_exists('nfc_pemindai_dari_kunci')) {

    /* Pemindai pemilik kunci (header X-Device-Key atau isian "kunci") */
    function nfc_pemindai_dari_kunci(mysqli $conn)
    {
        $kunci = trim($_SERVER['HTTP_X_DEVICE_KEY'] ?? ($_POST['kunci'] ?? ''));
        if ($kunci === '') {
            return null;
        }
        $stmt = $conn->prepare("SELECT * FROM nfc_pemindai WHERE kunci = ? LIMIT 1");
        $stmt->bind_param('s', $kunci);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $p ?: null;
    }
}

if (!function_exists('nfc_detak')) {

    /* Catat pemindai masih hidup */
    function nfc_detak(mysqli $conn, int $id, string $info = '')
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $info = mb_substr($info, 0, 150);
        $stmt = $conn->prepare("UPDATE nfc_pemindai SET terakhir_aktif = NOW(), ip = ?, info = IF(? = '', info, ?) WHERE id = ?");
        $stmt->bind_param('sssi', $ip, $info, $info, $id);
        $stmt->execute();
        $stmt->close();
    }
}

if (!function_exists('nfc_proses_tap')) {

    /*
     * Inti satu kali tap (dipakai ESP32 dan tombol "Uji tanpa alat").
     * Balikan: [kode_http, status, pesan, nama]
     *   200 dikenali · 201 didaftarkan · 404 tidak_dikenal · 409 milik_lain
     */
    function nfc_proses_tap(mysqli $conn, $pemindaiId, string $uidMentah)
    {
        $uid = nfc_normalisasi($uidMentah);
        if (strlen($uid) < 4) {
            return [400, 'tidak_valid', 'UID kartu tidak valid.', null];
        }

        $pemilik = nfc_cari_penduduk($conn, $uid);
        $hasil = null;

        /* 1) Ada mode daftar aktif? Kartu dipasangkan ke warga yang dipilih admin */
        $r = $conn->query("SELECT d.*, p.nama FROM nfc_mode_daftar d JOIN penduduk p ON p.id = d.penduduk_id
                           WHERE d.selesai = 0 AND d.berakhir > NOW() ORDER BY d.id DESC LIMIT 1");
        $daftar = $r ? $r->fetch_assoc() : null;

        if ($daftar) {
            if ($pemilik && (int)$pemilik['id'] !== (int)$daftar['penduduk_id']) {
                $pesan = 'Kartu ini sudah terdaftar atas nama ' . $pemilik['nama'] . '.';
                $stmt = $conn->prepare("UPDATE nfc_mode_daftar SET selesai = 2, uid = ?, pesan = ? WHERE id = ?");
                $stmt->bind_param('ssi', $uid, $pesan, $daftar['id']);
                $stmt->execute();
                $stmt->close();
                $hasil = [409, 'milik_lain', $pesan, $pemilik['nama'], (int)$pemilik['id']];
            } else {
                $pid = (int)$daftar['penduduk_id'];
                $stmt = $conn->prepare("UPDATE penduduk SET uid_nfc = ? WHERE id = ?");
                $stmt->bind_param('si', $uid, $pid);
                $stmt->execute();
                $stmt->close();
                $pesan = 'Kartu terpasang ke ' . $daftar['nama'] . '.';
                $stmt = $conn->prepare("UPDATE nfc_mode_daftar SET selesai = 1, uid = ?, pesan = ? WHERE id = ?");
                $stmt->bind_param('ssi', $uid, $pesan, $daftar['id']);
                $stmt->execute();
                $stmt->close();
                $hasil = [201, 'didaftarkan', $pesan, $daftar['nama'], $pid];
                /* Tap lama yang belum diambil kios tidak perlu diteruskan lagi */
                $conn->query("UPDATE nfc_tap SET dipakai = 1 WHERE dipakai = 0");
            }
        } elseif ($pemilik) {
            $hasil = [200, 'dikenali', 'Kartu milik ' . $pemilik['nama'] . '.', $pemilik['nama'], (int)$pemilik['id']];
        } else {
            $hasil = [404, 'tidak_dikenal', 'Kartu belum terdaftar.', null, null];
        }

        /* 2) Catat tap. Hanya tap biasa (bukan mode daftar) yang diteruskan ke kios */
        $untukKios = in_array($hasil[1], ['dikenali', 'tidak_dikenal'], true) ? 0 : 1;
        $pid = $hasil[4];
        $stmt = $conn->prepare("INSERT INTO nfc_tap (pemindai_id, uid, status, penduduk_id, dipakai, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param('issii', $pemindaiId, $uid, $hasil[1], $pid, $untukKios);
        $stmt->execute();
        $stmt->close();

        /* Log tap dibatasi 500 baris terakhir */
        $conn->query("DELETE FROM nfc_tap WHERE id < (SELECT m FROM (SELECT MAX(id) - 500 AS m FROM nfc_tap) x)");

        return array_slice($hasil, 0, 4);
    }
}

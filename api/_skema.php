<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA API — Skema database (otomatis, aman dijalankan berulang)
|--------------------------------------------------------------------------
| Tabel lama (penduduk, surat, template_surat, users) tetap dipakai web.
| Bagian ini hanya MENAMBAH tabel/kolom yang dibutuhkan aplikasi mobile.
| Versi skema disimpan di tabel pengaturan agar tidak dicek tiap request.
*/

const VERSI_SKEMA = '2026.12.7';

function ada_kolom(string $tabel, string $kolom): bool
{
    global $conn;
    $r = $conn->query("SHOW COLUMNS FROM `$tabel` LIKE '" . $conn->real_escape_string($kolom) . "'");
    return $r && $r->num_rows > 0;
}

function tambah_kolom(string $tabel, string $kolom, string $definisi)
{
    global $conn;
    if (!ada_kolom($tabel, $kolom)) {
        $conn->query("ALTER TABLE `$tabel` ADD COLUMN `$kolom` $definisi");
    }
}

function ada_indeks(string $tabel, string $indeks): bool
{
    global $conn;
    $r = $conn->query("SHOW INDEX FROM `$tabel` WHERE Key_name = '" . $conn->real_escape_string($indeks) . "'");
    return $r && $r->num_rows > 0;
}

function siapkan_skema(bool $paksa = false)
{
    global $conn;

    $conn->query("CREATE TABLE IF NOT EXISTS pengaturan (
        kunci VARCHAR(60) PRIMARY KEY,
        nilai TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!$paksa) {
        $r = $conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'versi_skema'");
        $v = $r ? $r->fetch_assoc() : null;
        if ($v && $v['nilai'] === VERSI_SKEMA) {
            return;
        }
    }

    /* ---------- Penduduk (data sesuai KTP + bantuan + wajah + NFC) ---------- */
    $conn->query("CREATE TABLE IF NOT EXISTS penduduk (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nik VARCHAR(20) NOT NULL UNIQUE,
        nama VARCHAR(150) NOT NULL,
        tempat_lahir VARCHAR(100) DEFAULT NULL,
        tanggal_lahir DATE DEFAULT NULL,
        jenis_kelamin ENUM('Laki-laki','Perempuan') DEFAULT NULL,
        alamat TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    tambah_kolom('penduduk', 'pekerjaan', "VARCHAR(100) DEFAULT NULL");
    tambah_kolom('penduduk', 'status_perkawinan', "VARCHAR(50) DEFAULT NULL");
    tambah_kolom('penduduk', 'status_ekonomi', "ENUM('Mampu','Tidak Mampu') DEFAULT 'Mampu'");
    tambah_kolom('penduduk', 'status_bantuan', "ENUM('Menerima','Tidak Menerima') DEFAULT 'Tidak Menerima'");
    tambah_kolom('penduduk', 'jenis_bantuan', "VARCHAR(255) DEFAULT NULL");
    tambah_kolom('penduduk', 'kategori_desil', "ENUM('Desil 1','Desil 2','Desil 3','Desil 4','Desil 5','Desil 6','Desil 7','Desil 8','Desil 9','Desil 10') NULL DEFAULT NULL");
    tambah_kolom('penduduk', 'uid_nfc', "VARCHAR(64) NULL DEFAULT NULL");
    if (!ada_indeks('penduduk', 'uid_nfc')) {
        $conn->query("ALTER TABLE penduduk ADD UNIQUE KEY uid_nfc (uid_nfc)");
    }
    /* Kolom KTP tambahan */
    tambah_kolom('penduduk', 'no_kk', "VARCHAR(20) DEFAULT NULL");
    tambah_kolom('penduduk', 'agama', "VARCHAR(30) DEFAULT NULL");
    tambah_kolom('penduduk', 'rt', "VARCHAR(5) DEFAULT NULL");
    tambah_kolom('penduduk', 'rw', "VARCHAR(5) DEFAULT NULL");
    tambah_kolom('penduduk', 'golongan_darah', "VARCHAR(5) DEFAULT NULL");
    tambah_kolom('penduduk', 'kewarganegaraan', "VARCHAR(10) DEFAULT 'WNI'");
    /* Wajah terdaftar (foto KTP / foto langsung) */
    tambah_kolom('penduduk', 'foto_wajah', "VARCHAR(255) DEFAULT NULL");
    tambah_kolom('penduduk', 'wajah_data', "MEDIUMTEXT NULL");
    tambah_kolom('penduduk', 'wajah_diperbarui', "DATETIME NULL DEFAULT NULL");
    /* Pas foto warga (seperti di KTP), tampil di kios & data warga */
    tambah_kolom('penduduk', 'foto_diperbarui', "DATETIME NULL DEFAULT NULL");
    tambah_kolom('penduduk', 'updated_at', "TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP");

    /* ---------- Template & surat (sama dengan web) ---------- */
    $conn->query("CREATE TABLE IF NOT EXISTS template_surat (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_template VARCHAR(150) NOT NULL,
        jenis_surat VARCHAR(100) NOT NULL,
        isi_template MEDIUMTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    tambah_kolom('template_surat', 'aktif', "TINYINT(1) NOT NULL DEFAULT 1");
    tambah_kolom('template_surat', 'dibuat_oleh', "INT NULL DEFAULT NULL");
    tambah_kolom('template_surat', 'diubah_oleh', "INT NULL DEFAULT NULL");
    /* Template resmi: kode klasifikasi arsip (Permendagri 83/2022), singkatan, isian tambahan di kios */
    tambah_kolom('template_surat', 'kode_klasifikasi', "VARCHAR(30) NULL DEFAULT NULL");
    tambah_kolom('template_surat', 'kode_singkat', "VARCHAR(12) NULL DEFAULT NULL");
    tambah_kolom('template_surat', 'isian', "TEXT NULL");
    tambah_kolom('template_surat', 'resmi', "TINYINT(1) NOT NULL DEFAULT 0");
    tambah_kolom('template_surat', 'urutan', "INT NOT NULL DEFAULT 100");

    $conn->query("CREATE TABLE IF NOT EXISTS surat (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_surat VARCHAR(100) DEFAULT NULL UNIQUE,
        penduduk_id INT DEFAULT NULL,
        template_id INT DEFAULT NULL,
        dibuat_oleh INT DEFAULT NULL,
        jenis_surat VARCHAR(150) DEFAULT NULL,
        isi_surat LONGTEXT DEFAULT NULL,
        status ENUM('diproses','berhasil','ditolak') NOT NULL DEFAULT 'diproses',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    tambah_kolom('surat', 'alasan_tolak', "VARCHAR(255) NULL DEFAULT NULL");
    tambah_kolom('surat', 'isian', "TEXT NULL");
    tambah_kolom('surat', 'sumber', "VARCHAR(20) NOT NULL DEFAULT 'web'");
    tambah_kolom('surat', 'perangkat_id', "INT NULL DEFAULT NULL");
    tambah_kolom('surat', 'jumlah_cetak', "INT NOT NULL DEFAULT 1");

    /* ---------- Akun ---------- */
    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(150) NOT NULL,
        username VARCHAR(60) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(30) NOT NULL DEFAULT 'sekdes',
        jabatan VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    /* role lama mungkin ENUM('admin',...) — dilebarkan agar muat peran baru */
    $conn->query("ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'sekdes'");
    tambah_kolom('users', 'aktif', "TINYINT(1) NOT NULL DEFAULT 1");
    tambah_kolom('users', 'telepon', "VARCHAR(30) NULL DEFAULT NULL");
    tambah_kolom('users', 'last_login', "DATETIME NULL DEFAULT NULL");
    /* Foto profil petugas (diunggah admin pusat atau petugas sendiri) */
    tambah_kolom('users', 'foto', "VARCHAR(255) NULL DEFAULT NULL");
    tambah_kolom('users', 'foto_diperbarui', "DATETIME NULL DEFAULT NULL");

    $conn->query("CREATE TABLE IF NOT EXISTS sesi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        aplikasi VARCHAR(20) NOT NULL,
        perangkat_info VARCHAR(150) NULL,
        ip VARCHAR(45) NULL,
        dicabut TINYINT(1) NOT NULL DEFAULT 0,
        last_seen DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /* ---------- Perangkat kios ---------- */
    $conn->query("CREATE TABLE IF NOT EXISTS perangkat (
        id INT AUTO_INCREMENT PRIMARY KEY,
        jenis VARCHAR(20) NOT NULL DEFAULT 'kios',
        kode VARCHAR(30) NOT NULL UNIQUE,
        nama VARCHAR(100) NOT NULL,
        lokasi VARCHAR(150) NULL,
        pin_hash VARCHAR(255) NOT NULL,
        token_hash CHAR(64) NULL UNIQUE,
        info VARCHAR(150) NULL,
        aktif TINYINT(1) NOT NULL DEFAULT 1,
        last_seen DATETIME NULL,
        diaktivasi_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /* Tiket singkat setelah verifikasi wajah berhasil (berlaku 10 menit) */
    $conn->query("CREATE TABLE IF NOT EXISTS tiket_kios (
        tiket_hash CHAR(64) PRIMARY KEY,
        perangkat_id INT NOT NULL,
        penduduk_id INT NOT NULL,
        skor DECIMAL(5,3) NULL,
        kadaluarsa DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /* ---------- Jejak audit ---------- */
    $conn->query("CREATE TABLE IF NOT EXISTS log_aktivitas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        aktor_tipe VARCHAR(10) NOT NULL DEFAULT 'user',
        aktor_id INT NOT NULL DEFAULT 0,
        aktor_nama VARCHAR(150) NULL,
        aksi VARCHAR(60) NOT NULL,
        keterangan VARCHAR(255) NULL,
        ip VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY aksi (aksi),
        KEY created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /* ---------- Desa (multi-desa dalam satu kabupaten) ---------- */
    $conn->query("CREATE TABLE IF NOT EXISTS desa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(20) NULL,
        nama VARCHAR(120) NOT NULL,
        kecamatan VARCHAR(120) NULL,
        alamat_kantor VARCHAR(200) NULL,
        nama_kades VARCHAR(150) NULL,
        kode_surat VARCHAR(20) NOT NULL DEFAULT '470',
        telepon VARCHAR(30) NULL,
        aktif TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY nama (nama)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    /* Kop surat: kode pos, email, lambang per desa (bila berbeda dari lambang kabupaten) */
    tambah_kolom('desa', 'kode_pos', "VARCHAR(10) NULL DEFAULT NULL");
    tambah_kolom('desa', 'email', "VARCHAR(120) NULL DEFAULT NULL");
    tambah_kolom('desa', 'logo', "VARCHAR(255) NULL DEFAULT NULL");
    foreach (['penduduk', 'surat', 'template_surat', 'users', 'perangkat', 'log_aktivitas'] as $t) {
        tambah_kolom($t, 'desa_id', "INT NULL DEFAULT NULL");
        if (!ada_indeks($t, 'desa_id')) {
            $conn->query("ALTER TABLE `$t` ADD KEY desa_id (desa_id)");
        }
    }
    /* Nomor surat cukup unik di dalam satu desa */
    if (ada_indeks('surat', 'nomor_surat')) {
        $conn->query("ALTER TABLE surat DROP INDEX nomor_surat");
    }
    if (!ada_indeks('surat', 'desa_nomor')) {
        $conn->query("ALTER TABLE surat ADD UNIQUE KEY desa_nomor (desa_id, nomor_surat)");
    }

    /* Data lama (versi satu desa) dipindahkan ke desa pertama */
    $r = $conn->query("SELECT id FROM desa ORDER BY id LIMIT 1");
    $desaPertama = ($r && ($b = $r->fetch_assoc())) ? (int)$b['id'] : 0;
    if (!$desaPertama) {
        $lama = [];
        $rp = $conn->query("SELECT kunci, nilai FROM pengaturan");
        while ($rp && ($b = $rp->fetch_assoc())) {
            $lama[$b['kunci']] = $b['nilai'];
        }
        $stmt = $conn->prepare("INSERT INTO desa (nama, kecamatan, alamat_kantor, nama_kades, kode_surat) VALUES (?, ?, ?, ?, ?)");
        $nm = $lama['nama_desa'] ?? 'Desa Sukamaju';
        $kc = $lama['kecamatan'] ?? 'Kecamatan Sukamaju';
        $al = $lama['alamat_kantor'] ?? 'Jl. Raya Desa No. 1';
        $kd = $lama['nama_kades'] ?? 'Kepala Desa';
        $ks = $lama['kode_surat'] ?? '470';
        $stmt->bind_param('sssss', $nm, $kc, $al, $kd, $ks);
        $stmt->execute();
        $desaPertama = (int)$conn->insert_id;
        $stmt->close();
    }

    /* ---------- Akun & kios bawaan untuk prototipe ---------- */
    $bawaan = [
        ['Admin Pusat Capil', 'pusat',  'pusat123',  'admin_pusat', 'Admin Pusat'],
        ['Sekretaris Desa',   'sekdes', 'sekdes123', 'sekdes',      'Sekretaris Desa'],
        ['Kepala Desa',       'kades',  'kades123',  'kades',       'Kepala Desa'],
    ];
    foreach ($bawaan as $a) {
        $ada = $conn->query("SELECT id FROM users WHERE role = '{$a[3]}' LIMIT 1");
        $adaUser = $conn->query("SELECT id FROM users WHERE username = '{$a[1]}' LIMIT 1");
        if ($ada && $ada->num_rows === 0 && $adaUser && $adaUser->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role, jabatan, aktif) VALUES (?, ?, ?, ?, ?, 1)");
            $hash = password_hash($a[2], PASSWORD_DEFAULT);
            $stmt->bind_param('sssss', $a[0], $a[1], $hash, $a[3], $a[4]);
            $stmt->execute();
            $stmt->close();
        }
    }

    $ada = $conn->query("SELECT id FROM perangkat WHERE jenis = 'kios' LIMIT 1");
    if ($ada && $ada->num_rows === 0) {
        $pin = password_hash('123456', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO perangkat (jenis, kode, nama, lokasi, pin_hash) VALUES ('kios', 'KIOS-01', 'Kios Balai Desa', 'Balai desa, dekat loket', ?)");
        $stmt->bind_param('s', $pin);
        $stmt->execute();
        $stmt->close();
    }

    /* Semua baris tanpa desa → desa pertama
       (template_surat tidak ikut: desa_id NULL = template bersama semua desa) */
    foreach (['penduduk', 'surat', 'perangkat'] as $t) {
        $conn->query("UPDATE `$t` SET desa_id = $desaPertama WHERE desa_id IS NULL");
    }
    $conn->query("UPDATE users SET desa_id = $desaPertama WHERE desa_id IS NULL AND role IN ('sekdes','admin','kades')");

    /* Wilayah Kecamatan Adiluwih (Kab. Pringsewu) & template surat resmi pekon */
    siapkan_wilayah_adiluwih($desaPertama);
    siapkan_template_resmi();

    /* Folder unggahan wajah & foto profil — dilindungi dari akses langsung */
    foreach (['wajah', 'profil'] as $sub) {
        $dir = __DIR__ . '/../uploads/' . $sub;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!file_exists($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
    }

    $stmt = $conn->prepare("REPLACE INTO pengaturan (kunci, nilai) VALUES ('versi_skema', ?)");
    $v = VERSI_SKEMA;
    $stmt->bind_param('s', $v);
    $stmt->execute();
    $stmt->close();
}


/**
 * 14 pekon di Kecamatan Adiluwih, Kabupaten Pringsewu (kode pos 35674).
 * Desa contoh bawaan prototipe ("Desa Sukamaju") diganti menjadi Pekon Adiluwih
 * agar data warga contoh langsung memakai kop yang benar. Data desa lain tidak diubah.
 */
function siapkan_wilayah_adiluwih(int $desaPertama)
{
    global $conn;

    /* Kabupaten untuk kop surat (hanya bila belum diatur / masih bawaan prototipe) */
    $r = $conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'kabupaten'");
    $kab = $r ? $r->fetch_assoc() : null;
    if (!$kab || $kab['nilai'] === '' || $kab['nilai'] === 'Kabupaten Lampung Selatan') {
        $conn->query("REPLACE INTO pengaturan (kunci, nilai) VALUES ('kabupaten', 'Kabupaten Pringsewu')");
    }

    $alamat = 'Kecamatan Adiluwih, Kabupaten Pringsewu';
    if ($desaPertama) {
        $stmt = $conn->prepare("UPDATE desa SET nama = 'Pekon Adiluwih', kecamatan = 'Kecamatan Adiluwih', alamat_kantor = ?,
                                   nama_kades = NULLIF(nama_kades, 'Kepala Desa'), kode_pos = '35674'
                                WHERE id = ? AND nama = 'Desa Sukamaju' AND kecamatan = 'Kecamatan Sukamaju'
                                  AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM desa WHERE nama = 'Pekon Adiluwih') x)");
        $stmt->bind_param('si', $alamat, $desaPertama);
        $stmt->execute();
        $stmt->close();
    }

    $pekon = ['Adiluwih', 'Bandung Baru', 'Bandung Baru Barat', 'Enggal Rejo', 'Kutawaringin', 'Purwodadi',
              'Sinar Waya', 'Srikaton', 'Sukamanah', 'Sukoharum', 'Totokarto', 'Tritunggal Mulya',
              'Tunggul Pawenang', 'Waringin Sari Timur'];
    $stmt = $conn->prepare("INSERT IGNORE INTO desa (nama, kecamatan, alamat_kantor, kode_pos, kode_surat, aktif) VALUES (?, 'Kecamatan Adiluwih', ?, '35674', '470', 1)");
    foreach ($pekon as $nm) {
        $nama = 'Pekon ' . $nm;
        $stmt->bind_param('ss', $nama, $alamat);
        $stmt->execute();
    }
    $stmt->close();

    @mkdir(__DIR__ . '/../uploads/kop', 0775, true);
}

/**
 * Template surat resmi pekon (database/template_resmi.json) sebagai template bersama
 * semua desa (desa_id NULL). Template resmi yang sudah ada tidak ditimpa, supaya
 * perubahan Sekdes tetap aman. Template lama dengan jenis surat yang sama dinonaktifkan
 * dari kios (tidak dihapus) agar warga tidak melihat dua pilihan yang sama.
 */
function siapkan_template_resmi()
{
    global $conn;
    $berkas = __DIR__ . '/../database/template_resmi.json';
    if (!is_file($berkas)) {
        return;
    }
    $daftar = json_decode((string)file_get_contents($berkas), true);
    if (!is_array($daftar)) {
        return;
    }
    $cek = $conn->prepare("SELECT id FROM template_surat WHERE resmi = 1 AND kode_singkat = ? AND desa_id IS NULL LIMIT 1");
    $tambah = $conn->prepare("INSERT INTO template_surat (nama_template, jenis_surat, isi_template, aktif, kode_klasifikasi, kode_singkat, isian, resmi, urutan, desa_id)
                              VALUES (?, ?, ?, 1, ?, ?, ?, 1, ?, NULL)");
    $nonaktif = $conn->prepare("UPDATE template_surat SET aktif = 0 WHERE resmi = 0 AND LOWER(TRIM(jenis_surat)) = LOWER(?)");
    foreach ($daftar as $t) {
        $kode = (string)($t['kode_singkat'] ?? '');
        if ($kode === '') {
            continue;
        }
        $cek->bind_param('s', $kode);
        $cek->execute();
        if ($cek->get_result()->fetch_assoc()) {
            continue;
        }
        $isian = json_encode($t['isian'] ?? [], JSON_UNESCAPED_UNICODE);
        $urutan = (int)($t['urutan'] ?? 100);
        $tambah->bind_param('ssssssi', $t['nama_template'], $t['jenis_surat'], $t['isi'], $t['kode_klasifikasi'], $kode, $isian, $urutan);
        $tambah->execute();
        $nonaktif->bind_param('s', $t['jenis_surat']);
        $nonaktif->execute();
    }
    $cek->close();
    $tambah->close();
    $nonaktif->close();
}

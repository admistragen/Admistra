<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA API — satu pintu untuk 4 aplikasi mobile
|--------------------------------------------------------------------------
| Pemanggilan: index.php?r=<rute>   contoh: index.php?r=auth/login
| Balasan    : {"ok":true,"data":...} atau {"ok":false,"pesan":"..."}
|
| Hak akses (ringkas):
|   Kios   : cari NIK/NFC, data diri, verifikasi wajah, cek bantuan, cetak surat
|   Sekdes : lihat penduduk & bantuan (tanpa ubah), template surat (buat/ubah),
|            cetak manual, riwayat & status surat, laporan
|   Kades  : pantau — surat tercetak, template, laporan, status kios & sekdes
|   Pusat  : kendali penuh — data penduduk + bantuan + wajah + kartu NFC,
|            akun sekdes/kades, kios, pengaturan desa, jejak audit
*/

require_once __DIR__ . '/_inti.php';
require_once __DIR__ . '/_skema.php';
require_once __DIR__ . '/_surat.php';
require_once __DIR__ . '/_pdf.php';
require_once __DIR__ . '/../includes/bantuan.php';
require_once __DIR__ . '/../includes/nfc.php';
require_once __DIR__ . '/_nfc_alat.php';

try {
    siapkan_skema(isset($_GET['siapkan']));
    $rute = trim($_GET['r'] ?? 'info', '/');
    $fungsi = 'r_' . str_replace(['/', '-'], '_', $rute);
    if (!preg_match('/^r_[a-z_]+$/', $fungsi) || !function_exists($fungsi)) {
        gagal('Rute tidak dikenal: ' . $rute, 404);
    }
    $fungsi();
} catch (mysqli_sql_exception $e) {
    gagal('Kesalahan database: ' . $e->getMessage(), 500);
} catch (Throwable $e) {
    gagal('Kesalahan server: ' . $e->getMessage(), 500);
}

/* =================================================================
   UMUM
================================================================= */

function r_info()
{
    $pg = pengaturan();
    balas([
        'aplikasi'    => 'ADMISTRA',
        'versi'       => VERSI_SKEMA,
        'nama_desa'   => $pg['kabupaten'],
        'kabupaten'   => $pg['kabupaten'],
        'jumlah_desa' => (int)nilai("SELECT COUNT(*) FROM desa"),
        'waktu'       => date('c'),
    ]);
}

/* =================================================================
   AUTENTIKASI
================================================================= */

function r_auth_login()
{
    wajib_post();
    $username = strtolower(ambil('username'));
    $password = (string)ambil('password');
    $aplikasi = ambil('aplikasi');
    $peranBoleh = peran_aplikasi($aplikasi);

    if ($username === '' || $password === '') {
        gagal('Isi nama pengguna dan kata sandi.');
    }
    if (!$peranBoleh) {
        gagal('Aplikasi tidak dikenal.');
    }

    $gagalBaru = (int)nilai("
        SELECT COUNT(*) FROM log_aktivitas
        WHERE aksi = 'gagal_masuk' AND keterangan = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)
    ", [$username]);
    if ($gagalBaru >= 5) {
        gagal('Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit atau hubungi admin pusat.', 429);
    }

    $u = satu("SELECT u.*, d.nama AS desa_nama, d.aktif AS desa_aktif FROM users u LEFT JOIN desa d ON d.id = u.desa_id WHERE LOWER(u.username) = ? LIMIT 1", [$username]);
    if (!$u || !password_verify($password, $u['password'])) {
        catat('gagal_masuk', $username, ['id' => (int)($u['id'] ?? 0), 'nama' => $u['nama'] ?? $username, 'desa_id' => $u['desa_id'] ?? null]);
        gagal('Nama pengguna atau kata sandi salah.', 401);
    }
    if (!in_array($u['role'], $peranBoleh, true)) {
        gagal('Akun ' . label_peran($u['role']) . ' tidak bisa masuk ke aplikasi ini.', 403);
    }
    if ((int)$u['aktif'] !== 1) {
        gagal('Akun Anda dinonaktifkan oleh admin pusat.', 403);
    }
    if ($u['role'] !== 'admin_pusat') {
        if (empty($u['desa_id'])) {
            gagal('Akun Anda belum terhubung ke desa. Hubungi admin pusat.', 403);
        }
        if ((int)$u['desa_aktif'] !== 1) {
            gagal('Desa Anda sedang dinonaktifkan oleh admin pusat.', 403);
        }
    }

    $token = token_baru();
    jalankan("
        INSERT INTO sesi (user_id, token_hash, aplikasi, perangkat_info, ip, last_seen)
        VALUES (?, ?, ?, ?, ?, NOW())
    ", [(int)$u['id'], hash('sha256', $token), $aplikasi, mb_substr(ambil('perangkat_info'), 0, 150), $_SERVER['REMOTE_ADDR'] ?? '']);
    jalankan("UPDATE users SET last_login = NOW() WHERE id = ?", [(int)$u['id']]);
    catat('masuk', 'Aplikasi ' . $aplikasi, $u);

    balas(['token' => $token, 'pengguna' => bentuk_pengguna($u)]);
}

function r_auth_saya()
{
    $u = wajib_peran(PERAN_SEMUA);
    balas(['pengguna' => bentuk_pengguna($u), 'desa' => desa_data($u['desa_id'] ?? 0)]);
}

function r_auth_keluar()
{
    $u = wajib_peran(PERAN_SEMUA);
    jalankan("UPDATE sesi SET dicabut = 1 WHERE id = ?", [(int)$u['sesi_id']]);
    catat('keluar', 'Aplikasi ' . $u['aplikasi'], $u);
    balas(null);
}

/** Detak: dipanggil aplikasi tiap 30 detik agar status online terlihat */
function r_detak()
{
    if (($_SERVER['HTTP_X_KIOS_TOKEN'] ?? '') !== '') {
        $k = kios_aktif();
        jalankan("UPDATE perangkat SET info = ? WHERE id = ?", [mb_substr(ambil('perangkat_info', $k['info'] ?? ''), 0, 150), (int)$k['id']]);
        balas(['jenis' => 'kios', 'aktif' => true]);
    }
    $u = wajib_peran(PERAN_SEMUA);
    // Data akun terbaru ikut dikirim, supaya foto/nama yang diganti di web
    // langsung terlihat di aplikasi mobile (dan sebaliknya) tanpa keluar-masuk.
    balas(['jenis' => 'akun', 'aktif' => true, 'waktu' => date('c'), 'pengguna' => bentuk_pengguna($u)]);
}

function r_akun_sandi()
{
    wajib_post();
    $u = wajib_peran(PERAN_SEMUA);
    $lama = (string)ambil('lama');
    $baru = (string)ambil('baru');
    $row = satu("SELECT password FROM users WHERE id = ?", [(int)$u['id']]);
    if (!$row || !password_verify($lama, $row['password'])) {
        gagal('Kata sandi lama tidak sesuai.');
    }
    if (mb_strlen($baru) < 6) {
        gagal('Kata sandi baru minimal 6 karakter.');
    }
    jalankan("UPDATE users SET password = ? WHERE id = ?", [password_hash($baru, PASSWORD_DEFAULT), (int)$u['id']]);
    catat('ubah_sandi', 'Mengganti kata sandi sendiri', $u);
    balas(null);
}

/* ---------- Foto profil petugas ---------- */

/** Foto profil petugas. Admin pusat melihat semua; lainnya hanya akun di desanya. */
function r_akun_foto()
{
    $u = wajib_peran(PERAN_SEMUA);
    $t = satu("SELECT id, foto, desa_id FROM users WHERE id = ?", [(int)ambil('id', $u['id'])]);
    if (!$t) {
        gagal('Akun tidak ditemukan.', 404);
    }
    if (!adalah_pusat($u) && (int)$t['id'] !== (int)$u['id'] && (int)$t['desa_id'] !== (int)$u['desa_id']) {
        gagal('Tidak diizinkan.', 403);
    }
    kirim_foto('profil', $t['foto']);
}

/** Ganti / hapus foto profil. Admin pusat untuk akun mana pun, petugas lain hanya akun sendiri. */
function r_akun_foto_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_SEMUA);
    $id = (int)ambil('id', $u['id']);
    if ($id !== (int)$u['id'] && !adalah_pusat($u)) {
        gagal('Hanya admin pusat yang bisa mengganti foto akun lain.', 403);
    }
    $t = satu("SELECT id, username, foto FROM users WHERE id = ?", [$id]);
    if (!$t) {
        gagal('Akun tidak ditemukan.', 404);
    }
    if (filter_var(ambil('hapus'), FILTER_VALIDATE_BOOLEAN)) {
        jalankan("UPDATE users SET foto = NULL, foto_diperbarui = NOW() WHERE id = ?", [$id]);
        hapus_berkas_foto('profil', $t['foto']);
        catat('hapus_foto_akun', $t['username'], $u);
        balas(['punya_foto' => false, 'foto_v' => date('Y-m-d H:i:s')]);
    }
    if (!ada_unggahan()) {
        gagal('Pilih foto terlebih dahulu.');
    }
    $nama = simpan_unggahan_foto('profil', 'u' . $id);
    jalankan("UPDATE users SET foto = ?, foto_diperbarui = NOW() WHERE id = ?", [$nama, $id]);
    hapus_berkas_foto('profil', $t['foto']);
    catat('ganti_foto_akun', $t['username'], $u);
    balas(['punya_foto' => true, 'foto_v' => date('Y-m-d H:i:s')]);
}

function bentuk_pengguna(array $u): array
{
    $desaId = (int)($u['desa_id'] ?? 0);
    return [
        'id'         => (int)$u['id'],
        'nama'       => $u['nama'],
        'username'   => $u['username'],
        'role'       => $u['role'],
        'peran'      => label_peran($u['role']),
        'jabatan'    => $u['jabatan'] ?: label_peran($u['role']),
        'telepon'    => $u['telepon'] ?? null,
        'aktif'      => (int)($u['aktif'] ?? 1) === 1,
        'desa_id'    => $desaId ?: null,
        'desa'       => $desaId ? ($u['desa_nama'] ?? desa_data($desaId)['nama_desa']) : pengaturan()['kabupaten'],
        'punya_foto' => !empty($u['foto']),
        'foto_v'     => $u['foto_diperbarui'] ?? null,
    ];
}

/* =================================================================
   BERANDA (sekdes, kades, pusat)
================================================================= */

function r_beranda()
{
    $u = wajib_peran(PERAN_SEMUA);
    $desa = desa_lingkup($u);
    [$fd, $pd] = filter_desa($desa, 'desa_id');
    [$fs, $ps] = filter_desa($desa, 's.desa_id');
    $bulanIni = date('Y-m-01');
    $bulanLalu = date('Y-m-01', strtotime('first day of last month'));

    $status = ['berhasil' => 0, 'diproses' => 0, 'ditolak' => 0];
    foreach (semua("SELECT status, COUNT(*) n FROM surat WHERE created_at >= ? AND $fd GROUP BY status", array_merge([$bulanIni], $pd)) as $b) {
        $status[$b['status']] = (int)$b['n'];
    }

    $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $mingguan = [];
    $peta = [];
    foreach (semua("SELECT DATE(created_at) d, COUNT(*) n FROM surat WHERE created_at >= (CURDATE() - INTERVAL 6 DAY) AND $fd GROUP BY d", $pd) as $b) {
        $peta[$b['d']] = (int)$b['n'];
    }
    for ($i = 6; $i >= 0; $i--) {
        $t = date('Y-m-d', strtotime("-$i day"));
        $mingguan[] = ['label' => $hari[(int)date('w', strtotime($t))], 'jumlah' => $peta[$t] ?? 0];
    }

    $kanal = [];
    foreach (semua("SELECT sumber, COUNT(*) n FROM surat WHERE created_at >= ? AND $fd GROUP BY sumber", array_merge([$bulanIni], $pd)) as $b) {
        $kanal[] = ['label' => label_sumber($b['sumber']), 'jumlah' => (int)$b['n']];
    }

    $kios = semua("SELECT p.id, p.kode, p.nama, p.aktif, p.last_seen, p.token_hash, d.nama AS desa FROM perangkat p LEFT JOIN desa d ON d.id = p.desa_id WHERE p.jenis = 'kios' AND " . str_replace('desa_id', 'p.desa_id', $fd), $pd);
    $kiosOnline = count(array_filter($kios, fn($k) => (int)$k['aktif'] === 1 && online($k['last_seen'])));
    $akun = daftar_akun_status($desa);
    $akunOnline = count(array_filter($akun, fn($a) => $a['online']));

    $terbaru = array_map('bentuk_surat_ringkas', semua("
        SELECT s.id, s.nomor_surat, s.jenis_surat, s.status, s.sumber, s.created_at, s.alasan_tolak, s.jumlah_cetak,
               p.nama, p.nik, us.nama AS petugas, pr.nama AS nama_kios, ds.nama AS desa
        FROM surat s
        LEFT JOIN penduduk p ON p.id = s.penduduk_id
        LEFT JOIN users us ON us.id = s.dibuat_oleh
        LEFT JOIN perangkat pr ON pr.id = s.perangkat_id
        LEFT JOIN desa ds ON ds.id = s.desa_id
        WHERE $fs ORDER BY s.created_at DESC LIMIT 6
    ", $ps));

    $perhatian = [];
    foreach ($kios as $k) {
        $nm = $k['kode'] . ($desa ? '' : ' · ' . ($k['desa'] ?? '-'));
        if ((int)$k['aktif'] !== 1) {
            $perhatian[] = ['tipe' => 'kios', 'judul' => $nm . ' dinonaktifkan', 'keterangan' => $k['nama']];
        } elseif (empty($k['token_hash'])) {
            $perhatian[] = ['tipe' => 'kios', 'judul' => $nm . ' belum diaktivasi', 'keterangan' => 'Masukkan kode & PIN di perangkat kios'];
        } elseif (!online($k['last_seen'])) {
            $perhatian[] = ['tipe' => 'kios', 'judul' => $nm . ' offline', 'keterangan' => 'Terakhir aktif ' . date('d/m H:i', strtotime($k['last_seen']))];
        }
    }
    $tanpaWajah = (int)nilai("SELECT COUNT(*) FROM penduduk WHERE (wajah_data IS NULL OR wajah_data = '') AND $fd", $pd);
    if ($tanpaWajah > 0 && adalah_pusat($u)) {
        $perhatian[] = ['tipe' => 'wajah', 'judul' => $tanpaWajah . ' warga belum punya data wajah', 'keterangan' => 'Belum bisa memakai kios'];
    }
    $gagal = semua("SELECT keterangan, COUNT(*) n, MAX(created_at) t FROM log_aktivitas WHERE aksi = 'gagal_masuk' AND created_at > (NOW() - INTERVAL 1 DAY) AND $fd GROUP BY keterangan HAVING n >= 3", $pd);
    foreach ($gagal as $g) {
        $perhatian[] = ['tipe' => 'keamanan', 'judul' => $g['n'] . ' kali gagal masuk', 'keterangan' => 'Akun ' . $g['keterangan'] . ' · ' . date('H:i', strtotime($g['t']))];
    }
    if ($status['ditolak'] > 0) {
        $perhatian[] = ['tipe' => 'surat', 'judul' => $status['ditolak'] . ' surat ditolak bulan ini', 'keterangan' => 'Lihat alasan di riwayat surat'];
    }

    balas([
        'pengguna'          => bentuk_pengguna($u),
        'desa'              => $desa ? desa_data($desa)['nama_desa'] : pengaturan()['kabupaten'],
        'desa_id'           => $desa,
        'jumlah_desa'       => (int)nilai("SELECT COUNT(*) FROM desa WHERE aktif = 1"),
        'penduduk'          => (int)nilai("SELECT COUNT(*) FROM penduduk WHERE $fd", $pd),
        'penerima_bansos'   => (int)nilai("SELECT COUNT(*) FROM penduduk WHERE status_bantuan = 'Menerima' AND $fd", $pd),
        'tanpa_wajah'       => $tanpaWajah,
        'surat_hari_ini'    => (int)nilai("SELECT COUNT(*) FROM surat WHERE DATE(created_at) = CURDATE() AND $fd", $pd),
        'surat_bulan_ini'   => array_sum($status),
        'surat_bulan_lalu'  => (int)nilai("SELECT COUNT(*) FROM surat WHERE created_at >= ? AND created_at < ? AND $fd", array_merge([$bulanLalu, $bulanIni], $pd)),
        'template_aktif'    => (int)nilai("SELECT COUNT(*) FROM template_surat WHERE aktif = 1 AND $fd", $pd),
        'template_total'    => (int)nilai("SELECT COUNT(*) FROM template_surat WHERE $fd", $pd),
        'status_bulan'      => $status,
        'mingguan'          => $mingguan,
        'kanal_bulan'       => $kanal,
        'kios_online'       => $kiosOnline,
        'kios_total'        => count($kios),
        'akun_online'       => $akunOnline,
        'akun_total'        => count($akun),
        'surat_terbaru'     => $terbaru,
        'perhatian'         => $perhatian,
        'desa_ringkas'      => adalah_pusat($u) && !$desa ? ringkas_desa() : [],
    ]);
}

/* =================================================================
   PENDUDUK
================================================================= */

function bentuk_penduduk(array $p, bool $lengkap = true): array
{
    $desil = desil_angka($p['kategori_desil'] ?? '');
    [$kelompok] = desil_kelompok($desil);
    $bantuan = bantuan_pisah($p['jenis_bantuan'] ?? '');
    $data = [
        'id'                => (int)$p['id'],
        'nik'               => $p['nik'],
        'nama'              => $p['nama'],
        'jenis_kelamin'     => $p['jenis_kelamin'] ?? null,
        'alamat'            => $p['alamat'] ?? null,
        'status_bantuan'    => $p['status_bantuan'] ?? 'Tidak Menerima',
        'jenis_bantuan'     => $bantuan,
        'desil'             => $desil,
        'kelompok_desil'    => $kelompok,
        'punya_wajah'       => !empty($p['wajah_data']),
        'punya_nfc'         => !empty($p['uid_nfc']),
        'punya_foto'        => !empty($p['foto_wajah']),
        'foto_v'            => $p['foto_diperbarui'] ?? ($p['wajah_diperbarui'] ?? null),
        'desa_id'           => isset($p['desa_id']) ? (int)$p['desa_id'] : null,
        'desa'              => $p['desa_nama'] ?? null,
    ];
    if ($lengkap) {
        $data += [
            'no_kk'             => $p['no_kk'] ?? null,
            'tempat_lahir'      => $p['tempat_lahir'] ?? null,
            'tanggal_lahir'     => $p['tanggal_lahir'] ?? null,
            'tanggal_lahir_teks'=> !empty($p['tanggal_lahir']) ? tanggal_indo($p['tanggal_lahir']) : null,
            'agama'             => $p['agama'] ?? null,
            'pekerjaan'         => $p['pekerjaan'] ?? null,
            'status_perkawinan' => $p['status_perkawinan'] ?? null,
            'status_ekonomi'    => $p['status_ekonomi'] ?? null,
            'rt'                => $p['rt'] ?? null,
            'rw'                => $p['rw'] ?? null,
            'golongan_darah'    => $p['golongan_darah'] ?? null,
            'kewarganegaraan'   => $p['kewarganegaraan'] ?? 'WNI',
            'uid_nfc'           => $p['uid_nfc'] ?? null,
            'wajah_diperbarui'  => $p['wajah_diperbarui'] ?? null,
            'created_at'        => $p['created_at'] ?? null,
        ];
    }
    return $data;
}

function r_penduduk()
{
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT, PERAN_KADES));
    $desa = desa_lingkup($u);
    $q = ambil('q');
    $filter = ambil('filter');
    $hal = max(1, (int)ambil('hal', 1));
    $per = 30;

    [$fd, $param] = filter_desa($desa, 'p.desa_id');
    $where = [$fd];
    if ($q !== '') {
        $where[] = '(p.nik LIKE ? OR p.nama LIKE ? OR p.alamat LIKE ?)';
        array_push($param, "%$q%", "%$q%", "%$q%");
    }
    if ($filter === 'bansos') {
        $where[] = "p.status_bantuan = 'Menerima'";
    } elseif ($filter === 'tanpa_wajah') {
        $where[] = "(p.wajah_data IS NULL OR p.wajah_data = '')";
    } elseif ($filter === 'tanpa_nfc') {
        $where[] = "(p.uid_nfc IS NULL OR p.uid_nfc = '')";
    }
    /* Saring per program bantuan (mis. PKH) */
    $program = ambil('bantuan');
    if ($program !== '' && array_key_exists($program, daftar_jenis_bantuan())) {
        $where[] = "p.status_bantuan = 'Menerima' AND FIND_IN_SET(?, REPLACE(p.jenis_bantuan, ', ', ',')) > 0";
        $param[] = $program;
    }
    /* Saring per desil kesejahteraan (1-10) */
    $desilQ = (int)ambil('desil');
    if ($desilQ >= 1 && $desilQ <= 10) {
        $where[] = 'p.kategori_desil IN (?, ?)';
        array_push($param, 'Desil ' . $desilQ, (string)$desilQ);
    }
    $w = implode(' AND ', $where);
    $total = (int)nilai("SELECT COUNT(*) FROM penduduk p WHERE $w", $param);
    $rows = semua("SELECT p.*, d.nama AS desa_nama FROM penduduk p LEFT JOIN desa d ON d.id = p.desa_id WHERE $w ORDER BY p.nama ASC LIMIT $per OFFSET " . (($hal - 1) * $per), $param);

    balas([
        'total' => $total,
        'hal'   => $hal,
        'lagi'  => $hal * $per < $total,
        'item'  => array_map(fn($p) => bentuk_penduduk($p, false), $rows),
    ]);
}

function r_penduduk_detail()
{
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT, PERAN_KADES));
    $p = satu("SELECT p.*, d.nama AS desa_nama FROM penduduk p LEFT JOIN desa d ON d.id = p.desa_id WHERE p.id = ?", [(int)ambil('id')]);
    if (!$p) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    pastikan_desa($u, $p['desa_id']);
    $data = bentuk_penduduk($p);
    $data['riwayat_surat'] = array_map('bentuk_surat_ringkas', semua("
        SELECT s.id, s.nomor_surat, s.jenis_surat, s.status, s.sumber, s.created_at, s.alasan_tolak, s.jumlah_cetak,
               ? AS nama, ? AS nik, us.nama AS petugas, pr.nama AS nama_kios
        FROM surat s LEFT JOIN users us ON us.id = s.dibuat_oleh LEFT JOIN perangkat pr ON pr.id = s.perangkat_id
        WHERE s.penduduk_id = ? ORDER BY s.created_at DESC LIMIT 20
    ", [$p['nama'], $p['nik'], (int)$p['id']]));
    balas($data);
}

function r_penduduk_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id', 0);
    $nik = preg_replace('/\D/', '', ambil('nik'));
    $nama = ambil('nama');
    $lama = $id > 0 ? satu("SELECT desa_id FROM penduduk WHERE id = ?", [$id]) : null;
    if ($id > 0 && !$lama) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    $desaId = desa_wajib(ambil('desa_id', $lama['desa_id'] ?? 0));

    if (!preg_match('/^\d{16}$/', $nik)) {
        gagal('NIK harus 16 digit angka.');
    }
    if ($nama === '') {
        gagal('Nama wajib diisi.');
    }
    if (nilai("SELECT id FROM penduduk WHERE nik = ? AND id <> ?", [$nik, $id])) {
        gagal('NIK sudah terdaftar pada warga lain.');
    }
    $noKk = preg_replace('/\D/', '', ambil('no_kk'));
    if ($noKk !== '' && strlen($noKk) !== 16) {
        gagal('Nomor KK harus 16 digit.');
    }
    $uid = nfc_normalisasi(ambil('uid_nfc'));
    if ($uid !== '' && nilai("SELECT id FROM penduduk WHERE uid_nfc = ? AND id <> ?", [$uid, $id])) {
        gagal('Kartu NFC ini sudah dipakai warga lain.');
    }
    $tgl = ambil('tanggal_lahir');
    if ($tgl !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
        gagal('Format tanggal lahir harus TTTT-BB-HH.');
    }
    $jk = in_array(ambil('jenis_kelamin'), ['Laki-laki', 'Perempuan'], true) ? ambil('jenis_kelamin') : null;
    $bantuan = ambil('jenis_bantuan', []);
    if (!is_array($bantuan)) {
        $bantuan = bantuan_pisah($bantuan);
    }
    $bantuan = array_values(array_intersect(array_keys(daftar_jenis_bantuan()), $bantuan));
    $desil = desil_angka(ambil('desil'));
    $ekonomi = ambil('status_ekonomi') === 'Tidak Mampu' ? 'Tidak Mampu' : 'Mampu';

    $kolom = [
        'nik' => $nik, 'nama' => mb_substr($nama, 0, 150), 'no_kk' => $noKk ?: null,
        'tempat_lahir' => ambil('tempat_lahir') ?: null, 'tanggal_lahir' => $tgl ?: null,
        'jenis_kelamin' => $jk, 'agama' => ambil('agama') ?: null,
        'pekerjaan' => ambil('pekerjaan') ?: null, 'status_perkawinan' => ambil('status_perkawinan') ?: null,
        'alamat' => ambil('alamat') ?: null, 'rt' => ambil('rt') ?: null, 'rw' => ambil('rw') ?: null,
        'golongan_darah' => ambil('golongan_darah') ?: null, 'kewarganegaraan' => ambil('kewarganegaraan') ?: 'WNI',
        'status_ekonomi' => $ekonomi, 'status_bantuan' => $bantuan ? 'Menerima' : 'Tidak Menerima',
        'jenis_bantuan' => $bantuan ? implode(', ', $bantuan) : null,
        'kategori_desil' => $desil ? 'Desil ' . $desil : null,
        'uid_nfc' => $uid ?: null,
        'desa_id' => $desaId,
    ];
    if ($id > 0) {
        $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($kolom)));
        jalankan("UPDATE penduduk SET $set WHERE id = ?", array_merge(array_values($kolom), [$id]));
        catat('ubah_penduduk', $nik . ' · ' . $nama, array_merge($u, ['desa_id' => $desaId]));
    } else {
        $nama_kolom = '`' . implode('`, `', array_keys($kolom)) . '`';
        $tanda = implode(', ', array_fill(0, count($kolom), '?'));
        $id = jalankan("INSERT INTO penduduk ($nama_kolom) VALUES ($tanda)", array_values($kolom));
        catat('tambah_penduduk', $nik . ' · ' . $nama, ['id' => $u['id'], 'nama' => $u['nama'], 'desa_id' => $desaId]);
    }
    if (ada_unggahan()) {
        simpan_pasfoto_warga($id, $nik);
    }
    balas(bentuk_penduduk(satu("SELECT p.*, d.nama AS desa_nama FROM penduduk p LEFT JOIN desa d ON d.id = p.desa_id WHERE p.id = ?", [$id])));
}

function r_penduduk_hapus()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $p = satu("SELECT id, nik, nama, foto_wajah FROM penduduk WHERE id = ?", [(int)ambil('id')]);
    if (!$p) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    jalankan("DELETE FROM penduduk WHERE id = ?", [(int)$p['id']]);
    hapus_foto($p['foto_wajah']);
    catat('hapus_penduduk', $p['nik'] . ' · ' . $p['nama'], $u);
    balas(null);
}

/** Admin pusat: kartu NFC ditempel di HP admin -> UID dipasangkan ke warga */
function r_penduduk_nfc()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $uid = nfc_normalisasi(ambil('uid'));
    $milik = $uid !== '' ? nfc_cari_penduduk($GLOBALS['conn'], $uid) : null;
    if ($milik && (int)$milik['id'] !== $id) {
        gagal('Kartu ini sudah terdaftar atas nama ' . ($milik['nama'] ?? 'warga lain') . '.');
    }
    jalankan("UPDATE penduduk SET uid_nfc = ? WHERE id = ?", [$uid ?: null, $id]);
    catat($uid ? 'daftar_nfc' : 'lepas_nfc', 'Penduduk #' . $id . ($uid ? ' · ' . $uid : ''), $u);
    balas(['uid_nfc' => $uid ?: null]);
}

/** Admin pusat: simpan data wajah (vektor ciri) + foto rujukan */
function r_penduduk_wajah()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $p = satu("SELECT id, nik, nama, foto_wajah FROM penduduk WHERE id = ?", [$id]);
    if (!$p) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    $data = ambil('data');
    $json = json_decode($data, true);
    if (!is_array($json) || empty($json['sampel']) || !is_array($json['sampel'])) {
        gagal('Data wajah tidak valid. Ulangi pengambilan wajah.');
    }

    /* Potongan wajah dipakai sebagai pas foto hanya bila warga belum punya pas foto */
    $namaFoto = null;
    if (empty($p['foto_wajah']) && !empty($_FILES['foto']['tmp_name']) && is_uploaded_file($_FILES['foto']['tmp_name'])) {
        if ($_FILES['foto']['size'] > 4 * 1024 * 1024) {
            gagal('Foto wajah terlalu besar (maks. 4 MB).');
        }
        $mime = jenis_gambar($_FILES['foto']['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            gagal('Foto wajah harus JPG atau PNG.');
        }
        $namaFoto = $p['nik'] . '_' . date('YmdHis') . ($mime === 'image/png' ? '.png' : '.jpg');
        if (!move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../uploads/wajah/' . $namaFoto)) {
            gagal('Foto wajah gagal disimpan. Periksa izin folder uploads/wajah.', 500);
        }
        hapus_foto($p['foto_wajah']);
    }

    jalankan(
        "UPDATE penduduk SET wajah_data = ?, wajah_diperbarui = NOW()" . ($namaFoto ? ", foto_wajah = ?, foto_diperbarui = NOW()" : "") . " WHERE id = ?",
        $namaFoto ? [$data, $namaFoto, $id] : [$data, $id]
    );
    catat('daftar_wajah', $p['nik'] . ' · ' . $p['nama'] . ' · ' . count($json['sampel']) . ' sampel', $u);
    balas(['punya_wajah' => true]);
}

function r_penduduk_wajah_hapus()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $p = satu("SELECT id, nik, nama, foto_wajah FROM penduduk WHERE id = ?", [(int)ambil('id')]);
    if (!$p) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    /* Pas foto tetap disimpan agar profil warga di kios tetap berfoto */
    jalankan("UPDATE penduduk SET wajah_data = NULL, wajah_diperbarui = NULL WHERE id = ?", [(int)$p['id']]);
    catat('hapus_wajah', $p['nik'] . ' · ' . $p['nama'], $u);
    balas(null);
}

/** Pas foto warga (hanya untuk petugas yang masuk, sesuai desanya) */
function r_penduduk_foto()
{
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT, PERAN_KADES));
    $p = satu("SELECT foto_wajah, desa_id FROM penduduk WHERE id = ?", [(int)ambil('id')]);
    if (!$p) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    pastikan_desa($u, $p['desa_id']);
    kirim_foto('wajah', $p['foto_wajah']);
}

/** Admin pusat: unggah / hapus pas foto warga (tanpa mengubah data wajah) */
function r_penduduk_foto_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $p = satu("SELECT id, nik, nama, foto_wajah FROM penduduk WHERE id = ?", [(int)ambil('id')]);
    if (!$p) {
        gagal('Data penduduk tidak ditemukan.', 404);
    }
    if (filter_var(ambil('hapus'), FILTER_VALIDATE_BOOLEAN)) {
        jalankan("UPDATE penduduk SET foto_wajah = NULL, foto_diperbarui = NOW() WHERE id = ?", [(int)$p['id']]);
        hapus_foto($p['foto_wajah']);
        catat('hapus_foto_warga', $p['nik'] . ' · ' . $p['nama'], $u);
        balas(['punya_foto' => false, 'foto_v' => date('Y-m-d H:i:s')]);
    }
    if (!ada_unggahan()) {
        gagal('Pilih foto terlebih dahulu.');
    }
    simpan_pasfoto_warga((int)$p['id'], $p['nik'], $p['foto_wajah']);
    catat('ganti_foto_warga', $p['nik'] . ' · ' . $p['nama'], $u);
    balas(['punya_foto' => true, 'foto_v' => date('Y-m-d H:i:s')]);
}

function simpan_pasfoto_warga(int $id, string $nik, $lama = null)
{
    if ($lama === null) {
        $lama = nilai("SELECT foto_wajah FROM penduduk WHERE id = ?", [$id]);
    }
    $nama = simpan_unggahan_foto('wajah', $nik);
    jalankan("UPDATE penduduk SET foto_wajah = ?, foto_diperbarui = NOW() WHERE id = ?", [$nama, $id]);
    hapus_foto($lama);
}

function hapus_foto($nama)
{
    if ($nama) {
        $path = __DIR__ . '/../uploads/wajah/' . basename($nama);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function r_bantuan_jenis()
{
    $hasil = [];
    foreach (daftar_jenis_bantuan() as $kode => [$label, $ket]) {
        $hasil[] = ['kode' => $kode, 'label' => $label, 'keterangan' => $ket];
    }
    $desil = [];
    foreach (daftar_desil() as $n => $ket) {
        $desil[] = ['angka' => $n, 'keterangan' => $ket];
    }
    balas(['bantuan' => $hasil, 'desil' => $desil]);
}

/* =================================================================
   TEMPLATE SURAT
================================================================= */

function bentuk_template(array $t, bool $isi = false): array
{
    $d = [
        'id'            => (int)$t['id'],
        'nama_template' => $t['nama_template'],
        'jenis_surat'   => $t['jenis_surat'],
        'aktif'         => (int)($t['aktif'] ?? 1) === 1,
        'dipakai'       => (int)($t['dipakai'] ?? 0),
        'pembuat'       => $t['pembuat'] ?? null,
        'diperbarui'    => $t['updated_at'] ?? $t['created_at'] ?? null,
        'desa'          => $t['desa'] ?? null,
        'bersama'       => ($t['desa_id'] ?? null) === null,
        'resmi'         => (int)($t['resmi'] ?? 0) === 1,
        'kode_singkat'  => $t['kode_singkat'] ?? null,
        'kode_klasifikasi' => $t['kode_klasifikasi'] ?? null,
        'jumlah_isian'  => count(isian_template($t)),
    ];
    if ($isi) {
        $d['isi_template'] = $t['isi_template'];
        $d['isian'] = isian_template($t);
    }
    return $d;
}

/**
 * Template yang berlaku untuk satu desa: template milik desa + template bersama (desa_id NULL).
 * Template bersama tidak ditampilkan bila desa punya salinannya sendiri (kode_singkat sama).
 * $desa null = semua template (Admin Pusat tanpa filter).
 */
function template_berlaku(?int $desa, bool $hanyaAktif = false, string $kolom = 't.*'): array
{
    $syarat = $desa ? "(t.desa_id = ? OR t.desa_id IS NULL)" : "1=1";
    $rows = semua("
        SELECT $kolom, d.nama AS desa, COALESCE(u2.nama, u1.nama) AS pembuat,
               (SELECT COUNT(*) FROM surat s WHERE s.template_id = t.id) AS dipakai
        FROM template_surat t
        LEFT JOIN users u1 ON u1.id = t.dibuat_oleh
        LEFT JOIN users u2 ON u2.id = t.diubah_oleh
        LEFT JOIN desa d ON d.id = t.desa_id
        WHERE $syarat
        ORDER BY t.aktif DESC, t.urutan, t.jenis_surat, t.updated_at DESC
    ", $desa ? [$desa] : []);
    if ($desa) {
        $milikDesa = [];
        foreach ($rows as $r) {
            if ($r['desa_id'] !== null && $r['kode_singkat']) {
                $milikDesa[$r['kode_singkat']] = true;
            }
        }
        $rows = array_values(array_filter($rows, fn($r) => !($r['desa_id'] === null && $r['kode_singkat'] && isset($milikDesa[$r['kode_singkat']]))));
    }
    if ($hanyaAktif) {
        $rows = array_values(array_filter($rows, fn($r) => (int)$r['aktif'] === 1));
    }
    return $rows;
}

function r_template()
{
    $u = wajib_peran(PERAN_SEMUA);
    $rows = template_berlaku(desa_lingkup($u));
    balas(['item' => array_map('bentuk_template', $rows), 'tag' => daftar_tag()]);
}

/** Salinan template bersama untuk satu desa (dipakai saat sekdes mengubah/menyembunyikan template bersama) */
function salin_template_ke_desa(array $t, array $u): int
{
    $desa = (int)$u['desa_id'];
    $ada = satu("SELECT id FROM template_surat WHERE desa_id = ? AND kode_singkat = ? LIMIT 1", [$desa, $t['kode_singkat']]);
    if ($ada) {
        return (int)$ada['id'];
    }
    return (int)jalankan("INSERT INTO template_surat (nama_template, jenis_surat, isi_template, aktif, kode_klasifikasi, kode_singkat, isian, resmi, urutan, dibuat_oleh, desa_id)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$t['nama_template'], $t['jenis_surat'], $t['isi_template'], (int)$t['aktif'], $t['kode_klasifikasi'], $t['kode_singkat'] ?: ('T' . $t['id']),
         $t['isian'], (int)$t['resmi'], (int)$t['urutan'], (int)$u['id'], $desa]);
}

function r_template_detail()
{
    $u = wajib_peran(PERAN_SEMUA);
    $t = satu("
        SELECT t.*, d.nama AS desa, COALESCE(u2.nama, u1.nama) AS pembuat, (SELECT COUNT(*) FROM surat s WHERE s.template_id = t.id) AS dipakai
        FROM template_surat t LEFT JOIN users u1 ON u1.id = t.dibuat_oleh LEFT JOIN users u2 ON u2.id = t.diubah_oleh
        LEFT JOIN desa d ON d.id = t.desa_id
        WHERE t.id = ?
    ", [(int)ambil('id')]);
    if (!$t) {
        gagal('Template tidak ditemukan.', 404);
    }
    if ($t['desa_id'] !== null) {
        pastikan_desa($u, $t['desa_id']);
    }
    $d = bentuk_template($t, true);
    $contoh = [
        'id' => 0, 'nama' => 'Budi Santoso', 'nik' => '1801010101900001', 'no_kk' => '1801010101900099',
        'tempat_lahir' => 'Kalianda', 'tanggal_lahir' => '1990-01-01', 'jenis_kelamin' => 'Laki-laki',
        'agama' => 'Islam', 'pekerjaan' => 'Petani', 'status_perkawinan' => 'Kawin',
        'alamat' => 'Dusun II', 'rt' => '002', 'rw' => '001', 'kewarganegaraan' => 'WNI', 'desa_id' => (int)$t['desa_id'],
    ];
    if ($t['desa_id'] === null) {
        $contoh['desa_id'] = (int)($u['desa_id'] ?? 0) ?: (int)nilai("SELECT id FROM desa ORDER BY id LIMIT 1");
    }
    $isianContoh = [];
    foreach ($d['isian'] as $f) {
        $isianContoh[$f['kode']] = $f['jenis'] === 'pilihan' ? ($f['pilihan'][0] ?? 'Contoh')
            : ($f['jenis'] === 'tanggal' ? date('Y-m-d') : ($f['jenis'] === 'angka' ? '1' : 'Contoh ' . mb_strtolower($f['label'])));
    }
    $d['pratinjau'] = halaman_surat(isi_template($t['isi_template'], $contoh, nomor_surat_baru((int)$contoh['desa_id'], 0, (string)$t['kode_klasifikasi']), tanggal_indo(date('Y-m-d')), $isianContoh, $d['isian']), 'Pratinjau dengan data contoh');
    balas($d);
}

/** Pratinjau isi editor (belum disimpan) dengan data contoh */
function r_template_pratinjau()
{
    wajib_post();
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT));
    $isi = (string)ambil('isi_template');
    $isi = preg_replace('#<(script|iframe|object|embed)[^>]*>.*?</\1>#is', '', $isi);
    $def = surat_isian_def(ambil('isian', []));
    $desa = (int)($u['desa_id'] ?? 0) ?: ((int)ambil('desa_id', 0) ?: (int)nilai("SELECT id FROM desa ORDER BY id LIMIT 1"));
    $contoh = [
        'id' => 0, 'nama' => 'Budi Santoso', 'nik' => '1810070101900001', 'no_kk' => '1810070101900099',
        'tempat_lahir' => 'Pringsewu', 'tanggal_lahir' => '1990-01-01', 'jenis_kelamin' => 'Laki-laki',
        'agama' => 'Islam', 'pekerjaan' => 'Petani', 'status_perkawinan' => 'Kawin',
        'alamat' => 'Dusun II', 'rt' => '002', 'rw' => '001', 'kewarganegaraan' => 'WNI', 'desa_id' => $desa,
    ];
    $isian = [];
    foreach ($def as $f) {
        $isian[$f['kode']] = $f['jenis'] === 'pilihan' ? ($f['pilihan'][0] ?? 'Contoh')
            : ($f['jenis'] === 'tanggal' ? date('Y-m-d') : ($f['jenis'] === 'angka' ? '1' : 'Contoh ' . mb_strtolower($f['label'])));
    }
    $nomor = nomor_surat_baru($desa, 0, (string)ambil('kode_klasifikasi'));
    balas(['html' => halaman_surat(isi_template($isi, $contoh, $nomor, tanggal_indo(date('Y-m-d')), $isian, $def), 'Pratinjau dengan data contoh')]);
}

function r_template_simpan()
{
    wajib_post();
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT));
    $id = (int)ambil('id', 0);
    $nama = mb_substr(ambil('nama_template'), 0, 150);
    $jenis = mb_substr(ambil('jenis_surat'), 0, 100);
    $isi = (string)ambil('isi_template');
    $aktif = ambil('aktif', '1') === '0' || ambil('aktif') === false ? 0 : 1;

    if ($nama === '' || $jenis === '' || trim(strip_tags($isi, '<img>')) === '') {
        gagal('Nama, jenis surat, dan isi template wajib diisi.');
    }
    $isi = preg_replace('#<(script|iframe|object|embed)[^>]*>.*?</\1>#is', '', $isi);
    $isi = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $isi);
    $isi = preg_replace('/javascript:/i', '', $isi);

    $klasifikasi = preg_replace('/[^0-9A-Za-z.]/', '', (string)ambil('kode_klasifikasi')) ?: null;
    $isianMasuk = ambil('isian', null);
    $isianJson = $isianMasuk === null ? null : json_encode(surat_isian_def(is_array($isianMasuk) ? $isianMasuk : (json_decode((string)$isianMasuk, true) ?: [])), JSON_UNESCAPED_UNICODE);

    if ($id > 0) {
        $lama = satu("SELECT * FROM template_surat WHERE id = ?", [$id]);
        if (!$lama) {
            gagal('Template tidak ditemukan.', 404);
        }
        if ($lama['desa_id'] === null && !adalah_pusat($u)) {
            /* Template bersama: Sekdes mengubah salinan untuk desanya saja */
            $id = salin_template_ke_desa($lama, $u);
        } elseif ($lama['desa_id'] !== null) {
            pastikan_desa($u, $lama['desa_id']);
        }
        jalankan("UPDATE template_surat SET nama_template = ?, jenis_surat = ?, isi_template = ?, aktif = ?, diubah_oleh = ?,
                  kode_klasifikasi = ?, isian = COALESCE(?, isian) WHERE id = ?", [$nama, $jenis, $isi, $aktif, (int)$u['id'], $klasifikasi, $isianJson, $id]);
        catat('ubah_template', $nama, $u);
    } else {
        $desaBaru = adalah_pusat($u) ? ((int)ambil('desa_id', 0) ?: null) : (int)$u['desa_id'];
        $id = jalankan("INSERT INTO template_surat (nama_template, jenis_surat, isi_template, aktif, dibuat_oleh, desa_id, kode_klasifikasi, isian, kode_singkat)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", [$nama, $jenis, $isi, $aktif, (int)$u['id'], $desaBaru, $klasifikasi, $isianJson ?? '[]', 'T' . substr(md5(uniqid('', true)), 0, 8)]);
        catat('tambah_template', $nama, $u);
    }
    balas(['id' => $id]);
}

function r_template_aktif()
{
    wajib_post();
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT));
    $id = (int)ambil('id');
    $t = satu("SELECT * FROM template_surat WHERE id = ?", [$id]);
    if (!$t) {
        gagal('Template tidak ditemukan.', 404);
    }
    if ($t['desa_id'] === null && !adalah_pusat($u)) {
        $id = salin_template_ke_desa($t, $u);
    } elseif ($t['desa_id'] !== null) {
        pastikan_desa($u, $t['desa_id']);
    }
    $aktif = filter_var(ambil('aktif'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    jalankan("UPDATE template_surat SET aktif = ?, diubah_oleh = ? WHERE id = ?", [$aktif, (int)$u['id'], $id]);
    catat($aktif ? 'tampilkan_template' : 'sembunyikan_template', 'Template #' . $id, $u);
    balas(['aktif' => (bool)$aktif]);
}

function r_template_hapus()
{
    wajib_post();
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT));
    $t = satu("SELECT id, nama_template, desa_id FROM template_surat WHERE id = ?", [(int)ambil('id')]);
    if (!$t) {
        gagal('Template tidak ditemukan.', 404);
    }
    if ($t['desa_id'] === null && !adalah_pusat($u)) {
        gagal('Template bersama semua desa hanya bisa dihapus Admin Pusat. Sembunyikan dari kios bila tidak dipakai.', 403);
    }
    pastikan_desa($u, $t['desa_id']);
    jalankan("DELETE FROM template_surat WHERE id = ?", [(int)$t['id']]);
    catat('hapus_template', $t['nama_template'], $u);
    balas(null);
}

/** Unggah gambar untuk template (kop, logo, stempel) — sama dengan web */
function r_template_gambar()
{
    wajib_post();
    $u = wajib_peran(array_merge(PERAN_SEKDES, PERAN_PUSAT));
    if (empty($_FILES['gambar']['tmp_name']) || !is_uploaded_file($_FILES['gambar']['tmp_name'])) {
        gagal('Pilih gambar terlebih dahulu.');
    }
    if ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
        gagal('Ukuran gambar maksimal 5 MB.');
    }
    $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = jenis_gambar($_FILES['gambar']['tmp_name']);
    if (!isset($boleh[$mime])) {
        gagal('Format gambar harus JPG, PNG, WEBP, atau GIF.');
    }
    $dir = __DIR__ . '/../uploads/template/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $nama = 'template_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $boleh[$mime];
    if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $dir . $nama)) {
        gagal('Gambar gagal disimpan.', 500);
    }
    catat('unggah_gambar', $nama, $u);
    balas(['url' => 'uploads/template/' . $nama, 'url_penuh' => url_dasar() . 'uploads/template/' . $nama]);
}

/**
 * Lambang untuk kop surat. Tanpa id desa = lambang kabupaten (berlaku semua desa),
 * dengan id desa = lambang khusus desa itu. hapus=1 untuk melepas.
 */
function r_kop_lambang()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $desa = (int)ambil('desa_id', 0);
    if (ambil('hapus') === '1') {
        if ($desa) {
            jalankan("UPDATE desa SET logo = NULL WHERE id = ?", [$desa]);
        } else {
            jalankan("DELETE FROM pengaturan WHERE kunci = 'logo_kop'");
        }
        catat('hapus_lambang_kop', $desa ? 'Desa #' . $desa : 'Kabupaten', $u);
        balas(pengaturan_segar());
    }
    if (empty($_FILES['gambar']['tmp_name']) || !is_uploaded_file($_FILES['gambar']['tmp_name'])) {
        gagal('Pilih gambar lambang terlebih dahulu.');
    }
    if ($_FILES['gambar']['size'] > 3 * 1024 * 1024) {
        gagal('Ukuran gambar maksimal 3 MB.');
    }
    $boleh = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $mime = jenis_gambar($_FILES['gambar']['tmp_name']);
    if (!isset($boleh[$mime])) {
        gagal('Format lambang harus PNG (disarankan, latar transparan), JPG, atau WEBP.');
    }
    $dir = __DIR__ . '/../uploads/kop/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $nama = ($desa ? 'lambang-desa-' . $desa : 'lambang-kabupaten') . '-' . date('YmdHis') . '.' . $boleh[$mime];
    if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $dir . $nama)) {
        gagal('Lambang gagal disimpan.', 500);
    }
    if ($desa) {
        jalankan("UPDATE desa SET logo = ? WHERE id = ?", ['uploads/kop/' . $nama, $desa]);
    } else {
        jalankan("REPLACE INTO pengaturan (kunci, nilai) VALUES ('logo_kop', ?)", ['uploads/kop/' . $nama]);
    }
    catat('unggah_lambang_kop', $nama, $u);
    balas(pengaturan_segar() + ['url' => 'uploads/kop/' . $nama]);
}

/* =================================================================
   SURAT
================================================================= */

function bentuk_surat_ringkas(array $s): array
{
    $petugas = $s['sumber'] === 'kios' ? ($s['nama_kios'] ?? 'Kios') : ($s['petugas'] ?? 'Petugas desa');
    return [
        'id'           => (int)$s['id'],
        'nomor_surat'  => $s['nomor_surat'],
        'jenis_surat'  => $s['jenis_surat'],
        'status'       => $s['status'],
        'alasan_tolak' => $s['alasan_tolak'] ?? null,
        'sumber'       => $s['sumber'] ?? 'web',
        'kanal'        => label_sumber($s['sumber'] ?? 'web'),
        'petugas'      => $petugas,
        'nama'         => $s['nama'] ?? 'Data terhapus',
        'nik'          => $s['nik'] ?? null,
        'jumlah_cetak' => (int)($s['jumlah_cetak'] ?? 1),
        'waktu'        => $s['created_at'],
        'desa'         => $s['desa'] ?? null,
    ];
}

function r_surat()
{
    $u = wajib_peran(PERAN_SEMUA);
    $q = ambil('q');
    $status = ambil('status');
    $sumber = ambil('sumber');
    $jenis = ambil('jenis');
    $periode = ambil('periode');
    $hal = max(1, (int)ambil('hal', 1));
    $per = 30;

    [$fs, $param] = filter_desa(desa_lingkup($u), 's.desa_id');
    $where = [$fs];
    if ($q !== '') {
        $where[] = '(p.nama LIKE ? OR p.nik LIKE ? OR s.nomor_surat LIKE ? OR s.jenis_surat LIKE ?)';
        array_push($param, "%$q%", "%$q%", "%$q%", "%$q%");
    }
    if (in_array($status, ['berhasil', 'diproses', 'ditolak'], true)) {
        $where[] = 's.status = ?';
        $param[] = $status;
    }
    if (in_array($sumber, ['kios', 'sekdes', 'web'], true)) {
        $where[] = 's.sumber = ?';
        $param[] = $sumber;
    }
    if ($jenis !== '') {
        $where[] = 's.jenis_surat = ?';
        $param[] = $jenis;
    }
    if ($periode === 'hari') {
        $where[] = 'DATE(s.created_at) = CURDATE()';
    } elseif ($periode === 'minggu') {
        $where[] = 's.created_at >= (CURDATE() - INTERVAL 6 DAY)';
    } elseif ($periode === 'bulan') {
        $where[] = "s.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
    }
    /* Saring bulan tertentu (dipakai dari halaman laporan) */
    $bln = (int)ambil('bulan');
    $thn = (int)ambil('tahun');
    if ($bln >= 1 && $bln <= 12 && $thn >= 2000 && $thn <= 2100) {
        $awal = sprintf('%04d-%02d-01', $thn, $bln);
        $where[] = 's.created_at >= ? AND s.created_at < ?';
        array_push($param, $awal, date('Y-m-d', strtotime($awal . ' +1 month')));
    }
    $w = implode(' AND ', $where);
    $dari = "FROM surat s
        LEFT JOIN penduduk p ON p.id = s.penduduk_id
        LEFT JOIN users us ON us.id = s.dibuat_oleh
        LEFT JOIN perangkat pr ON pr.id = s.perangkat_id
        LEFT JOIN desa ds ON ds.id = s.desa_id
        WHERE $w";
    $total = (int)nilai("SELECT COUNT(*) $dari", $param);
    $rows = semua("
        SELECT s.id, s.nomor_surat, s.jenis_surat, s.status, s.sumber, s.created_at, s.alasan_tolak, s.jumlah_cetak,
               p.nama, p.nik, us.nama AS petugas, pr.nama AS nama_kios, ds.nama AS desa
        $dari ORDER BY s.created_at DESC LIMIT $per OFFSET " . (($hal - 1) * $per), $param);

    balas([
        'total' => $total,
        'hal'   => $hal,
        'lagi'  => $hal * $per < $total,
        'jenis' => [],
        'item'  => array_map('bentuk_surat_ringkas', $rows),
    ]);
}

function r_surat_detail()
{
    $u = wajib_peran(PERAN_SEMUA);
    $s = satu("
        SELECT s.*, p.nama, p.nik, us.nama AS petugas, pr.nama AS nama_kios, ds.nama AS desa
        FROM surat s LEFT JOIN penduduk p ON p.id = s.penduduk_id
        LEFT JOIN users us ON us.id = s.dibuat_oleh LEFT JOIN perangkat pr ON pr.id = s.perangkat_id
        LEFT JOIN desa ds ON ds.id = s.desa_id
        WHERE s.id = ?
    ", [(int)ambil('id')]);
    if (!$s) {
        gagal('Surat tidak ditemukan.', 404);
    }
    pastikan_desa($u, $s['desa_id']);
    $d = bentuk_surat_ringkas($s);
    $kaki = 'No. ' . ($s['nomor_surat'] ?: '-') . ' · ' . label_sumber($s['sumber']) . ' · Sah setelah dibubuhi tanda tangan dan cap basah petugas balai desa.';
    $d['html'] = halaman_surat((string)$s['isi_surat'], $kaki);
    balas($d);
}

function r_surat_pratinjau()
{
    wajib_post();
    $u = wajib_peran(PERAN_SEKDES);
    [$p, $t] = ambil_penduduk_template((int)ambil('penduduk_id'), (int)ambil('template_id'), $u);
    $isi = isi_template($t['isi_template'], $p, nomor_surat_baru((int)$p['desa_id'], 0, (string)$t['kode_klasifikasi']), tanggal_indo(date('Y-m-d')), ambil_isian($t, false), isian_template($t));
    balas(['html' => halaman_surat($isi, 'Pratinjau — nomor surat final terbit saat dicetak')]);
}

function r_surat_cetak()
{
    wajib_post();
    $u = wajib_peran(PERAN_SEKDES);
    [$p, $t] = ambil_penduduk_template((int)ambil('penduduk_id'), (int)ambil('template_id'), $u);
    [$id, $nomor, $html] = simpan_surat($p, $t, 'sekdes', (int)$u['id'], 0, $u['nama'] . ' (manual)', ambil_isian($t, false));
    catat('cetak_manual', $nomor . ' · ' . $t['jenis_surat'] . ' · ' . $p['nama'], $u);
    balas(['id' => $id, 'nomor_surat' => $nomor, 'html' => $html]);
}

function r_surat_cetak_ulang()
{
    wajib_post();
    $u = wajib_peran(PERAN_SEKDES);
    $id = (int)ambil('id');
    pastikan_desa($u, nilai("SELECT desa_id FROM surat WHERE id = ?", [$id]));
    jalankan("UPDATE surat SET jumlah_cetak = jumlah_cetak + 1 WHERE id = ?", [$id]);
    catat('cetak_ulang', 'Surat #' . $id, $u);
    balas(null);
}

function r_surat_status()
{
    wajib_post();
    $u = wajib_peran(PERAN_SEKDES);
    $id = (int)ambil('id');
    pastikan_desa($u, nilai("SELECT desa_id FROM surat WHERE id = ?", [$id]));
    $status = ambil('status');
    $alasan = ambil('alasan');
    if (!in_array($status, ['berhasil', 'diproses', 'ditolak'], true)) {
        gagal('Status tidak valid.');
    }
    if ($status === 'ditolak' && $alasan === '') {
        gagal('Tuliskan alasan penolakan.');
    }
    jalankan("UPDATE surat SET status = ?, alasan_tolak = ? WHERE id = ?", [$status, $status === 'ditolak' ? mb_substr($alasan, 0, 255) : null, $id]);
    catat('status_surat', 'Surat #' . $id . ' → ' . $status, $u);
    balas(null);
}

function ambil_penduduk_template(int $pid, int $tid, array $u): array
{
    $p = satu("SELECT * FROM penduduk WHERE id = ?", [$pid]);
    $t = satu("SELECT * FROM template_surat WHERE id = ?", [$tid]);
    if (!$p) {
        gagal('Pilih warga terlebih dahulu.');
    }
    if (!$t) {
        gagal('Pilih template surat terlebih dahulu.');
    }
    pastikan_desa($u, $p['desa_id']);
    if ($t['desa_id'] !== null) {
        pastikan_desa($u, $t['desa_id']);
    }
    return [$p, $t];
}

/* =================================================================
   LAPORAN
================================================================= */

function r_laporan()
{
    $u = wajib_peran(PERAN_SEMUA);
    $desa = desa_lingkup($u);
    $bulan = (int)ambil('bulan', date('n'));
    $tahun = (int)ambil('tahun', date('Y'));
    if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
        gagal('Periode tidak valid.');
    }
    $d = data_laporan($bulan, $tahun, $desa);
    if (ambil('html') === '1' || ambil('html') === 1) {
        catat('cetak_laporan', $d['periode'] . ' · ' . $d['desa'], $u);
        $d['html'] = html_laporan($d, $u['nama'] . ' — ' . label_peran($u['role']), $desa);
    }
    unset($d['daftar']);
    balas($d);
}

/** Laporan bulanan sebagai berkas PDF (diunduh aplikasi HP & panel web) */
function r_laporan_pdf()
{
    $u = wajib_peran(PERAN_SEMUA);
    $desa = desa_lingkup($u);
    $bulan = (int)ambil('bulan', date('n'));
    $tahun = (int)ambil('tahun', date('Y'));
    if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
        gagal('Periode tidak valid.');
    }
    $d = data_laporan($bulan, $tahun, $desa);
    $isi = pdf_laporan($d, $u['nama'] . ' - ' . label_peran($u['role']), $desa);
    catat('unduh_laporan_pdf', $d['periode'] . ' · ' . $d['desa'], $u);
    $nama = 'Laporan_ADMISTRA_' . preg_replace('/[^A-Za-z0-9]+/', '_', $d['periode']) . '.pdf';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nama . '"');
    header('Content-Length: ' . strlen($isi));
    header('Cache-Control: no-store');
    echo $isi;
    exit;
}

/* =================================================================
   PEMANTAUAN PERANGKAT (kades & pusat)
================================================================= */

function daftar_akun_status(?int $desa = null): array
{
    [$fd, $pd] = filter_desa($desa, 'u.desa_id');
    $rows = semua("
        SELECT u.id, u.nama, u.username, u.role, u.jabatan, u.aktif, u.telepon, u.last_login, u.desa_id, u.foto, u.foto_diperbarui, d.nama AS desa,
               MAX(CASE WHEN s.dicabut = 0 THEN s.last_seen END) AS last_seen,
               SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN s.dicabut = 0 THEN s.perangkat_info END ORDER BY s.last_seen DESC SEPARATOR '||'), '||', 1) AS perangkat_info,
               SUM(CASE WHEN s.dicabut = 0 THEN 1 ELSE 0 END) AS sesi_aktif
        FROM users u LEFT JOIN sesi s ON s.user_id = u.id LEFT JOIN desa d ON d.id = u.desa_id
        WHERE $fd
        GROUP BY u.id ORDER BY FIELD(u.role, 'admin_pusat', 'kades', 'sekdes', 'admin'), d.nama, u.nama
    ", $pd);
    return array_map(fn($r) => [
        'id'             => (int)$r['id'],
        'nama'           => $r['nama'],
        'username'       => $r['username'],
        'role'           => $r['role'],
        'peran'          => label_peran($r['role']),
        'jabatan'        => $r['jabatan'],
        'telepon'        => $r['telepon'],
        'aktif'          => (int)$r['aktif'] === 1,
        'online'         => (int)$r['aktif'] === 1 && online($r['last_seen']),
        'last_seen'      => $r['last_seen'],
        'last_login'     => $r['last_login'],
        'perangkat_info' => $r['perangkat_info'],
        'sesi_aktif'     => (int)$r['sesi_aktif'],
        'desa_id'        => $r['desa_id'] ? (int)$r['desa_id'] : null,
        'desa'           => $r['desa'] ?? null,
        'punya_foto'     => !empty($r['foto']),
        'foto_v'         => $r['foto_diperbarui'],
    ], $rows);
}

function daftar_kios_status(?int $desa = null): array
{
    [$fd, $pd] = filter_desa($desa, 'k.desa_id');
    $rows = semua("
        SELECT k.*, d.nama AS desa, (SELECT COUNT(*) FROM surat s WHERE s.perangkat_id = k.id AND DATE(s.created_at) = CURDATE()) AS surat_hari_ini
        FROM perangkat k LEFT JOIN desa d ON d.id = k.desa_id WHERE k.jenis = 'kios' AND $fd ORDER BY d.nama, k.kode
    ", $pd);
    return array_map(fn($k) => [
        'id'             => (int)$k['id'],
        'kode'           => $k['kode'],
        'nama'           => $k['nama'],
        'lokasi'         => $k['lokasi'],
        'aktif'          => (int)$k['aktif'] === 1,
        'teraktivasi'    => !empty($k['token_hash']),
        'online'         => !empty($k['token_hash']) && online($k['last_seen']),
        'last_seen'      => $k['last_seen'],
        'info'           => $k['info'],
        'surat_hari_ini' => (int)$k['surat_hari_ini'],
        'desa_id'        => $k['desa_id'] ? (int)$k['desa_id'] : null,
        'desa'           => $k['desa'] ?? null,
    ], $rows);
}

function r_perangkat()
{
    $u = wajib_peran(array_merge(PERAN_KADES, PERAN_PUSAT));
    $desa = desa_lingkup($u);
    $akun = daftar_akun_status($desa);
    if (!adalah_pusat($u)) {
        /* Kades memantau sekretaris desanya */
        $akun = array_values(array_filter($akun, fn($a) => in_array($a['role'], PERAN_SEKDES, true)));
    }
    balas(['kios' => daftar_kios_status($desa), 'akun' => array_values($akun), 'batas_online_detik' => BATAS_ONLINE_DETIK]);
}

/* =================================================================
   ADMIN PUSAT — akun, kios, pengaturan, audit
================================================================= */

function r_akun_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id', 0);
    $nama = ambil('nama');
    $username = strtolower(preg_replace('/[^a-zA-Z0-9._]/', '', ambil('username')));
    $role = ambil('role');
    $sandi = (string)ambil('password');

    if ($nama === '' || $username === '') {
        gagal('Nama dan nama pengguna wajib diisi.');
    }
    if (!in_array($role, ['sekdes', 'kades', 'admin_pusat'], true)) {
        gagal('Peran tidak valid.');
    }
    $desaId = $role === 'admin_pusat' ? null : desa_wajib(ambil('desa_id', 0));
    if (nilai("SELECT id FROM users WHERE LOWER(username) = ? AND id <> ?", [$username, $id])) {
        gagal('Nama pengguna sudah dipakai.');
    }
    if ($id === 0 && mb_strlen($sandi) < 6) {
        gagal('Kata sandi minimal 6 karakter.');
    }
    if ($id > 0 && $sandi !== '' && mb_strlen($sandi) < 6) {
        gagal('Kata sandi minimal 6 karakter.');
    }
    $jabatan = ambil('jabatan') ?: label_peran($role);
    $telepon = ambil('telepon') ?: null;

    if ($id > 0) {
        if ($id === (int)$u['id'] && $role !== 'admin_pusat') {
            gagal('Anda tidak bisa mengubah peran akun sendiri.');
        }
        jalankan("UPDATE users SET nama = ?, username = ?, role = ?, jabatan = ?, telepon = ?, desa_id = ? WHERE id = ?", [$nama, $username, $role, $jabatan, $telepon, $desaId, $id]);
        if ($sandi !== '') {
            jalankan("UPDATE users SET password = ? WHERE id = ?", [password_hash($sandi, PASSWORD_DEFAULT), $id]);
            jalankan("UPDATE sesi SET dicabut = 1 WHERE user_id = ? AND id <> ?", [$id, (int)$u['sesi_id']]);
        }
        catat('ubah_akun', $username . ' (' . label_peran($role) . ')', array_merge($u, ['desa_id' => $desaId]));
    } else {
        $id = jalankan("INSERT INTO users (nama, username, password, role, jabatan, telepon, aktif, desa_id) VALUES (?, ?, ?, ?, ?, ?, 1, ?)", [$nama, $username, password_hash($sandi, PASSWORD_DEFAULT), $role, $jabatan, $telepon, $desaId]);
        catat('tambah_akun', $username . ' (' . label_peran($role) . ')', ['id' => $u['id'], 'nama' => $u['nama'], 'desa_id' => $desaId]);
    }
    if (ada_unggahan()) {
        $lama = nilai("SELECT foto FROM users WHERE id = ?", [$id]);
        $berkas = simpan_unggahan_foto('profil', 'u' . $id);
        jalankan("UPDATE users SET foto = ?, foto_diperbarui = NOW() WHERE id = ?", [$berkas, $id]);
        hapus_berkas_foto('profil', $lama);
    }
    balas(['id' => $id]);
}

function r_akun_aktif()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $aktif = filter_var(ambil('aktif'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    if ($id === (int)$u['id']) {
        gagal('Anda tidak bisa menonaktifkan akun sendiri.');
    }
    jalankan("UPDATE users SET aktif = ? WHERE id = ?", [$aktif, $id]);
    if (!$aktif) {
        jalankan("UPDATE sesi SET dicabut = 1 WHERE user_id = ?", [$id]);
    }
    $nama = nilai("SELECT username FROM users WHERE id = ?", [$id]);
    catat($aktif ? 'aktifkan_akun' : 'nonaktifkan_akun', (string)$nama, $u);
    balas(['aktif' => (bool)$aktif]);
}

function r_akun_keluarkan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    jalankan("UPDATE sesi SET dicabut = 1 WHERE user_id = ? AND id <> ?", [$id, (int)$u['sesi_id']]);
    catat('paksa_keluar', (string)nilai("SELECT username FROM users WHERE id = ?", [$id]), $u);
    balas(null);
}

function r_kios_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id', 0);
    $kode = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', ambil('kode')));
    $nama = ambil('nama');
    $lokasi = ambil('lokasi') ?: null;
    $pin = preg_replace('/\D/', '', ambil('pin'));
    $lamaDesa = $id > 0 ? nilai("SELECT desa_id FROM perangkat WHERE id = ?", [$id]) : 0;
    $desaId = desa_wajib(ambil('desa_id', $lamaDesa));

    if ($kode === '' || $nama === '') {
        gagal('Kode dan nama kios wajib diisi.');
    }
    if (nilai("SELECT id FROM perangkat WHERE kode = ? AND id <> ?", [$kode, $id])) {
        gagal('Kode kios sudah dipakai.');
    }
    if (($id === 0 || $pin !== '') && strlen($pin) < 6) {
        gagal('PIN aktivasi minimal 6 angka.');
    }
    if ($id > 0) {
        jalankan("UPDATE perangkat SET kode = ?, nama = ?, lokasi = ?, desa_id = ? WHERE id = ? AND jenis = 'kios'", [$kode, $nama, $lokasi, $desaId, $id]);
        if ($pin !== '') {
            jalankan("UPDATE perangkat SET pin_hash = ? WHERE id = ?", [password_hash($pin, PASSWORD_DEFAULT), $id]);
        }
        catat('ubah_kios', $kode, array_merge($u, ['desa_id' => $desaId]));
    } else {
        $id = jalankan("INSERT INTO perangkat (jenis, kode, nama, lokasi, pin_hash, desa_id) VALUES ('kios', ?, ?, ?, ?, ?)", [$kode, $nama, $lokasi, password_hash($pin, PASSWORD_DEFAULT), $desaId]);
        catat('tambah_kios', $kode, ['id' => $u['id'], 'nama' => $u['nama'], 'desa_id' => $desaId]);
    }
    balas(['id' => $id]);
}

function r_kios_aktif()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $aktif = filter_var(ambil('aktif'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    jalankan("UPDATE perangkat SET aktif = ? WHERE id = ? AND jenis = 'kios'", [$aktif, $id]);
    catat($aktif ? 'aktifkan_kios' : 'nonaktifkan_kios', (string)nilai("SELECT kode FROM perangkat WHERE id = ?", [$id]), $u);
    balas(['aktif' => (bool)$aktif]);
}

/** Cabut aktivasi: kios harus memasukkan kode + PIN lagi */
function r_kios_cabut()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    jalankan("UPDATE perangkat SET token_hash = NULL WHERE id = ? AND jenis = 'kios'", [$id]);
    catat('cabut_kios', (string)nilai("SELECT kode FROM perangkat WHERE id = ?", [$id]), $u);
    balas(null);
}

function r_kios_hapus()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $kode = nilai("SELECT kode FROM perangkat WHERE id = ? AND jenis = 'kios'", [$id]);
    jalankan("DELETE FROM perangkat WHERE id = ? AND jenis = 'kios'", [$id]);
    catat('hapus_kios', (string)$kode, $u);
    balas(null);
}

function r_pengaturan()
{
    $u = wajib_peran(PERAN_SEMUA);
    balas(array_merge(pengaturan(), ['jumlah_desa' => (int)nilai("SELECT COUNT(*) FROM desa")]));
}

function r_pengaturan_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    foreach (['kabupaten', 'ambang_wajah'] as $k) {
        $v = ambil($k, null);
        if ($v === null || $v === '') {
            continue;
        }
        if ($k === 'ambang_wajah') {
            $v = (string)max(0.6, min(0.98, (float)$v));
        }
        jalankan("REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)", [$k, mb_substr((string)$v, 0, 255)]);
    }
    catat('ubah_pengaturan', 'Pengaturan kabupaten', $u);
    balas(pengaturan_segar());
}

function pengaturan_segar(): array
{
    $p = [];
    foreach (semua("SELECT kunci, nilai FROM pengaturan") as $b) {
        $p[$b['kunci']] = $b['nilai'];
    }
    return array_merge(pengaturan(), $p);
}

function r_akun()
{
    wajib_peran(PERAN_PUSAT);
    balas(daftar_akun_status());
}

function r_audit()
{
    $u = wajib_peran(PERAN_PUSAT);
    $hal = max(1, (int)ambil('hal', 1));
    $q = ambil('q');
    $per = 40;
    [$fd, $param] = filter_desa(desa_lingkup($u), 'l.desa_id');
    $where = $fd;
    if ($q !== '') {
        $where .= ' AND (l.aksi LIKE ? OR l.keterangan LIKE ? OR l.aktor_nama LIKE ?)';
        array_push($param, "%$q%", "%$q%", "%$q%");
    }
    $total = (int)nilai("SELECT COUNT(*) FROM log_aktivitas l WHERE $where", $param);
    $rows = semua("SELECT l.*, d.nama AS desa FROM log_aktivitas l LEFT JOIN desa d ON d.id = l.desa_id WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET " . (($hal - 1) * $per), $param);
    balas([
        'total' => $total,
        'lagi'  => $hal * $per < $total,
        'item'  => array_map(fn($r) => [
            'id'         => (int)$r['id'],
            'aktor_tipe' => $r['aktor_tipe'],
            'aktor'      => $r['aktor_nama'],
            'aksi'       => $r['aksi'],
            'keterangan' => $r['keterangan'],
            'waktu'      => $r['created_at'],
            'desa'       => $r['desa'] ?? null,
        ], $rows),
    ]);
}

/* =================================================================
   KIOS MASYARAKAT
================================================================= */

function r_kios_aktivasi()
{
    wajib_post();
    $kode = strtoupper(trim(ambil('kode')));
    $pin = (string)ambil('pin');
    $k = satu("SELECT * FROM perangkat WHERE kode = ? AND jenis = 'kios'", [$kode]);
    if (!$k || !password_verify($pin, $k['pin_hash'])) {
        catat('gagal_aktivasi_kios', $kode, ['id' => 0, 'nama' => 'Kios ' . $kode, 'desa_id' => $k['desa_id'] ?? null], 'kios');
        gagal('Kode kios atau PIN salah.', 401);
    }
    $token = token_baru();
    jalankan("UPDATE perangkat SET token_hash = ?, info = ?, diaktivasi_at = NOW(), last_seen = NOW() WHERE id = ?", [hash('sha256', $token), mb_substr(ambil('perangkat_info'), 0, 150), (int)$k['id']]);
    catat('aktivasi_kios', $kode . ' · ' . ambil('perangkat_info'), aktor_kios($k), 'kios');
    balas(['token' => $token, 'kios' => ['kode' => $k['kode'], 'nama' => $k['nama'], 'lokasi' => $k['lokasi']], 'desa' => desa_data($k['desa_id'])['nama_desa']]);
}

function r_kios_status()
{
    $k = kios_aktif();
    $dd = desa_data($k['desa_id']);
    balas([
        'kios'          => ['kode' => $k['kode'], 'nama' => $k['nama'], 'lokasi' => $k['lokasi']],
        'desa'          => $dd['nama_desa'],
        'kecamatan'     => $dd['kecamatan'],
        'kabupaten'     => $dd['kabupaten'],
        'ambang_wajah'  => (float)pengaturan()['ambang_wajah'],
    ]);
}

function r_kios_cari()
{
    wajib_post();
    $k = kios_aktif();
    $kode = ambil('kode');
    $nik = nfc_cari_nik($GLOBALS['conn'], $kode);
    if (!$nik) {
        $angka = preg_replace('/\D/', '', $kode);
        gagal(strlen($angka) === 16 && $angka === $kode
            ? 'NIK belum terdaftar. Silakan menuju loket pelayanan.'
            : 'Kartu belum terdaftar. Masukkan NIK secara manual atau daftarkan kartu ke admin.', 404);
    }
    warga_kios($k, $nik);
    balas(['nik' => $nik]);
}

function r_kios_warga()
{
    $k = kios_aktif();
    $p = warga_kios($k, preg_replace('/\D/', '', ambil('nik')));
    $d = bentuk_penduduk($p);
    unset($d['uid_nfc'], $d['jenis_bantuan'], $d['desil'], $d['kelompok_desil'], $d['status_bantuan'], $d['status_ekonomi']);
    $d['wajah_data'] = $p['wajah_data'] ?: null;
    $d['desa'] = desa_data($k['desa_id'])['nama_desa'];
    balas($d);
}

/** Pas foto warga untuk layar kios (profil seperti KTP) */
function r_kios_foto()
{
    $k = kios_aktif();
    $p = warga_kios($k, preg_replace('/\D/', '', ambil('nik')));
    kirim_foto('wajah', $p['foto_wajah']);
}

function r_kios_verifikasi()
{
    wajib_post();
    $k = kios_aktif();
    $p = warga_kios($k, preg_replace('/\D/', '', ambil('nik')));
    if (empty($p['wajah_data'])) {
        gagal('Wajah Anda belum terdaftar. Silakan menuju loket untuk pendaftaran wajah.', 409);
    }
    $gagalBaru = (int)nilai("
        SELECT COUNT(*) FROM log_aktivitas
        WHERE aksi = 'wajah_tidak_cocok' AND keterangan LIKE ? AND created_at > (NOW() - INTERVAL 10 MINUTE)
    ", [$p['nik'] . '%']);
    if ($gagalBaru >= 5) {
        gagal('Verifikasi wajah gagal berulang kali. Silakan menuju loket pelayanan.', 429);
    }
    $skor = (float)ambil('skor', 0);
    $ambang = (float)pengaturan()['ambang_wajah'];
    $cocok = filter_var(ambil('cocok'), FILTER_VALIDATE_BOOLEAN) && $skor >= $ambang;
    if (!$cocok) {
        catat('wajah_tidak_cocok', $p['nik'] . ' · skor ' . number_format($skor, 3), aktor_kios($k), 'kios');
        gagal('Wajah tidak cocok dengan data terdaftar. Coba lagi dengan pencahayaan yang cukup.', 422);
    }
    jalankan("DELETE FROM tiket_kios WHERE kadaluarsa < NOW()");
    $tiket = token_baru();
    jalankan("INSERT INTO tiket_kios (tiket_hash, perangkat_id, penduduk_id, skor, kadaluarsa) VALUES (?, ?, ?, ?, NOW() + INTERVAL 10 MINUTE)", [hash('sha256', $tiket), (int)$k['id'], (int)$p['id'], $skor]);
    catat('wajah_cocok', $p['nik'] . ' · skor ' . number_format($skor, 3), aktor_kios($k), 'kios');
    balas(['tiket' => $tiket, 'berlaku_detik' => 600]);
}

/** Penduduk dari tiket verifikasi wajah */
function kios_warga_tiket(array $k): array
{
    $tiket = $_SERVER['HTTP_X_KIOS_TIKET'] ?? '';
    $row = $tiket === '' ? null : satu("
        SELECT p.* FROM tiket_kios t JOIN penduduk p ON p.id = t.penduduk_id
        WHERE t.tiket_hash = ? AND t.perangkat_id = ? AND t.kadaluarsa > NOW()
    ", [hash('sha256', $tiket), (int)$k['id']]);
    if (!$row) {
        gagal('Sesi layanan berakhir. Silakan mulai lagi dari awal.', 401, ['kode' => 'TIKET_HABIS']);
    }
    return $row;
}

function r_kios_bantuan()
{
    $k = kios_aktif();
    $p = kios_warga_tiket($k);
    $daftar = daftar_jenis_bantuan();
    $bantuan = array_map(fn($b) => [
        'kode' => $b,
        'label' => $daftar[$b][0] ?? $b,
        'keterangan' => $daftar[$b][1] ?? '',
    ], bantuan_pisah($p['jenis_bantuan'] ?? ''));
    $desil = desil_angka($p['kategori_desil'] ?? '');
    [$kelompok] = desil_kelompok($desil);
    catat('cek_bantuan', $p['nik'], aktor_kios($k), 'kios');
    balas([
        'nama'            => $p['nama'],
        'nik'             => $p['nik'],
        'menerima'        => ($p['status_bantuan'] ?? '') === 'Menerima' && $bantuan,
        'bantuan'         => $bantuan,
        'desil'           => $desil,
        'keterangan_desil'=> $desil ? daftar_desil()[$desil] : null,
        'kelompok'        => $kelompok,
        'status_ekonomi'  => $p['status_ekonomi'] ?? null,
        'diperbarui'      => $p['updated_at'] ?? $p['created_at'],
    ]);
}

function r_kios_template()
{
    $k = kios_aktif();
    kios_warga_tiket($k);
    $rows = template_berlaku((int)$k['desa_id'], true);
    balas(array_map(fn($t) => bentuk_template($t, false) + ['isian' => isian_template($t)], $rows));
}

function r_kios_pratinjau()
{
    wajib_post();
    $k = kios_aktif();
    $p = kios_warga_tiket($k);
    $t = satu("SELECT * FROM template_surat WHERE id = ? AND aktif = 1 AND (desa_id = ? OR desa_id IS NULL)", [(int)ambil('template_id'), (int)$k['desa_id']]);
    if (!$t) {
        gagal('Jenis surat tidak tersedia.', 404);
    }
    $isi = isi_template($t['isi_template'], $p, nomor_surat_baru((int)$p['desa_id'], 0, (string)$t['kode_klasifikasi']), tanggal_indo(date('Y-m-d')), ambil_isian($t, true), isian_template($t));
    balas(['html' => halaman_surat($isi, 'Pratinjau — nomor surat final terbit saat dicetak'), 'jenis_surat' => $t['jenis_surat']]);
}

function r_kios_cetak()
{
    wajib_post();
    $k = kios_aktif();
    $p = kios_warga_tiket($k);
    $t = satu("SELECT * FROM template_surat WHERE id = ? AND aktif = 1 AND (desa_id = ? OR desa_id IS NULL)", [(int)ambil('template_id'), (int)$k['desa_id']]);
    if (!$t) {
        gagal('Jenis surat tidak tersedia.', 404);
    }
    [$id, $nomor, $html] = simpan_surat($p, $t, 'kios', 0, (int)$k['id'], $k['kode'], ambil_isian($t, true));
    catat('cetak_kios', $nomor . ' · ' . $t['jenis_surat'] . ' · ' . $p['nama'], aktor_kios($k), 'kios');
    balas(['id' => $id, 'nomor_surat' => $nomor, 'html' => $html]);
}

function r_kios_selesai()
{
    $k = kios_aktif();
    $tiket = $_SERVER['HTTP_X_KIOS_TIKET'] ?? '';
    if ($tiket !== '') {
        jalankan("DELETE FROM tiket_kios WHERE tiket_hash = ? AND perangkat_id = ?", [hash('sha256', $tiket), (int)$k['id']]);
    }
    balas(null);
}

/** Ringkasan per desa untuk admin kabupaten */
function ringkas_desa(): array
{
    $bulanIni = date('Y-m-01');
    $rows = semua("
        SELECT d.*,
          (SELECT COUNT(*) FROM penduduk p WHERE p.desa_id = d.id) AS penduduk,
          (SELECT COUNT(*) FROM penduduk p WHERE p.desa_id = d.id AND p.status_bantuan = 'Menerima') AS penerima,
          (SELECT COUNT(*) FROM surat s WHERE s.desa_id = d.id AND s.created_at >= ?) AS surat_bulan,
          (SELECT COUNT(*) FROM surat s WHERE s.desa_id = d.id AND DATE(s.created_at) = CURDATE()) AS surat_hari,
          (SELECT COUNT(*) FROM template_surat t WHERE (t.desa_id = d.id OR t.desa_id IS NULL) AND t.aktif = 1) AS template_aktif
        FROM desa d ORDER BY d.aktif DESC, d.nama
    ", [$bulanIni]);
    $kios = semua("SELECT desa_id, aktif, last_seen, token_hash FROM perangkat WHERE jenis = 'kios'");
    $akun = semua("
        SELECT u.id, u.nama, u.username, u.role, u.desa_id, u.aktif,
               MAX(CASE WHEN s.dicabut = 0 THEN s.last_seen END) AS last_seen
        FROM users u LEFT JOIN sesi s ON s.user_id = u.id WHERE u.desa_id IS NOT NULL GROUP BY u.id
    ");
    return array_map(function ($d) use ($kios, $akun) {
        $ks = array_values(array_filter($kios, fn($k) => (int)$k['desa_id'] === (int)$d['id']));
        $ak = array_values(array_filter($akun, fn($a) => (int)$a['desa_id'] === (int)$d['id']));
        $kades = array_values(array_filter($ak, fn($a) => $a['role'] === 'kades'));
        $sekdes = array_values(array_filter($ak, fn($a) => in_array($a['role'], PERAN_SEKDES, true)));
        return [
            'id'             => (int)$d['id'],
            'kode'           => $d['kode'],
            'nama'           => $d['nama'],
            'kecamatan'      => $d['kecamatan'],
            'alamat_kantor'  => $d['alamat_kantor'],
            'nama_kades'     => $d['nama_kades'],
            'kode_surat'     => $d['kode_surat'],
            'telepon'        => $d['telepon'],
            'kode_pos'       => $d['kode_pos'] ?? null,
            'email'          => $d['email'] ?? null,
            'logo'           => $d['logo'] ?? null,
            'aktif'          => (int)$d['aktif'] === 1,
            'penduduk'       => (int)$d['penduduk'],
            'penerima'       => (int)$d['penerima'],
            'surat_bulan'    => (int)$d['surat_bulan'],
            'surat_hari'     => (int)$d['surat_hari'],
            'template_aktif' => (int)$d['template_aktif'],
            'kios_total'     => count($ks),
            'kios_online'    => count(array_filter($ks, fn($k) => (int)$k['aktif'] === 1 && !empty($k['token_hash']) && online($k['last_seen']))),
            'kades'          => $kades ? ['nama' => $kades[0]['nama'], 'username' => $kades[0]['username'], 'online' => (int)$kades[0]['aktif'] === 1 && online($kades[0]['last_seen'])] : null,
            'sekdes'         => $sekdes ? ['nama' => $sekdes[0]['nama'], 'username' => $sekdes[0]['username'], 'online' => (int)$sekdes[0]['aktif'] === 1 && online($sekdes[0]['last_seen'])] : null,
        ];
    }, $rows);
}

function r_desa()
{
    $u = wajib_peran(PERAN_SEMUA);
    if (!adalah_pusat($u)) {
        /* sekdes/kades hanya melihat desanya sendiri (untuk kop & nama) */
        balas(array_values(array_filter(ringkas_desa(), fn($d) => $d['id'] === (int)$u['desa_id'])));
    }
    balas(ringkas_desa());
}

function r_desa_simpan()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    global $conn;
    $id = (int)ambil('id', 0);
    $nama = trim(ambil('nama'));
    if ($nama === '') {
        gagal('Nama desa wajib diisi.');
    }
    if (!preg_match('/^(desa|kelurahan|pekon|kampung|nagari|gampong|tiyuh)\s/i', $nama)) {
        $nama = (ambil('sebutan') === 'Desa' ? 'Desa ' : 'Pekon ') . $nama;
    }
    if (nilai("SELECT id FROM desa WHERE nama = ? AND id <> ?", [$nama, $id])) {
        gagal('Nama desa sudah terdaftar.');
    }
    $kolom = [
        mb_substr($nama, 0, 120),
        mb_substr(ambil('kecamatan'), 0, 120) ?: null,
        mb_substr(ambil('alamat_kantor'), 0, 200) ?: null,
        mb_substr(ambil('nama_kades'), 0, 150) ?: null,
        preg_replace('/[^0-9A-Za-z.\/-]/', '', ambil('kode_surat')) ?: '470',
        mb_substr(ambil('telepon'), 0, 30) ?: null,
        strtoupper(preg_replace('/[^0-9A-Za-z.-]/', '', ambil('kode'))) ?: null,
        preg_replace('/\D/', '', ambil('kode_pos')) ?: null,
        mb_substr(filter_var(ambil('email'), FILTER_VALIDATE_EMAIL) ?: '', 0, 120) ?: null,
    ];

    if ($id > 0) {
        jalankan("UPDATE desa SET nama = ?, kecamatan = ?, alamat_kantor = ?, nama_kades = ?, kode_surat = ?, telepon = ?, kode = ?, kode_pos = ?, email = ? WHERE id = ?", array_merge($kolom, [$id]));
        catat('ubah_desa', $nama, $u);
        balas(['id' => $id, 'dibuat' => []]);
    }

    /* Desa baru + (opsional) akun kades, akun sekdes, dan kios sekaligus */
    $akunBaru = [];
    $kades = ambil('akun_kades', []);
    $sekdes = ambil('akun_sekdes', []);
    $kios = ambil('kios', []);
    foreach ([['kades', $kades], ['sekdes', $sekdes]] as [$role, $a]) {
        if (!is_array($a) || empty($a['username'])) {
            continue;
        }
        $un = strtolower(preg_replace('/[^a-zA-Z0-9._]/', '', $a['username']));
        if ($un === '' || empty($a['nama'])) {
            gagal('Lengkapi nama & nama pengguna akun ' . label_peran($role) . '.');
        }
        if (mb_strlen((string)($a['password'] ?? '')) < 6) {
            gagal('Kata sandi akun ' . label_peran($role) . ' minimal 6 karakter.');
        }
        if (nilai("SELECT id FROM users WHERE LOWER(username) = ?", [$un])) {
            gagal('Nama pengguna "' . $un . '" sudah dipakai.');
        }
        $akunBaru[] = [$role, $a['nama'], $un, $a['password'], $a['telepon'] ?? null];
    }
    if (count($akunBaru) === 2 && $akunBaru[0][2] === $akunBaru[1][2]) {
        gagal('Nama pengguna kades dan sekdes tidak boleh sama.');
    }
    $kiosBaru = null;
    if (is_array($kios) && !empty($kios['kode'])) {
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $kios['kode']));
        $pin = preg_replace('/\D/', '', (string)($kios['pin'] ?? ''));
        if (strlen($pin) < 6) {
            gagal('PIN kios minimal 6 angka.');
        }
        if (nilai("SELECT id FROM perangkat WHERE kode = ?", [$kode])) {
            gagal('Kode kios "' . $kode . '" sudah dipakai.');
        }
        $kiosBaru = [$kode, $kios['nama'] ?? ('Kios ' . $nama), $kios['lokasi'] ?? 'Balai desa', $pin];
    }

    $conn->begin_transaction();
    try {
        $id = jalankan("INSERT INTO desa (nama, kecamatan, alamat_kantor, nama_kades, kode_surat, telepon, kode, kode_pos, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", $kolom);
        $dibuat = [];
        foreach ($akunBaru as [$role, $nm, $un, $pw, $tl]) {
            jalankan("INSERT INTO users (nama, username, password, role, jabatan, telepon, aktif, desa_id) VALUES (?, ?, ?, ?, ?, ?, 1, ?)",
                [$nm, $un, password_hash($pw, PASSWORD_DEFAULT), $role, label_peran($role), $tl ?: null, $id]);
            $dibuat[] = label_peran($role) . ' @' . $un;
        }
        if ($kiosBaru) {
            jalankan("INSERT INTO perangkat (jenis, kode, nama, lokasi, pin_hash, desa_id) VALUES ('kios', ?, ?, ?, ?, ?)",
                [$kiosBaru[0], $kiosBaru[1], $kiosBaru[2], password_hash($kiosBaru[3], PASSWORD_DEFAULT), $id]);
            $dibuat[] = 'Kios ' . $kiosBaru[0];
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
    catat('tambah_desa', $nama . ($dibuat ? ' + ' . implode(', ', $dibuat) : ''), $u);
    balas(['id' => $id, 'dibuat' => $dibuat]);
}

function r_desa_aktif()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $aktif = filter_var(ambil('aktif'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    jalankan("UPDATE desa SET aktif = ? WHERE id = ?", [$aktif, $id]);
    if (!$aktif) {
        /* Petugas desa dikeluarkan; kios desa ikut terkunci */
        jalankan("UPDATE sesi s JOIN users u ON u.id = s.user_id SET s.dicabut = 1 WHERE u.desa_id = ?", [$id]);
        jalankan("UPDATE perangkat SET aktif = 0 WHERE desa_id = ?", [$id]);
    } else {
        jalankan("UPDATE perangkat SET aktif = 1 WHERE desa_id = ?", [$id]);
    }
    catat($aktif ? 'aktifkan_desa' : 'nonaktifkan_desa', (string)nilai("SELECT nama FROM desa WHERE id = ?", [$id]), $u);
    balas(['aktif' => (bool)$aktif]);
}

function r_desa_hapus()
{
    wajib_post();
    $u = wajib_peran(PERAN_PUSAT);
    $id = (int)ambil('id');
    $nama = nilai("SELECT nama FROM desa WHERE id = ?", [$id]);
    if (!$nama) {
        gagal('Desa tidak ditemukan.', 404);
    }
    if ((int)nilai("SELECT COUNT(*) FROM penduduk WHERE desa_id = ?", [$id]) > 0 || (int)nilai("SELECT COUNT(*) FROM surat WHERE desa_id = ?", [$id]) > 0) {
        gagal('Desa masih memiliki data penduduk atau surat. Nonaktifkan saja bila tidak dipakai.');
    }
    jalankan("DELETE FROM users WHERE desa_id = ? AND role <> 'admin_pusat'", [$id]);
    jalankan("DELETE FROM perangkat WHERE desa_id = ?", [$id]);
    jalankan("DELETE FROM template_surat WHERE desa_id = ?", [$id]);
    jalankan("DELETE FROM desa WHERE id = ?", [$id]);
    catat('hapus_desa', (string)$nama, $u);
    balas(null);
}

/** Aktor audit untuk kios */
function aktor_kios(array $k): array
{
    return ['id' => (int)$k['id'], 'nama' => $k['kode'], 'desa_id' => $k['desa_id'] ?? null];
}

/** Warga harus terdaftar di desa tempat kios berada */
function warga_kios(array $k, string $nik): array
{
    $p = satu("SELECT * FROM penduduk WHERE nik = ?", [$nik]);
    if (!$p) {
        gagal('Data warga tidak ditemukan.', 404);
    }
    if ((int)$p['desa_id'] !== (int)$k['desa_id']) {
        gagal('NIK ini terdaftar di desa lain. Silakan gunakan kios di desa Anda.', 403);
    }
    return $p;
}

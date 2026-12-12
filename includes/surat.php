<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Penyusun surat (dipakai kios web, panel, dan API)
|--------------------------------------------------------------------------
| Satu tempat untuk:
|   - data pekon/desa untuk kop & tanda tangan  (surat_desa)
|   - kop surat resmi dengan lambang daerah       ({{kop_surat}})
|   - blok tanda tangan Kepala Pekon               ({{blok_ttd}}, {{blok_ttd_dua}})
|   - isian tambahan per jenis surat (keperluan, nama usaha, dst.)
|   - nomor surat sesuai kode klasifikasi arsip (Permendagri 83/2022)
|
| Semua fungsi hanya butuh koneksi mysqli, sehingga bisa dipakai oleh
| halaman kios (mysqli prosedural) maupun API panel.
*/

if (!function_exists('surat_tanggal_indo')) {

    function surat_tanggal_indo($tanggal): string
    {
        if (!$tanggal || $tanggal === '0000-00-00') {
            return '';
        }
        $t = strtotime((string)$tanggal);
        if (!$t) {
            return (string)$tanggal;
        }
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                  'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return (int)date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
    }

    function surat_romawi(int $bulan): string
    {
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$bulan] ?? '';
    }

    function surat_h($v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }

    /** Nilai satu kunci tabel pengaturan */
    function surat_pengaturan(mysqli $conn, string $kunci, string $bawaan = ''): string
    {
        $stmt = $conn->prepare("SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1");
        if (!$stmt) {
            return $bawaan;
        }
        $stmt->bind_param('s', $kunci);
        $stmt->execute();
        $b = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return ($b && $b['nilai'] !== null && $b['nilai'] !== '') ? (string)$b['nilai'] : $bawaan;
    }

    /**
     * Data pekon/desa untuk kop surat.
     * nama di tabel desa berbentuk "Pekon Adiluwih" / "Desa Sukamaju".
     */
    function surat_desa(mysqli $conn, int $desaId): array
    {
        static $cache = [];
        if (isset($cache[$desaId])) {
            return $cache[$desaId];
        }
        $d = null;
        if ($desaId > 0) {
            $stmt = $conn->prepare("SELECT * FROM desa WHERE id = ? LIMIT 1");
            $stmt->bind_param('i', $desaId);
            $stmt->execute();
            $d = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        $nama = trim($d['nama'] ?? 'Desa Contoh');
        $sebutan = 'Desa';
        $namaSaja = $nama;
        if (preg_match('/^(Pekon|Desa|Kelurahan|Kampung|Nagari|Gampong|Tiyuh)\s+(.+)$/i', $nama, $m)) {
            $sebutan = ucfirst(strtolower($m[1]));
            $namaSaja = $m[2];
        }
        $kecamatan = trim($d['kecamatan'] ?? '');
        if ($kecamatan !== '' && stripos($kecamatan, 'kecamatan') !== 0) {
            $kecamatan = 'Kecamatan ' . $kecamatan;
        }
        $kabupaten = surat_pengaturan($conn, 'kabupaten', 'Kabupaten Pringsewu');

        /* Lambang di kop: lambang per desa, lalu lambang kabupaten (pengaturan) */
        $logo = trim($d['logo'] ?? '') ?: surat_pengaturan($conn, 'logo_kop', '');
        if ($logo === '' && is_file(__DIR__ . '/../uploads/kop/lambang-kabupaten.png')) {
            $logo = 'uploads/kop/lambang-kabupaten.png';
        }
        if ($logo !== '' && !is_file(__DIR__ . '/../' . $logo)) {
            $logo = '';
        }

        $cache[$desaId] = [
            'id'             => $desaId,
            'nama_desa'      => $nama,
            'nama_saja'      => $namaSaja,
            'sebutan'        => $sebutan,
            'jabatan_kepala' => 'Kepala ' . $nama,
            'kecamatan'      => $kecamatan,
            'kecamatan_saja' => preg_replace('/^Kecamatan\s+/i', '', $kecamatan),
            'kabupaten'      => $kabupaten,
            'kabupaten_saja' => preg_replace('/^(Kabupaten|Kota)\s+/i', '', $kabupaten),
            'alamat_kantor'  => trim($d['alamat_kantor'] ?? ''),
            'kode_pos'       => trim($d['kode_pos'] ?? ''),
            'telepon'        => trim($d['telepon'] ?? ''),
            'email'          => trim($d['email'] ?? ''),
            'nama_kades'     => trim($d['nama_kades'] ?? ''),
            'kode'           => trim($d['kode'] ?? ''),
            'kode_surat'     => trim($d['kode_surat'] ?? '') ?: '470',
            'logo'           => $logo,
        ];
        return $cache[$desaId];
    }

    /** Kop surat resmi pemerintah pekon/desa (tata naskah dinas) */
    function surat_kop_html(array $d, string $dasar = ''): string
    {
        $logo = $d['logo'] !== ''
            ? '<img src="' . surat_h($dasar . $d['logo']) . '" alt="Lambang daerah" style="width:76px;height:auto;max-height:92px;object-fit:contain">'
            : '';
        $alamat = [];
        if ($d['alamat_kantor'] !== '') {
            $alamat[] = 'Alamat: ' . surat_h($d['alamat_kantor']);
        }
        if ($d['kode_pos'] !== '') {
            $alamat[] = 'Kode Pos ' . surat_h($d['kode_pos']);
        }
        $kontak = [];
        if ($d['telepon'] !== '') {
            $kontak[] = 'Telp. ' . surat_h($d['telepon']);
        }
        if ($d['email'] !== '') {
            $kontak[] = 'Email: ' . surat_h($d['email']);
        }
        $barisAlamat = implode(' ', $alamat) . ($kontak ? ($alamat ? ' &middot; ' : '') . implode(' &middot; ', $kontak) : '');

        return '<div class="kop-surat" style="margin:0 0 14px">'
            . '<table style="width:100%;border-collapse:collapse;border:0"><tr>'
            . '<td style="width:92px;text-align:center;vertical-align:middle;padding:0 0 6px;border:0">' . $logo . '</td>'
            . '<td style="text-align:center;vertical-align:middle;padding:0 0 6px;border:0;line-height:1.2">'
            . '<div style="font-size:14pt;font-weight:bold;letter-spacing:.3px">PEMERINTAH ' . surat_h(mb_strtoupper($d['kabupaten'])) . '</div>'
            . ($d['kecamatan'] !== '' ? '<div style="font-size:14pt;font-weight:bold;letter-spacing:.3px">' . surat_h(mb_strtoupper($d['kecamatan'])) . '</div>' : '')
            . '<div style="font-size:17pt;font-weight:bold;letter-spacing:.6px">' . surat_h(mb_strtoupper($d['nama_desa'])) . '</div>'
            . ($barisAlamat !== '' ? '<div style="font-size:10pt;font-style:italic;margin-top:2px">' . $barisAlamat . '</div>' : '')
            . '</td><td style="width:92px;border:0"></td></tr></table>'
            . '<div style="border-top:3px solid #000;margin-top:2px"></div>'
            . '<div style="border-top:1px solid #000;margin-top:2px"></div>'
            . '</div>';
    }

    /** Blok tanda tangan Kepala Pekon (kanan) */
    function surat_ttd_html(array $d, string $tanggal): string
    {
        $nama = $d['nama_kades'] !== ''
            ? '<b><u>' . surat_h(mb_strtoupper($d['nama_kades'])) . '</u></b>'
            : '<b>( .................................... )</b>';
        return '<table style="width:100%;border-collapse:collapse;margin-top:22px;border:0"><tr>'
            . '<td style="width:52%;border:0"></td>'
            . '<td style="text-align:center;vertical-align:top;border:0;line-height:1.5">'
            . surat_h($d['nama_saja']) . ', ' . surat_h($tanggal) . '<br>'
            . surat_h($d['jabatan_kepala']) . ',<br><br><br><br>' . $nama
            . '</td></tr></table>';
    }

    /** Dua kolom: pemohon/pelapor (kiri) dan Kepala Pekon (kanan) */
    function surat_ttd_dua_html(array $d, string $tanggal, string $namaPemohon, string $labelKiri = 'Pemohon'): string
    {
        $nama = $d['nama_kades'] !== ''
            ? '<b><u>' . surat_h(mb_strtoupper($d['nama_kades'])) . '</u></b>'
            : '<b>( .................................... )</b>';
        return '<table style="width:100%;border-collapse:collapse;margin-top:22px;border:0"><tr>'
            . '<td style="width:48%;text-align:center;vertical-align:top;border:0;line-height:1.5"><br>'
            . surat_h($labelKiri) . ',<br><br><br><br><b><u>' . surat_h(mb_strtoupper($namaPemohon)) . '</u></b></td>'
            . '<td style="width:4%;border:0"></td>'
            . '<td style="text-align:center;vertical-align:top;border:0;line-height:1.5">'
            . surat_h($d['nama_saja']) . ', ' . surat_h($tanggal) . '<br>'
            . surat_h($d['jabatan_kepala']) . ',<br><br><br><br>' . $nama
            . '</td></tr></table>';
    }

    /**
     * Definisi isian tambahan (JSON di template_surat.isian).
     * Bentuk: [{"kode":"keperluan","label":"Keperluan","jenis":"pilihan",
     *           "pilihan":["Melamar pekerjaan","..."],"lainnya":true,"wajib":true}]
     * jenis: pilihan | teks | tanggal | angka
     */
    function surat_isian_def($json): array
    {
        if (is_array($json)) {
            $data = $json;
        } else {
            $data = json_decode((string)$json, true);
        }
        if (!is_array($data)) {
            return [];
        }
        $hasil = [];
        foreach ($data as $f) {
            if (!is_array($f) || empty($f['kode']) || empty($f['label'])) {
                continue;
            }
            $kode = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$f['kode']));
            if ($kode === '') {
                continue;
            }
            $jenis = in_array($f['jenis'] ?? '', ['pilihan', 'teks', 'tanggal', 'angka'], true) ? $f['jenis'] : 'teks';
            $hasil[] = [
                'kode'    => $kode,
                'label'   => mb_substr((string)$f['label'], 0, 80),
                'jenis'   => $jenis,
                'pilihan' => array_values(array_filter(array_map(fn($p) => mb_substr(trim((string)$p), 0, 120), (array)($f['pilihan'] ?? [])), 'strlen')),
                'lainnya' => !empty($f['lainnya']),
                'wajib'   => !isset($f['wajib']) || !empty($f['wajib']),
                'bantuan' => mb_substr((string)($f['bantuan'] ?? ''), 0, 160),
            ];
        }
        return $hasil;
    }

    /** Bersihkan isian kiriman warga sesuai definisi. Mengembalikan [isian, galat] */
    function surat_isian_bersih(array $def, $masuk): array
    {
        if (!is_array($masuk)) {
            $masuk = json_decode((string)$masuk, true) ?: [];
        }
        $isian = [];
        $galat = [];
        foreach ($def as $f) {
            $v = trim((string)($masuk[$f['kode']] ?? ''));
            $v = preg_replace('/\s+/', ' ', $v);
            $v = mb_substr($v, 0, 150);
            if ($f['jenis'] === 'tanggal' && $v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                $v = '';
            }
            if ($f['jenis'] === 'angka' && $v !== '') {
                $v = preg_replace('/[^0-9]/', '', $v);
            }
            if ($v === '' && $f['wajib']) {
                $galat[] = $f['label'];
            }
            $isian[$f['kode']] = $v;
        }
        return [$isian, $galat];
    }

    /** Nomor surat berikutnya: {klasifikasi}/{urut}/{kode pekon}/{bulan romawi}/{tahun} */
    function surat_nomor_baru(mysqli $conn, int $desaId, string $klasifikasi = '', int $tambah = 0): string
    {
        $d = surat_desa($conn, $desaId);
        $klasifikasi = trim($klasifikasi) !== '' ? trim($klasifikasi) : $d['kode_surat'];
        if ($desaId > 0) {
            $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM surat WHERE desa_id = ? AND YEAR(created_at) = YEAR(CURDATE())");
            $stmt->bind_param('i', $desaId);
        } else {
            $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM surat WHERE desa_id IS NULL AND YEAR(created_at) = YEAR(CURDATE())");
        }
        $stmt->execute();
        $n = (int)($stmt->get_result()->fetch_assoc()['n'] ?? 0);
        $stmt->close();
        $urut = str_pad((string)($n + 1 + $tambah), 3, '0', STR_PAD_LEFT);
        /* Kode pekon diatur Admin Pusat; bila kosong pakai singkatan sebutan (PKN/DS/KEL) */
        $kodeDesa = $d['kode'] !== '' ? $d['kode'] : (['Pekon' => 'PKN', 'Kelurahan' => 'KEL'][$d['sebutan']] ?? 'DS');
        return $klasifikasi . '/' . $urut . '/' . $kodeDesa . '/' . surat_romawi((int)date('n')) . '/' . date('Y');
    }

    /** Baris penduduk lengkap (semua kolom) berdasarkan id atau NIK */
    function surat_penduduk(mysqli $conn, $idAtauNik): ?array
    {
        $kolom = is_int($idAtauNik) ? 'id' : 'nik';
        $stmt = $conn->prepare("SELECT * FROM penduduk WHERE $kolom = ? LIMIT 1");
        $tipe = is_int($idAtauNik) ? 'i' : 's';
        $stmt->bind_param($tipe, $idAtauNik);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$p) {
            return null;
        }
        /* Kolom lama kadang berhuruf besar (ID, NIK, Nama) */
        foreach ($p as $k => $v) {
            $p[strtolower($k)] = $v;
        }
        return $p;
    }

    /**
     * Susun isi surat: ganti semua tag dengan data warga, pekon, isian, nomor & tanggal.
     * $dasar = awalan jalur gambar ('../' untuk halaman kios, '' untuk halaman dengan <base>).
     */
    function surat_susun(mysqli $conn, string $isi, array $p, string $nomor, string $tanggalSurat, array $isian = [], array $def = [], string $dasar = ''): string
    {
        $d = surat_desa($conn, (int)($p['desa_id'] ?? 0));
        $h = function ($v, $kosong = '-') {
            $v = trim((string)$v);
            return surat_h($v === '' ? $kosong : $v);
        };

        /* Gambar: simpan sebagai uploads/..., tampilkan dengan awalan sesuai halaman */
        $isi = str_replace(['src="../uploads/', "src='../uploads/"], ['src="uploads/', "src='uploads/"], $isi);
        if ($dasar !== '') {
            $isi = str_replace(['src="uploads/', "src='uploads/"], ['src="' . $dasar . 'uploads/', "src='" . $dasar . 'uploads/'], $isi);
        }
        /* Template lama berupa teks biasa: Enter jadi baris baru */
        if (!preg_match('/<(p|div|br|table|h[1-6]|ul|ol)\b/i', $isi)) {
            $isi = nl2br($isi);
        }

        $rt = trim((string)($p['rt'] ?? ''));
        $rw = trim((string)($p['rw'] ?? ''));
        $rtRw = trim(($rt !== '' ? str_pad($rt, 3, '0', STR_PAD_LEFT) : '') . '/' . ($rw !== '' ? str_pad($rw, 3, '0', STR_PAD_LEFT) : ''), '/');
        $umur = '';
        if (!empty($p['tanggal_lahir']) && $p['tanggal_lahir'] !== '0000-00-00') {
            $umur = (string)date_diff(date_create($p['tanggal_lahir']), date_create('today'))->y;
        }
        $nama = (string)($p['nama'] ?? '');

        $peta = [
            '{{kop_surat}}'         => surat_kop_html($d, $dasar),
            '{{blok_ttd}}'          => surat_ttd_html($d, $tanggalSurat),
            '{{blok_ttd_dua}}'      => surat_ttd_dua_html($d, $tanggalSurat, $nama, 'Yang bersangkutan'),
            '{{blok_ttd_pelapor}}'  => surat_ttd_dua_html($d, $tanggalSurat, $nama, 'Pelapor'),
            '{{nama}}'              => $h(mb_strtoupper($nama)),
            '{{nama_biasa}}'        => $h($nama),
            '{{nik}}'               => $h($p['nik'] ?? ''),
            '{{no_kk}}'             => $h($p['no_kk'] ?? ''),
            '{{tempat_lahir}}'      => $h($p['tempat_lahir'] ?? ''),
            '{{tanggal_lahir}}'     => $h(surat_tanggal_indo($p['tanggal_lahir'] ?? '')),
            '{{umur}}'              => $h($umur),
            '{{jenis_kelamin}}'     => $h($p['jenis_kelamin'] ?? ''),
            '{{agama}}'             => $h($p['agama'] ?? ''),
            '{{pekerjaan}}'         => $h($p['pekerjaan'] ?? ''),
            '{{status_perkawinan}}' => $h($p['status_perkawinan'] ?? ''),
            '{{alamat}}'            => $h($p['alamat'] ?? ''),
            '{{rt_rw}}'             => $h($rtRw),
            '{{kewarganegaraan}}'   => $h(($p['kewarganegaraan'] ?? '') ?: 'WNI'),
            '{{nomor_surat}}'       => $h($nomor),
            '{{tanggal_surat}}'     => $h($tanggalSurat),
            '{{nama_desa}}'         => $h($d['nama_desa']),
            '{{nama_pekon}}'        => $h($d['nama_saja']),
            '{{sebutan_desa}}'      => $h($d['sebutan']),
            '{{jabatan_kepala}}'    => $h($d['jabatan_kepala']),
            '{{kecamatan}}'         => $h($d['kecamatan_saja']),
            '{{kabupaten}}'         => $h($d['kabupaten_saja']),
            '{{nama_kades}}'        => $h($d['nama_kades'], '....................'),
            '{{alamat_kantor}}'     => $h($d['alamat_kantor']),
        ];

        /* Isian tambahan: tanggal jadi format Indonesia, yang kosong jadi titik-titik */
        $jenisIsian = [];
        foreach ($def as $f) {
            $jenisIsian[$f['kode']] = $f['jenis'];
        }
        foreach ($isian as $k => $v) {
            $v = trim((string)$v);
            if (($jenisIsian[$k] ?? '') === 'tanggal' && $v !== '') {
                $v = surat_tanggal_indo($v);
            }
            if (!isset($peta['{{' . $k . '}}'])) {
                $peta['{{' . $k . '}}'] = $v === '' ? '.........................' : surat_h($v);
            }
        }
        $isi = strtr($isi, $peta);

        /* Tag yang belum terisi (mis. dicetak manual tanpa isian) jadi titik-titik untuk ditulis tangan */
        return preg_replace('/\{\{[a-z0-9_]+\}\}/', '.........................', $isi);
    }

    /**
     * Template aktif untuk satu desa: milik desa + template bersama (desa_id NULL).
     * Template bersama dilewati bila desa punya salinan sendiri (kode_singkat sama).
     */
    function surat_template_berlaku(mysqli $conn, int $desaId): array
    {
        $stmt = $conn->prepare("SELECT * FROM template_surat WHERE desa_id = ? OR desa_id IS NULL ORDER BY urutan, jenis_surat, nama_template");
        $stmt->bind_param('i', $desaId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $milikDesa = [];
        foreach ($rows as $r) {
            if ($r['desa_id'] !== null && !empty($r['kode_singkat'])) {
                $milikDesa[$r['kode_singkat']] = true;
            }
        }
        return array_values(array_filter($rows, function ($r) use ($milikDesa) {
            if ((int)($r['aktif'] ?? 1) !== 1) {
                return false;
            }
            return !($r['desa_id'] === null && !empty($r['kode_singkat']) && isset($milikDesa[$r['kode_singkat']]));
        }));
    }

    /** Satu template yang boleh dipakai warga desa ini (aktif & berlaku) */
    function surat_template_warga(mysqli $conn, int $templateId, int $desaId): ?array
    {
        foreach (surat_template_berlaku($conn, $desaId) as $t) {
            if ((int)$t['id'] === $templateId) {
                return $t;
            }
        }
        return null;
    }

    /** Bungkus isi surat menjadi halaman A4 siap cetak (berdiri sendiri) */
    function surat_halaman(string $isi, string $catatanKaki = '', string $base = ''): string
    {
        $kaki = $catatanKaki !== ''
            ? '<div class="kaki-cetak">' . surat_h($catatanKaki) . '</div>'
            : '';
        $baseTag = $base !== '' ? '<base href="' . surat_h($base) . '">' : '';
        return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=820">' . $baseTag . '
<style>
@page { size: A4; margin: 0; }
html, body { margin: 0; padding: 0; background: #fff; }
.paper { position: relative; width: 210mm; min-height: 296mm; padding: 15mm 20mm 22mm 25mm; box-sizing: border-box;
         font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; color: #000; overflow: hidden; }
.paper img { max-width: 100%; height: auto; }
.paper table { border-collapse: collapse; }
.paper p { margin: 0 0 6px; }
.kaki-cetak { position: absolute; left: 25mm; right: 20mm; bottom: 8mm; border-top: 1px dashed #999; padding-top: 4px;
              font: 8pt Arial, sans-serif; color: #555; }
</style></head>
<body><div class="paper">' . $isi . $kaki . '</div></body></html>';
    }
}

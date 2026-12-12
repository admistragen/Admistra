<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA API — Penyusunan surat & laporan (HTML siap cetak)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../includes/surat.php';

/** Tag yang bisa dipakai di template (data warga, pekon, blok kop & tanda tangan) */
function daftar_tag(): array
{
    return [
        '{{kop_surat}}', '{{blok_ttd}}', '{{blok_ttd_dua}}', '{{blok_ttd_pelapor}}',
        '{{nama}}', '{{nik}}', '{{no_kk}}', '{{tempat_lahir}}', '{{tanggal_lahir}}', '{{umur}}',
        '{{jenis_kelamin}}', '{{agama}}', '{{pekerjaan}}', '{{status_perkawinan}}',
        '{{alamat}}', '{{rt_rw}}', '{{kewarganegaraan}}',
        '{{nomor_surat}}', '{{tanggal_surat}}', '{{nama_desa}}', '{{nama_pekon}}', '{{jabatan_kepala}}',
        '{{kecamatan}}', '{{kabupaten}}', '{{nama_kades}}',
    ];
}

/** Isian tambahan template (definisi) */
function isian_template(array $t): array
{
    return surat_isian_def($t['isian'] ?? '[]');
}

function isi_template(string $isi, array $p, string $nomor, string $tanggalSurat, array $isian = [], array $def = []): string
{
    global $conn;
    return surat_susun($conn, $isi, $p, $nomor, $tanggalSurat, $isian, $def, '');
}

/** Bungkus isi surat menjadi halaman A4 siap cetak */
function halaman_surat(string $isiTerisi, string $catatanKaki = ''): string
{
    return surat_halaman($isiTerisi, $catatanKaki, url_dasar());
}

/** Nomor surat per desa: {klasifikasi}/{urut}/{kode pekon}/{bulan romawi}/{tahun} */
function nomor_surat_baru(int $desaId, int $tambah = 0, string $klasifikasi = ''): string
{
    global $conn;
    return surat_nomor_baru($conn, $desaId, $klasifikasi, $tambah);
}

/**
 * Simpan surat yang dicetak. Mengulang bila nomor bentrok (UNIQUE).
 * Mengembalikan [id, nomor, html].
 */
function simpan_surat(array $penduduk, array $template, string $sumber, int $userId = 0, int $perangkatId = 0, string $petugas = '', array $isian = []): array
{
    $tanggal = tanggal_indo(date('Y-m-d'));
    $desaId = (int)($penduduk['desa_id'] ?? 0);
    $def = isian_template($template);
    $isianJson = $isian ? json_encode($isian, JSON_UNESCAPED_UNICODE) : null;
    for ($coba = 0; $coba < 8; $coba++) {
        $nomor = nomor_surat_baru($desaId, $coba, (string)($template['kode_klasifikasi'] ?? ''));
        $isi = isi_template($template['isi_template'], $penduduk, $nomor, $tanggal, $isian, $def);
        try {
            $id = jalankan("
                INSERT INTO surat (nomor_surat, penduduk_id, template_id, dibuat_oleh, jenis_surat, isi_surat, status, sumber, perangkat_id, desa_id, isian)
                VALUES (?, ?, ?, ?, ?, ?, 'berhasil', ?, ?, ?, ?)
            ", [$nomor, (int)$penduduk['id'], (int)$template['id'], $userId ?: null, $template['jenis_surat'], $isi, $sumber, $perangkatId ?: null, $desaId ?: null, $isianJson]);
            $kaki = 'No. ' . $nomor . ' · dicetak ' . date('d/m/Y H:i') . ' melalui ' . $petugas
                . ' · Sah setelah dibubuhi tanda tangan dan cap basah petugas balai desa.';
            return [$id, $nomor, halaman_surat($isi, $kaki)];
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() !== 1062) {
                throw $e;
            }
        }
    }
    gagal('Nomor surat bentrok. Coba lagi.', 409);
}

/** Isian kiriman (JSON/objek) → isian bersih. $ketat: tolak bila isian wajib kosong (kios) */
function ambil_isian(array $t, bool $ketat): array
{
    $def = isian_template($t);
    /* Aplikasi lama yang belum mengirim isian: surat tetap dicetak, isian jadi titik-titik */
    if (!$def || ambil('isian', null) === null) {
        return [];
    }
    [$isian, $kurang] = surat_isian_bersih($def, ambil('isian', []));
    if ($ketat && $kurang) {
        gagal('Lengkapi isian surat: ' . implode(', ', $kurang) . '.');
    }
    return $isian;
}

/* ---------------------------------------------------------------
   Laporan
--------------------------------------------------------------- */

function data_laporan(int $bulan, int $tahun, ?int $desa = null): array
{
    $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
    $akhir = date('Y-m-d', strtotime($awal . ' +1 month'));
    [$fd, $pd] = filter_desa($desa, 'desa_id');
    [$fs, $ps] = filter_desa($desa, 's.desa_id');
    $rentang = array_merge([$awal, $akhir], $pd);

    $status = ['berhasil' => 0, 'diproses' => 0, 'ditolak' => 0];
    foreach (semua("SELECT status, COUNT(*) n FROM surat WHERE created_at >= ? AND created_at < ? AND $fd GROUP BY status", $rentang) as $b) {
        $status[$b['status']] = (int)$b['n'];
    }
    $sumber = [];
    $kanal = ['kios' => 0, 'sekdes' => 0, 'web' => 0];
    foreach (semua("SELECT sumber, COUNT(*) n FROM surat WHERE created_at >= ? AND created_at < ? AND $fd GROUP BY sumber", $rentang) as $b) {
        $sumber[] = ['label' => label_sumber($b['sumber']), 'jumlah' => (int)$b['n']];
        $kanal[$b['sumber'] ?: 'web'] = ($kanal[$b['sumber'] ?: 'web'] ?? 0) + (int)$b['n'];
    }
    $jenis = [];
    foreach (semua("SELECT COALESCE(jenis_surat,'Lainnya') j, COUNT(*) n FROM surat WHERE created_at >= ? AND created_at < ? AND $fd GROUP BY j ORDER BY n DESC", $rentang) as $b) {
        $jenis[] = ['label' => $b['j'], 'jumlah' => (int)$b['n']];
    }
    $harian = array_fill(1, (int)date('t', strtotime($awal)), 0);
    foreach (semua("SELECT DAY(created_at) d, COUNT(*) n FROM surat WHERE created_at >= ? AND created_at < ? AND $fd GROUP BY d", $rentang) as $b) {
        $harian[(int)$b['d']] = (int)$b['n'];
    }

    $bantuan = [];
    foreach (semua("SELECT jenis_bantuan FROM penduduk WHERE status_bantuan = 'Menerima' AND jenis_bantuan IS NOT NULL AND jenis_bantuan <> '' AND $fd", $pd) as $b) {
        foreach (preg_split('/\s*[,;]\s*/', $b['jenis_bantuan']) as $j) {
            if ($j !== '') {
                $bantuan[$j] = ($bantuan[$j] ?? 0) + 1;
            }
        }
    }
    arsort($bantuan);
    $desil = [];
    foreach (semua("SELECT kategori_desil d, COUNT(*) n FROM penduduk WHERE kategori_desil IS NOT NULL AND $fd GROUP BY d", $pd) as $b) {
        $desil[(int)preg_replace('/\D/', '', $b['d'])] = (int)$b['n'];
    }
    ksort($desil);

    $daftar = semua("
        SELECT s.id, s.nomor_surat, s.jenis_surat, s.status, s.sumber, s.created_at, p.nama, p.nik
        FROM surat s LEFT JOIN penduduk p ON p.id = s.penduduk_id
        WHERE s.created_at >= ? AND s.created_at < ? AND $fs ORDER BY s.created_at DESC LIMIT 300
    ", array_merge([$awal, $akhir], $ps));

    /* Rekap per desa (untuk admin kabupaten) */
    $perDesa = [];
    if (!$desa) {
        foreach (semua("SELECT d.nama, COUNT(s.id) n FROM desa d LEFT JOIN surat s ON s.desa_id = d.id AND s.created_at >= ? AND s.created_at < ? GROUP BY d.id ORDER BY n DESC", [$awal, $akhir]) as $b) {
            $perDesa[] = ['label' => $b['nama'], 'jumlah' => (int)$b['n']];
        }
    }

    return [
        'periode'        => nama_bulan($bulan) . ' ' . $tahun,
        'bulan'          => $bulan,
        'tahun'          => $tahun,
        'total_surat'    => array_sum($status),
        'status'         => $status,
        'sumber'         => $sumber,
        'kanal'          => $kanal,
        'jenis'          => $jenis,
        'harian'         => array_values($harian),
        'desa'           => $desa ? desa_data($desa)['nama_desa'] : 'Semua desa',
        'per_desa'       => $perDesa,
        'total_penduduk' => (int)nilai("SELECT COUNT(*) FROM penduduk WHERE $fd", $pd),
        'penerima_bansos'=> (int)nilai("SELECT COUNT(*) FROM penduduk WHERE status_bantuan = 'Menerima' AND $fd", $pd),
        'bantuan'        => array_map(fn($k, $v) => ['label' => $k, 'jumlah' => $v], array_keys($bantuan), array_values($bantuan)),
        'desil'          => array_map(fn($k, $v) => ['label' => 'Desil ' . $k, 'jumlah' => $v], array_keys($desil), array_values($desil)),
        'daftar'         => $daftar,
    ];
}

function label_sumber(?string $s): string
{
    return ['kios' => 'Kios mandiri', 'sekdes' => 'Cetak manual sekdes', 'web' => 'Panel web'][$s ?? 'web'] ?? ucfirst((string)$s);
}

function html_laporan(array $d, string $pembuat, ?int $desa = null): string
{
    $pg = desa_data($desa ?? 0);
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

    $baris = function (array $daftar) use ($e) {
        if (!$daftar) {
            return '<tr><td colspan="2" class="redup">Belum ada data</td></tr>';
        }
        $h = '';
        foreach ($daftar as $x) {
            $h .= '<tr><td>' . $e($x['label']) . '</td><td class="kanan">' . number_format($x['jumlah'], 0, ',', '.') . '</td></tr>';
        }
        return $h;
    };

    $rincian = '';
    foreach ($d['daftar'] as $i => $s) {
        $rincian .= '<tr><td>' . ($i + 1) . '</td><td>' . $e(date('d/m/Y H:i', strtotime($s['created_at']))) . '</td><td>'
            . $e($s['nomor_surat'] ?: '-') . '</td><td>' . $e($s['nama'] ?: '-') . '</td><td>' . $e($s['jenis_surat'])
            . '</td><td>' . $e(label_sumber($s['sumber'])) . '</td></tr>';
    }
    if ($rincian === '') {
        $rincian = '<tr><td colspan="6" class="redup">Belum ada surat pada periode ini</td></tr>';
    }

    $tgl = tanggal_indo(date('Y-m-d'));

    return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=820"><style>
@page{size:A4;margin:14mm}
body{font-family:Arial,Helvetica,sans-serif;font-size:10pt;color:#101935;margin:0}
.kop{text-align:center;border-bottom:3px double #101935;padding-bottom:8px;margin-bottom:14px}
.kop h1{font-size:14pt;margin:0;letter-spacing:.5px}.kop p{margin:2px 0;font-size:9.5pt}
h2{font-size:12pt;text-align:center;margin:0 0 4px}.sub{text-align:center;color:#4A5578;margin:0 0 14px}
h3{font-size:10.5pt;margin:16px 0 6px;color:#1A5CF5}
table{width:100%;border-collapse:collapse}td,th{border:1px solid #D3DAE8;padding:5px 7px;text-align:left;vertical-align:top}
th{background:#EEF3FF}.kanan{text-align:right}.redup{color:#7A84A1;text-align:center}
.ring{display:flex;gap:8px}.ring div{flex:1;border:1px solid #D3DAE8;border-radius:8px;padding:8px}
.ring b{display:block;font-size:15pt}.ring span{font-size:8.5pt;color:#4A5578}
.dua{display:flex;gap:12px}.dua>div{flex:1}
.ttd{margin-top:28px;width:260px;margin-left:auto;text-align:center}
</style></head><body>
<div class="kop"><h1>PEMERINTAH ' . $e(strtoupper($pg['kabupaten'])) . '</h1>' . ($desa ? '<p>' . $e(strtoupper($pg['kecamatan'])) . '</p>
<h1>' . $e(strtoupper($pg['nama_desa'])) . '</h1><p>' . $e($pg['alamat_kantor']) . '</p>' : '<p>REKAP SELURUH DESA</p>') . '</div>
<h2>LAPORAN LAYANAN SURAT &amp; BANTUAN SOSIAL</h2><p class="sub">Periode ' . $e($d['periode']) . '</p>
<div class="ring">
<div><b>' . $d['total_surat'] . '</b><span>Total surat</span></div>
<div><b>' . ($d['kanal']['kios'] ?? 0) . '</b><span>Dari kios mandiri</span></div>
<div><b>' . (($d['kanal']['sekdes'] ?? 0) + ($d['kanal']['web'] ?? 0)) . '</b><span>Cetak oleh petugas</span></div>
<div><b>' . $d['total_penduduk'] . '</b><span>Warga terdata</span></div>
<div><b>' . $d['penerima_bansos'] . '</b><span>Penerima bansos</span></div>
</div>
<div class="dua"><div><h3>Surat per jenis</h3><table><tr><th>Jenis surat</th><th class="kanan">Jumlah</th></tr>' . $baris($d['jenis']) . '</table></div>
<div><h3>Surat per kanal</h3><table><tr><th>Kanal</th><th class="kanan">Jumlah</th></tr>' . $baris($d['sumber']) . '</table></div></div>
<div class="dua"><div><h3>Penerima per program bantuan</h3><table><tr><th>Program</th><th class="kanan">Warga</th></tr>' . $baris($d['bantuan']) . '</table></div>
<div><h3>Sebaran desil kesejahteraan</h3><table><tr><th>Desil</th><th class="kanan">Warga</th></tr>' . $baris($d['desil']) . '</table></div></div>
' . ($d['per_desa'] ? '<h3>Surat per desa</h3><table><tr><th>Desa</th><th class="kanan">Surat</th></tr>' . $baris($d['per_desa']) . '</table>' : '') . '
<h3>Rincian surat</h3><table><tr><th>No</th><th>Waktu</th><th>Nomor surat</th><th>Pemohon</th><th>Jenis</th><th>Kanal</th></tr>' . $rincian . '</table>
<div class="ttd">' . $e($desa ? $pg['nama_desa'] : $pg['kabupaten']) . ', ' . $e($tgl) . '<br>Dibuat oleh,<br><br><br><br><b>' . $e($pembuat) . '</b></div>
</body></html>';
}

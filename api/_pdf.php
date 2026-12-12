<?php
/*
|--------------------------------------------------------------------------
| Laporan bulanan dalam bentuk PDF (dipakai aplikasi HP & panel web)
|--------------------------------------------------------------------------
| Dibuat langsung di server dengan FPDF, jadi HP cukup mengunduh berkas PDF
| tanpa perlu layanan cetak Android.
*/

require_once __DIR__ . '/../libs/fpdf/fpdf.php';

class LaporanAdmistraPdf extends FPDF
{
    public string $kakiKiri = '';

    function Footer()
    {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(122, 132, 161);
        $this->Cell(0, 5, pdf_teks($this->kakiKiri), 0, 0, 'L');
        $this->Cell(0, 5, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'R');
    }
}

/** FPDF memakai Latin-1: ubah teks UTF-8 agar huruf tetap terbaca */
function pdf_teks($s): string
{
    $s = (string)$s;
    $hasil = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
    return $hasil === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $hasil;
}

/** Potong teks agar muat di lebar sel */
function pdf_muat(FPDF $pdf, string $s, float $lebar): string
{
    $s = pdf_teks($s);
    if ($pdf->GetStringWidth($s) <= $lebar - 2) {
        return $s;
    }
    while ($s !== '' && $pdf->GetStringWidth($s . '...') > $lebar - 2) {
        $s = substr($s, 0, -1);
    }
    return $s . '...';
}

function pdf_laporan(array $d, string $pembuat, ?int $desa = null): string
{
    $pg = desa_data($desa ?? 0);
    $pdf = new LaporanAdmistraPdf('P', 'mm', 'A4');
    $pdf->AliasNbPages();
    $pdf->SetMargins(15, 14, 15);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->SetTitle(pdf_teks('Laporan ADMISTRA ' . $d['periode']));
    $pdf->SetAuthor(pdf_teks($pembuat));
    $pdf->kakiKiri = 'ADMISTRA - Laporan ' . $d['periode'] . ' - dicetak ' . date('d/m/Y H:i');
    $pdf->AddPage();
    $lebar = 180;

    /* ---------- Kop ---------- */
    $pdf->SetTextColor(16, 25, 53);
    $pdf->SetFont('Helvetica', 'B', 13);
    $pdf->Cell(0, 6, pdf_teks('PEMERINTAH ' . strtoupper($pg['kabupaten'])), 0, 1, 'C');
    $pdf->SetFont('Helvetica', '', 9.5);
    if ($desa) {
        $pdf->Cell(0, 5, pdf_teks(strtoupper($pg['kecamatan'])), 0, 1, 'C');
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->Cell(0, 6, pdf_teks(strtoupper($pg['nama_desa'])), 0, 1, 'C');
        $pdf->SetFont('Helvetica', '', 9);
        if ($pg['alamat_kantor'] !== '') {
            $pdf->Cell(0, 5, pdf_teks($pg['alamat_kantor']), 0, 1, 'C');
        }
    } else {
        $pdf->Cell(0, 5, 'REKAP SELURUH DESA', 0, 1, 'C');
    }
    $y = $pdf->GetY() + 2;
    $pdf->SetDrawColor(16, 25, 53);
    $pdf->SetLineWidth(0.8);
    $pdf->Line(15, $y, 195, $y);
    $pdf->SetLineWidth(0.2);
    $pdf->Line(15, $y + 1.2, 195, $y + 1.2);
    $pdf->Ln(7);

    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->Cell(0, 6, pdf_teks('LAPORAN LAYANAN SURAT & BANTUAN SOSIAL'), 0, 1, 'C');
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetTextColor(74, 85, 120);
    $pdf->Cell(0, 5, pdf_teks('Periode ' . $d['periode']), 0, 1, 'C');
    $pdf->Ln(4);

    /* ---------- Kotak ringkasan ---------- */
    $kn = $d['kanal'] ?? [];
    $kotak = [
        [$d['total_surat'], 'Total surat', [26, 92, 245]],
        [$kn['kios'] ?? 0, 'Dari kios mandiri', [46, 139, 247]],
        [($kn['sekdes'] ?? 0) + ($kn['web'] ?? 0), 'Cetak oleh petugas', [30, 64, 175]],
        [$d['total_penduduk'], 'Warga terdata', [11, 95, 217]],
        [$d['penerima_bansos'], 'Penerima bansos', [2, 132, 199]],
    ];
    $w = ($lebar - 4 * 3) / 5;
    $x0 = 15;
    $yk = $pdf->GetY();
    foreach ($kotak as $i => [$n, $label, $rgb]) {
        $x = $x0 + $i * ($w + 3);
        $pdf->SetFillColor(246, 248, 253);
        $pdf->SetDrawColor(211, 218, 232);
        $pdf->Rect($x, $yk, $w, 19, 'DF');
        $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
        $pdf->Rect($x, $yk, 1.6, 19, 'F');
        $pdf->SetXY($x + 3, $yk + 2.5);
        $pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);
        $pdf->SetFont('Helvetica', 'B', 14);
        $pdf->Cell($w - 4, 7, number_format((int)$n, 0, ',', '.'), 0, 2, 'L');
        $pdf->SetTextColor(74, 85, 120);
        $pdf->SetFont('Helvetica', '', 7);
        $pdf->MultiCell($w - 4, 3.2, pdf_teks($label), 0, 'L');
    }
    $pdf->SetY($yk + 24);

    /* ---------- Tabel dua kolom ---------- */
    $tabel = function (string $judul, string $kolom, array $baris, float $x, float $lebarT) use ($pdf) {
        $pdf->SetXY($x, $pdf->GetY());
        $pdf->SetTextColor(26, 92, 245);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell($lebarT, 6, pdf_teks($judul), 0, 2, 'L');
        $pdf->SetFillColor(238, 243, 255);
        $pdf->SetDrawColor(211, 218, 232);
        $pdf->SetTextColor(16, 25, 53);
        $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->Cell($lebarT - 24, 6.5, pdf_teks($kolom), 1, 0, 'L', true);
        $pdf->Cell(24, 6.5, 'Jumlah', 1, 2, 'R', true);
        $pdf->SetX($x);
        $pdf->SetFont('Helvetica', '', 8.5);
        if (!$baris) {
            $pdf->SetTextColor(122, 132, 161);
            $pdf->Cell($lebarT, 6.5, 'Belum ada data', 1, 2, 'C');
            $pdf->SetTextColor(16, 25, 53);
        }
        foreach ($baris as $b) {
            $pdf->SetX($x);
            $pdf->Cell($lebarT - 24, 6.5, pdf_muat($pdf, (string)$b['label'], $lebarT - 24), 1, 0, 'L');
            $pdf->Cell(24, 6.5, number_format((int)$b['jumlah'], 0, ',', '.'), 1, 2, 'R');
        }
        return $pdf->GetY();
    };
    $setengah = ($lebar - 8) / 2;
    $pasang = function (array $kiri, array $kanan) use ($pdf, $tabel, $setengah) {
        $awal = $pdf->GetY();
        if ($awal > 230) {
            $pdf->AddPage();
            $awal = $pdf->GetY();
        }
        $y1 = $tabel($kiri[0], $kiri[1], $kiri[2], 15, $setengah);
        $pdf->SetY($awal);
        $y2 = $tabel($kanan[0], $kanan[1], $kanan[2], 15 + $setengah + 8, $setengah);
        $pdf->SetY(max($y1, $y2) + 5);
    };

    $bantuan = array_map(function ($b) {
        $label = ['PKH' => 'PKH', 'BPNT' => 'BPNT / Sembako', 'BLT' => 'BLT Dana Desa', 'PBI-JK' => 'PBI-JK', 'PIP' => 'PIP'][$b['label']] ?? $b['label'];
        return ['label' => $label, 'jumlah' => $b['jumlah']];
    }, $d['bantuan']);

    $pasang(['Surat per jenis', 'Jenis surat', $d['jenis']], ['Surat per kanal', 'Kanal', $d['sumber']]);
    $pasang(['Penerima per program bantuan', 'Program', $bantuan], ['Sebaran desil kesejahteraan', 'Desil', $d['desil']]);
    if (!empty($d['per_desa'])) {
        $tabel('Surat per desa', 'Desa', $d['per_desa'], 15, $lebar);
        $pdf->Ln(5);
    }

    /* ---------- Rincian surat ---------- */
    if ($pdf->GetY() > 240) {
        $pdf->AddPage();
    }
    $pdf->SetTextColor(26, 92, 245);
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'Rincian surat', 0, 1, 'L');
    $kol = [['No', 9, 'C'], ['Waktu', 26, 'L'], ['Nomor surat', 37, 'L'], ['Pemohon', 36, 'L'], ['Jenis', 40, 'L'], ['Kanal', 32, 'L']];
    $kepala = function () use ($pdf, $kol) {
        $pdf->SetFillColor(238, 243, 255);
        $pdf->SetTextColor(16, 25, 53);
        $pdf->SetFont('Helvetica', 'B', 8);
        foreach ($kol as [$t, $w, $a]) {
            $pdf->Cell($w, 6.5, $t, 1, 0, $a, true);
        }
        $pdf->Ln();
        $pdf->SetFont('Helvetica', '', 7.8);
    };
    $kepala();
    if (!$d['daftar']) {
        $pdf->SetTextColor(122, 132, 161);
        $pdf->Cell(180, 6.5, 'Belum ada surat pada periode ini', 1, 1, 'C');
    }
    $belang = false;
    foreach ($d['daftar'] as $i => $s) {
        if ($pdf->GetY() > 270) {
            $pdf->AddPage();
            $kepala();
        }
        $isi = [
            (string)($i + 1),
            date('d/m/Y H:i', strtotime($s['created_at'])),
            $s['nomor_surat'] ?: '-',
            $s['nama'] ?: '-',
            $s['jenis_surat'] ?: '-',
            label_sumber($s['sumber']),
        ];
        $pdf->SetFillColor(248, 250, 255);
        $pdf->SetTextColor(16, 25, 53);
        foreach ($kol as $k => [$t, $w, $a]) {
            $pdf->Cell($w, 6, pdf_muat($pdf, $isi[$k], $w), 1, 0, $a, $belang);
        }
        $pdf->Ln();
        $belang = !$belang;
    }

    /* ---------- Tanda tangan ---------- */
    if ($pdf->GetY() > 240) {
        $pdf->AddPage();
    }
    $pdf->Ln(10);
    $pdf->SetTextColor(16, 25, 53);
    $pdf->SetFont('Helvetica', '', 9.5);
    $x = 125;
    $pdf->SetX($x);
    $pdf->Cell(70, 5, pdf_teks(($desa ? $pg['nama_desa'] : $pg['kabupaten']) . ', ' . tanggal_indo(date('Y-m-d'))), 0, 2, 'C');
    $pdf->Cell(70, 5, 'Dibuat oleh,', 0, 2, 'C');
    $pdf->Ln(18);
    $pdf->SetX($x);
    $pdf->SetFont('Helvetica', 'B', 9.5);
    $pdf->Cell(70, 5, pdf_teks($pembuat), 0, 2, 'C');

    return $pdf->Output('S');
}

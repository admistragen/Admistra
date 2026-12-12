<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Ikon SVG & pembantu tampilan
|--------------------------------------------------------------------------
| Hanya untuk tampilan. Tidak mengubah data.
*/

if (!function_exists('ikon')) {

    function ikon($nama, $kelas = 'ikon')
    {
        $path = [
            'beranda'   => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
            'surat'     => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
            'template'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/>',
            'warga'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'tambah-warga' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
            'laporan'   => '<path d="M3 3v18h18"/><path d="M7 16v-3M11 16V9M15 16v-5M19 16V6"/>',
            'kios'      => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M9 18h6"/><path d="M9 6h6M9 10h6"/>',
            'riwayat'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
            'cari'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'lonceng'   => '<path d="M18 9a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
            'kalender'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
            'cek'       => '<path d="M20 6 9 17l-5-5"/>',
            'cek-bulat' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/>',
            'perisai'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
            'database'  => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5"/><path d="M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/>',
            'tambah'    => '<path d="M12 5v14M5 12h14"/>',
            'tambah-bulat' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
            'tutup'     => '<path d="M18 6 6 18M6 6l12 12"/>',
            'kanan'     => '<path d="m9 18 6-6-6-6"/>',
            'kiri'      => '<path d="m15 18-6-6 6-6"/>',
            'panah-kanan' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
            'hapus'     => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
            'info'      => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
            'ulang'     => '<path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 21v-5h5"/>',
            'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'unduh'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
            'pdf'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h1.5a1.5 1.5 0 0 0 0-3H9v6"/><path d="M15 12v6"/>',
            'excel'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 12 6 6M15 12l-6 6"/>',
            'saring'    => '<path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>',
            'jam'       => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'pin'       => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
            'kartu'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2.5"/><path d="M13 10h5M13 14h3"/>',
            'kamera'    => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
            'hadiah'    => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
            'rumah'     => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
            'tas'       => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            'hati'      => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
            'gelombang' => '<path d="M2 12h3l3-7 4 14 3-7h7"/>',
            'keluar'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
            'rata-kiri'   => '<path d="M3 6h18M3 12h12M3 18h16"/>',
            'rata-tengah' => '<path d="M3 6h18M6 12h12M4 18h16"/>',
            'rata-kanan'  => '<path d="M3 6h18M9 12h12M5 18h16"/>',
            'rata-penuh'  => '<path d="M3 6h18M3 12h18M3 18h18"/>',
            'garis'       => '<path d="M4 12h16"/>',
            'paragraf'    => '<path d="M9 10 4 15l5 5"/><path d="M20 4v7a4 4 0 0 1-4 4H4"/>',
            'daftar'      => '<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
            'gambar'      => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
            'ttd'         => '<path d="M3 17c3-1 4-8 6-8s0 8 2 8 3-5 5-5 2 3 5 3"/><path d="M3 21h18"/>',
        ];

        return '<svg class="' . $kelas . '" viewBox="0 0 24 24" aria-hidden="true">' . ($path[$nama] ?? '') . '</svg>';
    }
}

if (!function_exists('kop_tanggal')) {

    function kop_tanggal($waktu = null)
    {
        $waktu = $waktu ?? time();
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $hari[(int)date('w', $waktu)] . ', ' . date('j', $waktu) . ' ' . $bulan[(int)date('n', $waktu)] . ' ' . date('Y', $waktu);
    }
}

if (!function_exists('nama_bulan')) {

    function nama_bulan($angka, $pendek = false)
    {
        $panjang = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $singkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $pendek ? ($singkat[(int)$angka] ?? '') : ($panjang[(int)$angka] ?? '');
    }
}

if (!function_exists('waktu_singkat')) {

    /* "Hari ini 14:20", "Kemarin 09:15", "30 Sep 01:10" */
    function waktu_singkat($tanggal)
    {
        $t = strtotime((string)$tanggal);

        if (!$t) {
            return '-';
        }

        if (date('Y-m-d', $t) === date('Y-m-d')) {
            return 'Hari ini ' . date('H:i', $t);
        }

        if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) {
            return 'Kemarin ' . date('H:i', $t);
        }

        return date('j', $t) . ' ' . nama_bulan(date('n', $t), true) . ' ' . date('H:i', $t);
    }
}

if (!function_exists('inisial')) {

    function inisial($nama)
    {
        $kata = preg_split('/\s+/', trim((string)$nama));
        $hasil = '';

        foreach ($kata as $k) {
            if ($k !== '') {
                $hasil .= mb_substr($k, 0, 1);
            }
            if (mb_strlen($hasil) >= 2) {
                break;
            }
        }

        return mb_strtoupper($hasil ?: '?');
    }
}

if (!function_exists('warna_avatar')) {

    function warna_avatar($teks)
    {
        return 'warna-' . (abs(crc32((string)$teks)) % 6);
    }
}

if (!function_exists('status_surat')) {

    /* Mengembalikan [label, kelas lencana] */
    function status_surat($status)
    {
        $status = strtolower(trim((string)$status));

        if (in_array($status, ['berhasil', 'selesai', 'success', 'completed', 'dicetak', 'tercetak'], true)) {
            return ['Selesai', 'lencana-hijau'];
        }

        if (in_array($status, ['diproses', 'proses', 'pending'], true)) {
            return ['Diproses', 'lencana-kuning'];
        }

        if (in_array($status, ['ditolak', 'gagal', 'rejected'], true)) {
            return ['Ditolak', 'lencana-merah'];
        }

        return [$status !== '' ? ucfirst($status) : 'Tercatat', 'lencana-abu'];
    }
}

if (!function_exists('ikon_layanan')) {

    /* Ikon & warna untuk jenis surat, ditebak dari namanya */
    function ikon_layanan($jenis)
    {
        $j = strtolower((string)$jenis);

        if (strpos($j, 'domisili') !== false)  return ['pin', 'ubin-biru'];
        if (strpos($j, 'kelahiran') !== false) return ['hati', 'ubin-hijau'];
        if (strpos($j, 'kematian') !== false)  return ['kalender', 'ubin-sian'];
        if (strpos($j, 'kehilangan') !== false) return ['cari', 'ubin-merah'];
        if (strpos($j, 'pindah') !== false)    return ['rumah', 'ubin-biru'];
        if (strpos($j, 'penghasilan') !== false) return ['laporan', 'ubin-ungu'];
        if (strpos($j, 'ktp') !== false || strpos($j, 'kk') !== false) return ['kartu', 'ubin-sian'];
        if (strpos($j, 'usaha') !== false)     return ['tas', 'ubin-ungu'];
        if (strpos($j, 'skck') !== false || strpos($j, 'pengantar') !== false) return ['perisai', 'ubin-kuning'];
        if (strpos($j, 'menikah') !== false || strpos($j, 'nikah') !== false)  return ['hati', 'ubin-merah'];
        if (strpos($j, 'mampu') !== false)     return ['hadiah', 'ubin-hijau'];

        return ['template', 'ubin-sian'];
    }
}

<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Desil kesejahteraan & jenis bantuan sosial
|--------------------------------------------------------------------------
| Dipakai bersama oleh Data penduduk (admin) dan Informasi bantuan (kios).
| Desil mengikuti pemeringkatan kesejahteraan DTSEN: Desil 1 = 10%
| rumah tangga dengan kesejahteraan terendah, Desil 10 = 10% tertinggi.
*/

if (!function_exists('daftar_jenis_bantuan')) {

    /* Nilai yang disimpan => [label, keterangan] */
    function daftar_jenis_bantuan()
    {
        return [
            'PKH'             => ['PKH', 'Program Keluarga Harapan'],
            'BPNT'            => ['BPNT / Sembako', 'Bantuan Pangan Non Tunai'],
            'BLT'             => ['BLT Dana Desa', 'Bantuan Langsung Tunai dari dana desa'],
            'PBI-JK'          => ['PBI-JK', 'Iuran BPJS Kesehatan ditanggung pemerintah'],
            'PIP'             => ['PIP', 'Program Indonesia Pintar untuk anak sekolah'],
            'Bantuan Lainnya' => ['Bantuan lainnya', 'Bantuan sosial dari program lain'],
        ];
    }

    /* Keterangan tiap desil */
    function daftar_desil()
    {
        return [
            1  => 'Sangat miskin',
            2  => 'Miskin',
            3  => 'Hampir miskin',
            4  => 'Rentan miskin',
            5  => 'Rentan',
            6  => 'Menengah bawah',
            7  => 'Menengah',
            8  => 'Menengah atas',
            9  => 'Mampu',
            10 => 'Sangat mampu',
        ];
    }

    /* "Desil 3" / "3" => 3, selain itu null */
    function desil_angka($nilai)
    {
        if (preg_match('/(\d{1,2})/', (string)$nilai, $m)) {
            $n = (int)$m[1];
            return ($n >= 1 && $n <= 10) ? $n : null;
        }
        return null;
    }

    /* Kelompok prioritas berdasarkan desil */
    function desil_kelompok($n)
    {
        if (!$n) {
            return ['Belum terdata', 'lencana'];
        }
        if ($n <= 4) {
            return ['Prioritas bansos', 'lencana-hijau'];
        }
        if ($n === 5) {
            return ['Rentan', 'lencana-kuning'];
        }
        return ['Non-prioritas', 'lencana'];
    }

    /* "PKH, BPNT" => ['PKH','BPNT'] */
    function bantuan_pisah($teks)
    {
        $hasil = [];
        foreach (preg_split('/\s*[,;]\s*/', (string)$teks) as $b) {
            $b = trim($b);
            if ($b !== '' && !in_array($b, $hasil, true)) {
                $hasil[] = $b;
            }
        }
        return $hasil;
    }

    function bantuan_label($kode)
    {
        $daftar = daftar_jenis_bantuan();
        return $daftar[$kode][0] ?? $kode;
    }

    /* Kolom kategori_desil dibuat otomatis; jenis_bantuan diperlebar agar muat beberapa bantuan */
    function penduduk_siapkan_bantuan(mysqli $conn)
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;

        $cek = $conn->query("SHOW COLUMNS FROM penduduk LIKE 'kategori_desil'");
        if ($cek && $cek->num_rows === 0) {
            $conn->query("ALTER TABLE penduduk ADD COLUMN kategori_desil
                ENUM('Desil 1','Desil 2','Desil 3','Desil 4','Desil 5','Desil 6','Desil 7','Desil 8','Desil 9','Desil 10')
                NULL DEFAULT NULL");
        }

        $cek = $conn->query("SHOW COLUMNS FROM penduduk LIKE 'jenis_bantuan'");
        if ($cek && ($k = $cek->fetch_assoc())) {
            if (preg_match('/varchar\((\d+)\)/i', $k['Type'], $m) && (int)$m[1] < 255) {
                $conn->query("ALTER TABLE penduduk MODIFY jenis_bantuan VARCHAR(255) NULL DEFAULT NULL");
            }
        } else {
            $conn->query("ALTER TABLE penduduk ADD COLUMN jenis_bantuan VARCHAR(255) NULL DEFAULT NULL");
        }
    }
}

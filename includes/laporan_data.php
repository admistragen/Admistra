<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Data laporan dengan saringan periode
|--------------------------------------------------------------------------
| Dipakai oleh laporan.php (tampilan) dan laporan_export.php (PDF/Excel)
| agar isi tampilan dan berkas unduhan selalu sama.
*/

if (!function_exists('laporan_saringan')) {

    function laporan_saringan()
    {
        $tahun = (int)($_GET['tahun'] ?? date('Y'));
        $bulan = (int)($_GET['bulan'] ?? 0);
        $status = strtolower(trim($_GET['status'] ?? ''));

        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int)date('Y');
        }
        if ($bulan < 0 || $bulan > 12) {
            $bulan = 0;
        }
        if (!in_array($status, ['', 'berhasil', 'diproses', 'ditolak'], true)) {
            $status = '';
        }

        return ['tahun' => $tahun, 'bulan' => $bulan, 'status' => $status];
    }
}

if (!function_exists('laporan_ambil')) {

    function laporan_ambil(mysqli $conn, array $f)
    {
        require_once __DIR__ . '/status_surat.php';
        surat_siapkan_status($conn);

        $sql = "
            SELECT s.id, s.nomor_surat, s.jenis_surat, s.status, s.alasan_tolak, s.created_at,
                   p.nama AS nama_penduduk, p.nik AS nik_penduduk
            FROM surat s
            LEFT JOIN penduduk p ON p.id = s.penduduk_id
            WHERE YEAR(s.created_at) = ?
        ";
        $tipe = 'i';
        $param = [$f['tahun']];

        if ($f['bulan'] > 0) {
            $sql .= " AND MONTH(s.created_at) = ?";
            $tipe .= 'i';
            $param[] = $f['bulan'];
        }

        if ($f['status'] !== '') {
            $sql .= " AND LOWER(s.status) = ?";
            $tipe .= 's';
            $param[] = $f['status'];
        }

        $sql .= " ORDER BY s.created_at DESC";

        $baris = [];
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param($tipe, ...$param);
            $stmt->execute();
            $hasil = $stmt->get_result();
            while ($r = $hasil->fetch_assoc()) {
                $baris[] = $r;
            }
            $stmt->close();
        }

        $ringkas = ['total' => count($baris), 'berhasil' => 0, 'diproses' => 0, 'ditolak' => 0];
        foreach ($baris as $r) {
            $st = strtolower(trim($r['status'] ?? ''));
            if (isset($ringkas[$st])) {
                $ringkas[$st]++;
            }
        }

        return [$baris, $ringkas];
    }
}

if (!function_exists('laporan_bulanan')) {

    function laporan_bulanan(mysqli $conn, $tahun, $status = '')
    {
        $data = array_fill(1, 12, 0);
        $sql = "SELECT MONTH(created_at) b, COUNT(*) n FROM surat WHERE YEAR(created_at) = ?";
        $tipe = 'i';
        $param = [(int)$tahun];

        if ($status !== '') {
            $sql .= " AND LOWER(status) = ?";
            $tipe .= 's';
            $param[] = $status;
        }

        $sql .= " GROUP BY MONTH(created_at)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param($tipe, ...$param);
            $stmt->execute();
            $hasil = $stmt->get_result();
            while ($r = $hasil->fetch_assoc()) {
                $data[(int)$r['b']] = (int)$r['n'];
            }
            $stmt->close();
        }

        return $data;
    }
}

if (!function_exists('laporan_daftar_tahun')) {

    function laporan_daftar_tahun(mysqli $conn)
    {
        $tahun = [(int)date('Y')];
        $hasil = $conn->query("SELECT DISTINCT YEAR(created_at) t FROM surat WHERE created_at IS NOT NULL ORDER BY t DESC");

        if ($hasil) {
            while ($r = $hasil->fetch_assoc()) {
                $tahun[] = (int)$r['t'];
            }
        }

        $tahun = array_values(array_unique($tahun));
        rsort($tahun);

        return $tahun;
    }
}

if (!function_exists('laporan_judul_periode')) {

    function laporan_judul_periode(array $f)
    {
        $teks = $f['bulan'] > 0 ? nama_bulan($f['bulan']) . ' ' . $f['tahun'] : 'Tahun ' . $f['tahun'];

        if ($f['status'] !== '') {
            $teks .= ' — status ' . status_surat($f['status'])[0];
        }

        return $teks;
    }
}

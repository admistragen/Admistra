<?php

require_once __DIR__ . '/../config/database.php';

$nik = trim($_GET['nik'] ?? '');

$penduduk = null;
$error = '';

/* =========================
   CEK NIK
========================= */

if ($nik === '' || !preg_match('/^[0-9]{16}$/', $nik)) {

    $error = "NIK tidak valid.";

} else {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            id,
            nik,
            nama,
            tempat_lahir,
            tanggal_lahir,
            jenis_kelamin,
            alamat,
            pekerjaan,
            status_perkawinan
        FROM penduduk
        WHERE nik = ?
        LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "s", $nik);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result && mysqli_num_rows($result) > 0) {

        $penduduk = mysqli_fetch_assoc($result);

    } else {

        $error = "Data penduduk tidak ditemukan.";
    }

    mysqli_stmt_close($stmt);
}


/* =========================
   TAMPIL DATA
========================= */

function tampil($data, $kolom)
{
    if (!$data || !isset($data[$kolom]) || $data[$kolom] === '') {
        return '-';
    }

    return htmlspecialchars(
        $data[$kolom],
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================
   FORMAT TANGGAL
========================= */

function formatTanggal($tanggal)
{
    if (!$tanggal || $tanggal === '0000-00-00') {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $obj = date_create($tanggal);

    if (!$obj) {
        return '-';
    }

    return date_format($obj, 'd')
        . ' '
        . $bulan[(int)date_format($obj, 'm')]
        . ' '
        . date_format($obj, 'Y');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Periksa data diri — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="kios">

<?php $langkahAktif = 2; include __DIR__ . '/_awal.php'; ?>

<main class="kios-halaman">

<?php if ($error): ?>

    <section class="kepala">
        <div>
            <h1>Data tidak ditemukan</h1>
            <p><?= htmlspecialchars($error) ?></p>
        </div>
    </section>

    <div class="kartu galat">
        <span class="ubin ubin-merah"><?= ikon('info') ?></span>
        <h2>Periksa kembali NIK Anda</h2>
        <p>Pastikan NIK yang dimasukkan sama dengan yang tertera di KTP.</p>
        <a href="index.php" class="btn btn-utama"><?= ikon('kiri') ?> Kembali ke halaman awal</a>
    </div>

<?php else: ?>

    <section class="kepala">
        <div>
            <h1>Periksa data diri Anda</h1>
            <p>Pastikan data di bawah ini sesuai dengan KTP sebelum melanjutkan.</p>
        </div>
    </section>

    <div class="kios-isi" style="grid-template-rows:auto 1fr">

        <section class="kartu">
            <div class="identitas">
                <span class="avatar <?= warna_avatar($penduduk['nama'] ?? '') ?>"><?= htmlspecialchars(inisial($penduduk['nama'] ?? '')) ?></span>
                <div>
                    <div class="identitas-nama"><?= tampil($penduduk, 'nama') ?></div>
                    <div class="identitas-nik"><?= tampil($penduduk, 'nik') ?></div>
                </div>
                <span class="lencana lencana-hijau"><?= ikon('cek') ?> Data ditemukan</span>
            </div>

            <dl class="rincian">
                <div><span class="ubin ubin-biru"><?= ikon('pin') ?></span><span><dt>Tempat lahir</dt><dd><?= tampil($penduduk, 'tempat_lahir') ?></dd></span></div>
                <div><span class="ubin ubin-ungu"><?= ikon('kalender') ?></span><span><dt>Tanggal lahir</dt><dd><?= formatTanggal($penduduk['tanggal_lahir']) ?></dd></span></div>
                <div><span class="ubin ubin-sian"><?= ikon('warga') ?></span><span><dt>Jenis kelamin</dt><dd><?= tampil($penduduk, 'jenis_kelamin') ?></dd></span></div>
                <div><span class="ubin ubin-kuning"><?= ikon('tas') ?></span><span><dt>Pekerjaan</dt><dd><?= tampil($penduduk, 'pekerjaan') ?></dd></span></div>
                <div><span class="ubin ubin-merah"><?= ikon('hati') ?></span><span><dt>Status perkawinan</dt><dd><?= tampil($penduduk, 'status_perkawinan') ?></dd></span></div>
                <div><span class="ubin ubin-hijau"><?= ikon('rumah') ?></span><span><dt>Alamat</dt><dd><?= tampil($penduduk, 'alamat') ?></dd></span></div>
            </dl>
        </section>

        <div class="aksi-kios" style="align-self:end">
            <a href="index.php" class="btn btn-garis"><?= ikon('kiri') ?> Bukan data saya</a>
            <a href="face-verifikasi.php?nik=<?= urlencode($penduduk['nik']) ?>" class="btn btn-utama">Data benar, lanjut verifikasi wajah <?= ikon('panah-kanan') ?></a>
        </div>

    </div>

<?php endif; ?>

</main>

<?php include __DIR__ . '/_akhir.php'; ?>

</body>
</html>

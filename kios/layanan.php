<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_ilustrasi.php';

$nik = trim($_GET['nik'] ?? '');

$penduduk = null;
$error = '';

/* =====================================================
   CEK NIK
===================================================== */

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
            status_perkawinan,
            status_ekonomi,
            status_bantuan,
            jenis_bantuan
        FROM penduduk
        WHERE nik = ?
        LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $nik
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) > 0) {

            $penduduk = mysqli_fetch_assoc($result);

        } else {

            $error = "Data penduduk tidak ditemukan.";
        }

        mysqli_stmt_close($stmt);

    } else {

        $error = "Terjadi kesalahan saat mengambil data.";
    }
}


/* =====================================================
   FUNGSI
===================================================== */

function tampil($data, $kolom)
{
    if (
        !$data ||
        !isset($data[$kolom]) ||
        $data[$kolom] === ''
    ) {
        return '-';
    }

    return htmlspecialchars(
        $data[$kolom],
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih layanan — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="kios">

<?php $langkahAktif = 4; include __DIR__ . '/_awal.php'; ?>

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
        <h2>NIK tidak dapat diproses</h2>
        <p>Silakan kembali dan lakukan autentikasi ulang.</p>
        <a href="index.php" class="btn btn-utama"><?= ikon('kiri') ?> Kembali ke halaman awal</a>
    </div>

<?php else: ?>

    <section class="kepala">
        <div class="orang">
            <span class="avatar avatar-besar <?= warna_avatar($penduduk['nama'] ?? '') ?>"><?= htmlspecialchars(inisial($penduduk['nama'] ?? '')) ?></span>
            <div>
                <h1 style="text-transform:capitalize">Halo, <?= tampil($penduduk, 'nama') ?></h1>
                <p>Pilih layanan yang Anda butuhkan.</p>
            </div>
        </div>
        <a href="data-warga.php?nik=<?= urlencode($penduduk['nik']) ?>" class="btn btn-garis"><?= ikon('kiri') ?> Kembali</a>
    </section>

    <div class="kios-isi layanan-kios">

        <a href="pilih-surat.php?nik=<?= urlencode($penduduk['nik']) ?>" class="service-button layanan-biru" onclick="return cekLayanan(this);">
            <span class="ilustrasi"><?= ilustrasi_surat() ?></span>
            <span class="service-bawah">
                <span class="service-teks">
                    <span class="service-title">Cetak surat</span>
                    <span class="service-description">Domisili, SKTM, pengantar, usaha & lainnya — langsung dicetak.</span>
                </span>
                <span class="panah" aria-hidden="true"><?= ikon('panah-kanan') ?></span>
            </span>
        </a>

        <a href="bantuan.php?nik=<?= urlencode($penduduk['nik']) ?>" class="service-button layanan-hijau" onclick="return cekLayanan(this);">
            <span class="ilustrasi"><?= ilustrasi_bantuan() ?></span>
            <span class="service-bawah">
                <span class="service-teks">
                    <span class="service-title">Informasi bantuan</span>
                    <span class="service-description">Status bansos (PKH, BPNT, BLT, PBI, PIP) & desil Anda.</span>
                </span>
                <span class="panah" aria-hidden="true"><?= ikon('panah-kanan') ?></span>
            </span>
        </a>

    </div>

<?php endif; ?>

</main>

<?php include __DIR__ . '/_akhir.php'; ?>

<script>

/* =====================================================
   CEK LAYANAN
===================================================== */

function cekLayanan(element)
{
    const tujuan = element.href;

    element.style.opacity = "0.7";

    setTimeout(
        function()
        {
            window.location.href = tujuan;
        },
        120
    );

    return false;
}

</script>

</body>
</html>

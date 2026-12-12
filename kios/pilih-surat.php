<?php

require_once __DIR__ . '/../config/database.php';

/*
|--------------------------------------------------------------------------
| ADMISTRA - KIOS
| PILIH LAYANAN SURAT
|--------------------------------------------------------------------------
*/

$nik = trim($_GET['nik'] ?? '');

$penduduk = null;
$listTemplate = [];
$error = '';

/*
|--------------------------------------------------------------------------
| VALIDASI NIK
|--------------------------------------------------------------------------
*/

if ($nik === '' || !preg_match('/^[0-9]{16}$/', $nik)) {

    $error = 'NIK tidak valid.';

} else {

    /*
    |--------------------------------------------------------------------------
    | AMBIL DATA PEMOHON
    |--------------------------------------------------------------------------
    */

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            ID AS id,
            NIK AS nik,
            Nama AS nama,
            tempat_lahir,
            tanggal_lahir,
            jenis_kelamin,
            alamat,
            pekerjaan,
            status_perkawinan
        FROM penduduk
        WHERE NIK = ?
        LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "s", $nik);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) > 0) {

            $penduduk = mysqli_fetch_assoc($result);

        } else {

            $error = 'Data pemohon tidak ditemukan.';

        }

        mysqli_stmt_close($stmt);

    } else {

        $error = 'Gagal mengambil data pemohon.';

    }
}


/*
|--------------------------------------------------------------------------
| AMBIL TEMPLATE SURAT
|--------------------------------------------------------------------------
*/

if ($penduduk && $error === '') {

    /* Template aktif milik pekon warga + template resmi bersama */
    require_once __DIR__ . '/../includes/surat.php';
    $wargaLengkap = surat_penduduk($conn, $nik);
    $listTemplate = surat_template_berlaku($conn, (int)($wargaLengkap['desa_id'] ?? 0));

}


/*
|--------------------------------------------------------------------------
| FUNGSI TAMPIL DATA
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| FORMAT TANGGAL
|--------------------------------------------------------------------------
*/

function formatTanggal($tanggal)
{
    if (
        !$tanggal ||
        $tanggal === '0000-00-00'
    ) {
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
    <title>Pilih surat — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="kios">

<?php $langkahAktif = 5; include __DIR__ . '/_awal.php'; ?>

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
        <h2>Periksa kembali</h2>
        <p>Silakan kembali ke halaman awal dan lakukan verifikasi NIK kembali.</p>
        <a href="index.php" class="btn btn-utama"><?= ikon('kiri') ?> Kembali ke halaman awal</a>
    </div>

<?php else: ?>

    <section class="kepala">
        <div>
            <h1>Pilih jenis surat</h1>
            <p>Sentuh surat yang Anda perlukan. Isi surat terisi otomatis dengan data Anda.</p>
        </div>
        <a href="layanan.php?nik=<?= urlencode($penduduk['nik']) ?>" class="btn btn-garis"><?= ikon('kiri') ?> Kembali</a>
    </section>

    <div class="kios-isi kolom-2">

        <section class="kartu daftar-surat">
            <div class="kartu-kepala">
                <div class="kartu-judul"><?= ikon('template') ?> Surat tersedia</div>
                <span class="lencana"><?= count($listTemplate) ?> jenis</span>
            </div>

            <?php if (!empty($listTemplate)): ?>
                <ul>
                    <?php foreach ($listTemplate as $template): ?>
                        <?php [$ik, $ub] = ikon_layanan($template['jenis_surat']); ?>
                        <li>
                            <?php $adaIsian = count(surat_isian_def($template['isian'] ?? '[]')) > 0; ?>
                            <a href="<?= $adaIsian ? 'isi-surat.php' : 'preview-surat.php' ?>?nik=<?= urlencode($penduduk['nik']) ?>&template_id=<?= (int)$template['id'] ?>" class="surat-item" title="Pilih surat ini">
                                <span class="ubin <?= $ub ?>"><?= ikon($ik) ?></span>
                                <span class="surat-info">
                                    <span class="surat-label"><?= htmlspecialchars($template['jenis_surat'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="surat-template"><?= htmlspecialchars($template['nama_template'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="surat-arrow"><?= ikon('kanan') ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="kosong">
                    <span class="ubin ubin-biru"><?= ikon('template') ?></span>
                    <strong>Belum ada layanan surat</strong>
                    <span>Template surat belum dibuat petugas. Silakan menuju loket pelayanan.</span>
                </div>
            <?php endif; ?>
        </section>

        <aside class="kartu" style="overflow:auto">
            <div class="kartu-kepala">
                <div class="kartu-judul"><?= ikon('warga') ?> Data pemohon</div>
            </div>
            <dl class="ringkas-dl">
                <div><dt>Nama</dt><dd style="text-transform:capitalize"><?= tampil($penduduk, 'nama') ?></dd></div>
                <div><dt>NIK</dt><dd><?= tampil($penduduk, 'nik') ?></dd></div>
                <div><dt>Tempat, tgl lahir</dt><dd><?= tampil($penduduk, 'tempat_lahir') ?>, <?= formatTanggal($penduduk['tanggal_lahir'] ?? '') ?></dd></div>
                <div><dt>Jenis kelamin</dt><dd><?= tampil($penduduk, 'jenis_kelamin') ?></dd></div>
                <div><dt>Alamat</dt><dd><?= tampil($penduduk, 'alamat') ?></dd></div>
                <div><dt>Pekerjaan</dt><dd><?= tampil($penduduk, 'pekerjaan') ?></dd></div>
            </dl>
        </aside>

    </div>

<?php endif; ?>

</main>

<?php include __DIR__ . '/_akhir.php'; ?>

</body>
</html>

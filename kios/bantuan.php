<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/bantuan.php';
penduduk_siapkan_bantuan($conn);

/*
|--------------------------------------------------------------------------
| ADMISTRA - LIHAT BANTUAN
|--------------------------------------------------------------------------
| Alur:
| layanan.php
|      ↓
| bantuan.php?nik=xxxxxxxxxxxxxxxx
|
| Menampilkan:
| - Identitas penduduk
| - Status ekonomi
| - Status bantuan
| - Jenis bantuan
|--------------------------------------------------------------------------
*/

// Ambil NIK dari URL
$nik = $_GET['nik'] ?? '';

// Bersihkan input
$nik = trim($nik);

// Validasi NIK
if ($nik === '' || !preg_match('/^[0-9]{16}$/', $nik)) {
    $error = "NIK tidak valid.";
    $penduduk = null;
} else {

    // Ambil data penduduk
    $stmt = $conn->prepare("
        SELECT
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
            jenis_bantuan,
            kategori_desil
        FROM penduduk
        WHERE nik = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $nik);
    $stmt->execute();

    $result = $stmt->get_result();
    $penduduk = $result->fetch_assoc();

    $stmt->close();

    if (!$penduduk) {
        $error = "Data penduduk dengan NIK tersebut tidak ditemukan.";
    }
}

// Format tanggal lahir
function formatTanggal($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return $tanggal;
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

    return date('d', $timestamp) . ' ' .
           $bulan[(int)date('m', $timestamp)] . ' ' .
           date('Y', $timestamp);
}

// Format jenis kelamin
function formatJenisKelamin($jenis)
{
    if ($jenis === 'L') {
        return 'Laki-laki';
    }

    if ($jenis === 'P') {
        return 'Perempuan';
    }

    return $jenis ?: '-';
}

$statusBantuan = $penduduk['status_bantuan'] ?? 'Tidak Menerima';

$isMenerima = ($statusBantuan === 'Menerima');

$jenisBantuan = trim($penduduk['jenis_bantuan'] ?? '');

$daftarBantuanWarga = $isMenerima ? bantuan_pisah($jenisBantuan) : [];
$angkaDesil = desil_angka($penduduk['kategori_desil'] ?? '');
[$kelompokDesil, $kelasKelompok] = desil_kelompok($angkaDesil);
$kelasSkala = !$angkaDesil ? '' : ($angkaDesil <= 4 ? 'prioritas' : ($angkaDesil === 5 ? 'rentan' : 'mampu'));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi bantuan — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="kios">

<?php $langkahAktif = 5; include __DIR__ . '/_awal.php'; ?>

<main class="kios-halaman">

<?php if (!empty($error)): ?>

    <section class="kepala">
        <div>
            <h1>Informasi bantuan</h1>
            <p>Status bantuan sosial berdasarkan data penduduk desa.</p>
        </div>
    </section>

    <div class="kartu galat">
        <span class="ubin ubin-merah"><?= ikon('info') ?></span>
        <h2>Data tidak ditemukan</h2>
        <p><?= htmlspecialchars($error) ?></p>
        <a href="index.php" class="btn btn-utama"><?= ikon('kiri') ?> Kembali ke halaman awal</a>
    </div>

<?php else: ?>

    <section class="kepala">
        <div>
            <h1>Informasi bantuan</h1>
            <p>Status bantuan sosial berdasarkan data penduduk desa.</p>
        </div>
        <a href="layanan.php?nik=<?= urlencode($penduduk['nik']) ?>" class="btn btn-garis"><?= ikon('kiri') ?> Kembali ke layanan</a>
    </section>

    <div class="kios-isi bantuan-isi">

        <?php if ($isMenerima): ?>
            <section class="status-bantuan menerima">
                <span class="ubin"><?= ikon('cek-bulat') ?></span>
                <div>
                    <h2>Terdaftar sebagai penerima bantuan</h2>
                    <p>Penduduk atas nama <strong><?= htmlspecialchars($penduduk['nama']) ?></strong> tercatat menerima bantuan sosial.</p>
                </div>
            </section>
        <?php else: ?>
            <section class="status-bantuan tidak">
                <span class="ubin ubin-biru"><?= ikon('info') ?></span>
                <div>
                    <h2>Belum terdaftar sebagai penerima</h2>
                    <p>Penduduk atas nama <strong><?= htmlspecialchars($penduduk['nama']) ?></strong> saat ini belum tercatat sebagai penerima bantuan.</p>
                </div>
            </section>
        <?php endif; ?>

        <div class="baris-bawah">

            <section class="kartu kartu-bantuan">
                <div class="kartu-kepala"><div class="kartu-judul"><?= ikon('hadiah') ?> Rincian bantuan</div></div>

                <div class="isi-bantuan">

                    <div class="blok-desil">
                        <div class="desil-atas">
                            <div>
                                <span class="label-kecil">Desil kesejahteraan</span>
                                <strong class="angka-desil"><?= $angkaDesil ? 'Desil ' . $angkaDesil : 'Belum terdata' ?></strong>
                                <?php if ($angkaDesil): ?><span class="ket-desil"><?= daftar_desil()[$angkaDesil] ?></span><?php endif; ?>
                            </div>
                            <div class="desil-kanan">
                                <span class="lencana <?= $kelasKelompok ?>"><?= $kelompokDesil ?></span>
                                <span class="ekonomi-kecil">Ekonomi: <b><?= htmlspecialchars($penduduk['status_ekonomi'] ?? '-') ?></b></span>
                            </div>
                        </div>
                        <div class="skala-desil skala-kios" data-kelompok="<?= $kelasSkala ?>">
                            <?php for ($n = 1; $n <= 10; $n++): ?>
                                <i class="<?= $angkaDesil && $n <= $angkaDesil ? 'isi' : '' ?> <?= $n === $angkaDesil ? 'aktif' : '' ?>"><b><?= $n ?></b></i>
                            <?php endfor; ?>
                        </div>
                        <div class="skala-ujung"><span>Kesejahteraan terendah</span><span>Tertinggi</span></div>
                    </div>

                    <div class="blok-jenis">
                        <span class="label-kecil">Jenis bantuan diterima</span>
                        <?php if ($daftarBantuanWarga): ?>
                            <ul class="daftar-jenis">
                                <?php foreach ($daftarBantuanWarga as $kode): ?>
                                    <?php $jb = daftar_jenis_bantuan()[$kode] ?? [$kode, 'Bantuan sosial']; ?>
                                    <li>
                                        <span class="ubin ubin-hijau"><?= ikon('cek-bulat') ?></span>
                                        <span><strong><?= htmlspecialchars($jb[0]) ?></strong><small><?= htmlspecialchars($jb[1]) ?></small></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php elseif ($isMenerima): ?>
                            <p class="kosong-jenis">Jenis bantuan belum dicatat. Tanyakan ke loket pelayanan desa.</p>
                        <?php else: ?>
                            <p class="kosong-jenis">Belum ada bantuan yang diterima.</p>
                        <?php endif; ?>
                    </div>

                </div>
            </section>

            <section class="kartu">
                <div class="kartu-kepala"><div class="kartu-judul"><?= ikon('warga') ?> Data penduduk</div></div>
                <dl class="rincian rincian-2">
                    <div><span><dt>NIK</dt><dd><?= htmlspecialchars($penduduk['nik']) ?></dd></span></div>
                    <div><span><dt>Nama lengkap</dt><dd style="text-transform:capitalize"><?= htmlspecialchars($penduduk['nama']) ?></dd></span></div>
                    <div><span><dt>Tempat, tanggal lahir</dt><dd><?= htmlspecialchars($penduduk['tempat_lahir'] ?? '-') ?>, <?= formatTanggal($penduduk['tanggal_lahir'] ?? '') ?></dd></span></div>
                    <div><span><dt>Jenis kelamin</dt><dd><?= htmlspecialchars(formatJenisKelamin($penduduk['jenis_kelamin'] ?? '')) ?></dd></span></div>
                    <div><span><dt>Pekerjaan</dt><dd><?= htmlspecialchars($penduduk['pekerjaan'] ?: '-') ?></dd></span></div>
                    <div><span><dt>Status perkawinan</dt><dd><?= htmlspecialchars($penduduk['status_perkawinan'] ?: '-') ?></dd></span></div>
                    <div class="penuh"><span><dt>Alamat</dt><dd><?= htmlspecialchars($penduduk['alamat'] ?: '-') ?></dd></span></div>
                </dl>
            </section>

        </div>

    </div>

<?php endif; ?>

</main>

<?php include __DIR__ . '/_akhir.php'; ?>

</body>
</html>

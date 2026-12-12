<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Pratinjau & cetak surat
|--------------------------------------------------------------------------
| Isi surat disusun oleh includes/surat.php (kop resmi pekon, data warga,
| isian tambahan, blok tanda tangan Kepala Pekon).
| Saat "Cetak surat" ditekan, surat DICATAT DULU (catat-cetak.php) agar
| nomor yang tercetak sama dengan nomor di arsip, baru kemudian dicetak.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/_skema.php';
siapkan_skema();
require_once __DIR__ . '/../includes/surat.php';

$nik = trim($_GET['nik'] ?? '');
$template_id = (int)($_GET['template_id'] ?? 0);
$isianMasuk = json_decode((string)($_GET['isian'] ?? ''), true) ?: [];

$penduduk = null;
$template = null;
$error = '';
$isi_surat = '';
$def = [];
$isian = [];

if ($nik === '' || !preg_match('/^[0-9]{16}$/', $nik) || $template_id <= 0) {
    $error = 'Data pengajuan tidak valid.';
}

if ($error === '') {
    $penduduk = surat_penduduk($conn, $nik);
    if (!$penduduk) {
        $error = 'Data pemohon tidak ditemukan.';
    }
}

if ($error === '') {
    $template = surat_template_warga($conn, $template_id, (int)($penduduk['desa_id'] ?? 0));
    if (!$template) {
        $error = 'Template surat tidak ditemukan.';
    }
}

if ($error === '') {
    $def = surat_isian_def($template['isian'] ?? '[]');
    [$isian, $kurang] = surat_isian_bersih($def, $isianMasuk);
    if ($kurang) {
        /* Isian wajib belum lengkap → kembali ke pertanyaan */
        header('Location: isi-surat.php?nik=' . urlencode($nik) . '&template_id=' . $template_id . '&isian=' . urlencode(json_encode($isian)));
        exit;
    }
    $nomor = surat_nomor_baru($conn, (int)($penduduk['desa_id'] ?? 0), (string)($template['kode_klasifikasi'] ?? ''));
    $isi_surat = surat_susun($conn, $template['isi_template'], $penduduk, $nomor, surat_tanggal_indo(date('Y-m-d')), $isian, $def, '../');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Periksa surat — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        /* Kertas A4: margin sama dengan surat cetak panel (atas 15, kanan 20, bawah 22, kiri 25 mm) */
        .paper { padding: 57px 76px 60px 94px; line-height: 1.5; }
        .paper-content p { margin: 0 0 6px; }
        .paper-content table { border-collapse: collapse; }
        .pesan-galat-cetak { display: none; margin-top: 14px; }
        .pesan-galat-cetak.show { display: flex; }
        @media print {
            .paper { padding: 15mm 20mm 22mm 25mm !important; height: 297mm; }
        }
    </style>
</head>
<body class="kios">
<?php $langkahAktif = 5; include __DIR__ . '/_awal.php'; ?>
<main class="kios-halaman">
<?php if ($error): ?>
    <section class="kepala">
        <div>
            <h1>Surat tidak dapat ditampilkan</h1>
            <p>Terjadi kendala saat menyiapkan surat Anda.</p>
        </div>
    </section>
    <div class="kartu galat">
        <span class="ubin ubin-merah"><?= ikon('info') ?></span>
        <h2>Data tidak dapat diproses</h2>
        <p><?= surat_h($error) ?></p>
        <a href="javascript:history.back()" class="btn btn-utama"><?= ikon('kiri') ?> Kembali</a>
    </div>
<?php else: ?>
    <section class="kepala">
        <div>
            <h1>Periksa surat Anda</h1>
            <p>Baca kembali isi surat. Jika sudah benar, tekan Cetak surat.</p>
        </div>
    </section>
    <div class="kios-isi pratinjau">
        <section class="surat-area" id="bingkaiSurat">
            <article class="paper" id="kertasSurat">
                <div class="paper-content" id="isiKertas">
                    <?= $isi_surat ?>
                </div>
            </article>
        </section>
        <aside class="kartu action-card">
            <span class="ubin ubin-biru"><?= ikon('surat') ?></span>
            <h2><?= surat_h($template['jenis_surat']) ?></h2>
            <p>Surat akan keluar dari printer kios. Ambil lalu serahkan ke loket untuk ditandatangani Kepala Pekon dan dicap.</p>
            <div id="pickupMessage" class="pesan pesan-sukses pickup-message" role="status">
                <?= ikon('cek-bulat') ?>
                <span><strong>Surat berhasil dicetak.</strong> Silakan ambil surat Anda dan serahkan ke loket pelayanan.</span>
            </div>
            <div id="pesanGalat" class="pesan pesan-galat-cetak" style="color:var(--merah,#C0392B);background:#FDECEC;border-color:#F5C2C2" role="alert">
                <?= ikon('info') ?><span id="teksGalat">Surat gagal dicatat.</span>
            </div>
            <div class="tumpuk">
                <button type="button" id="btnPrint" class="btn btn-utama btn-penuh btn-print" onclick="cetakSurat()">
                    <?= ikon('surat') ?> Cetak surat
                </button>
                <?php if ($def): ?>
                <a href="isi-surat.php?nik=<?= urlencode($penduduk['nik']) ?>&template_id=<?= (int)$template_id ?>&isian=<?= urlencode(json_encode($isian, JSON_UNESCAPED_UNICODE)) ?>" class="btn btn-garis btn-penuh"><?= ikon('edit') ?> Ubah jawaban</a>
                <?php endif; ?>
                <a href="pilih-surat.php?nik=<?= urlencode($penduduk['nik']) ?>" class="btn btn-garis btn-penuh"><?= ikon('kiri') ?> Pilih surat lain</a>
            </div>
        </aside>
    </div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/_akhir.php'; ?>

<?php if (!$error): ?>
<script>
var sudahCetak = false;
var dataCetak = {
    nik: <?= json_encode($penduduk['nik']) ?>,
    template_id: <?= (int)$template_id ?>,
    isian: <?= json_encode(json_encode($isian, JSON_UNESCAPED_UNICODE)) ?>
};

/* 1) Catat surat & ambil nomor final  2) ganti isi kertas  3) cetak */
function cetakSurat() {
    if (sudahCetak) { return; }
    sudahCetak = true;
    var btn = document.getElementById('btnPrint');
    btn.disabled = true;
    btn.innerHTML = 'Menyiapkan surat…';
    document.getElementById('pesanGalat').classList.remove('show');

    var data = new URLSearchParams();
    data.append('nik', dataCetak.nik);
    data.append('template_id', dataCetak.template_id);
    data.append('isian', dataCetak.isian);

    fetch('catat-cetak.php', { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (h) {
            if (!h.success) { throw new Error(h.message || 'Surat gagal dicatat.'); }
            if (h.isi_html) { document.getElementById('isiKertas').innerHTML = h.isi_html; }
            btn.innerHTML = 'Mencetak…';
            setTimeout(function () { window.print(); }, 150);
        })
        .catch(function (e) {
            sudahCetak = false;
            btn.disabled = false;
            btn.innerHTML = 'Coba cetak lagi';
            document.getElementById('teksGalat').textContent = e.message + ' Silakan coba lagi atau menuju loket.';
            document.getElementById('pesanGalat').classList.add('show');
        });
}

window.addEventListener('afterprint', function () {
    if (!sudahCetak) { return; }
    document.getElementById('pickupMessage').classList.add('show');
    setTimeout(function () { window.location.href = 'index.php'; }, 4000);
});

/* Skalakan kertas A4 agar utuh terlihat tanpa menggulir layar */
(function () {
    var bingkai = document.getElementById('bingkaiSurat');
    var kertas = document.getElementById('kertasSurat');
    if (!bingkai || !kertas) { return; }
    function sesuaikan() {
        var lebar = bingkai.clientWidth - 32;
        var tinggi = bingkai.clientHeight - 32;
        var skala = Math.min(lebar / 794, tinggi / 1123);
        kertas.style.setProperty('--skala', Math.max(0.2, skala).toFixed(3));
    }
    sesuaikan();
    window.addEventListener('resize', sesuaikan);
})();
</script>
<?php endif; ?>
</body>
</html>

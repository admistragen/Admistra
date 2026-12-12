<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Kerangka halaman admin (bagian awal)
|--------------------------------------------------------------------------
| Berisi sidebar, bilah atas, pencarian global, dan notifikasi.
| Ditutup oleh includes/layout_akhir.php.
*/

require_once __DIR__ . '/ikon.php';

$halamanKini = basename($_SERVER['PHP_SELF']);
$tabKini = $_GET['tab'] ?? '';

$lyKoneksi = (isset($conn) && $conn instanceof mysqli) ? $conn : null;

/* ---------- Notifikasi: surat terbaru ---------- */
$lyNotif = [];
$lyHariIni = 0;

if ($lyKoneksi) {
    $hasil = @$lyKoneksi->query("
        SELECT s.id, s.jenis_surat, s.status, s.created_at, p.nama
        FROM surat s
        LEFT JOIN penduduk p ON p.id = s.penduduk_id
        ORDER BY s.created_at DESC
        LIMIT 5
    ");

    if ($hasil) {
        while ($baris = $hasil->fetch_assoc()) {
            $lyNotif[] = $baris;
        }
    }

    $hasil = @$lyKoneksi->query("SELECT COUNT(*) AS n FROM surat WHERE DATE(created_at) = CURDATE()");
    if ($hasil) {
        $lyHariIni = (int)($hasil->fetch_assoc()['n'] ?? 0);
    }
}

$lyAdminNama = 'Administrator';
$lyAdminJabatan = 'Admin Desa';

if (session_status() === PHP_SESSION_ACTIVE) {
    $lyAdminNama = trim($_SESSION['nama_admin'] ?? '') ?: $lyAdminNama;
    $lyAdminJabatan = trim($_SESSION['jabatan_admin'] ?? '') ?: $lyAdminJabatan;
}

$lyMenu = [
    'Menu utama' => [
        ['index.php',      'Beranda',             'beranda',  $halamanKini === 'index.php'],
        ['data_surat.php', 'Layanan surat',       'surat',    $halamanKini === 'data_surat.php' && $tabKini !== 'ulang'],
        ['template.php',   'Template surat',      'template', $halamanKini === 'template.php'],
        ['penduduk.php',   'Data penduduk',       'warga',    $halamanKini === 'penduduk.php'],
        ['laporan.php',    'Laporan & statistik', 'laporan',  $halamanKini === 'laporan.php'],
    ],
    'Arsip' => [
        ['data_surat.php?tab=ulang', 'Riwayat cetak',  'riwayat', $halamanKini === 'data_surat.php' && $tabKini === 'ulang'],
    ],
];
?>
<div class="shell">

    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">

        <a href="index.php" class="brand">
            <img src="assets/img/logo-admistra-192.png" alt="">
            <span>
                <strong>ADMISTRA <span>DESA</span></strong>
                <small>Smart Admin Portal</small>
            </span>
        </a>

        <nav class="nav">
            <?php foreach ($lyMenu as $judul => $daftar): ?>
                <p class="nav-judul"><?= strtoupper($judul) ?></p>
                <ul>
                    <?php foreach ($daftar as $m): ?>
                        <li>
                            <a
                                href="<?= $m[0] ?>"
                                class="nav-link <?= $m[3] ? 'aktif' : '' ?>"
                                <?= !empty($m[4]) ? 'target="_blank" rel="noopener"' : '' ?>
                                <?= $m[3] ? 'aria-current="page"' : '' ?>
                            >
                                <?= ikon($m[2]) ?>
                                <?= $m[1] ?>
                                <?php if (!empty($m[4])): ?>
                                    <span class="ekor"><?= ikon('panah-kanan') ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-kaki">
            <strong>
                Server desa
                <span class="titik <?= $lyKoneksi ? '' : 'mati' ?>"></span>
            </strong>
            <p><?= $lyKoneksi ? 'Database admistra terhubung' : 'Database tidak terhubung' ?></p>
        </div>

    </aside>

    <div class="latar-gelap" data-tutup-menu></div>

    <div class="utama">

        <header class="topbar">

            <button type="button" class="burger" data-buka-menu aria-label="Buka menu">
                <?= ikon('menu') ?>
            </button>

            <form class="cari-global" action="cari.php" method="GET" role="search">
                <?= ikon('cari') ?>
                <label class="sr-only" for="cariGlobal">Cari</label>
                <input
                    type="search"
                    id="cariGlobal"
                    name="q"
                    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                    placeholder="Cari NIK, nama pemohon, nomor surat…"
                    autocomplete="off"
                >
            </form>

            <div class="topbar-kanan">

                <span class="pil pil-tanggal"><?= ikon('kalender') ?><?= kop_tanggal() ?></span>

                <span class="pil pil-hijau pil-status">
                    <span class="titik <?= $lyKoneksi ? '' : 'mati' ?>"></span>
                    <?= $lyKoneksi ? 'Sistem online' : 'Database terputus' ?>
                </span>

                <a href="cari.php" class="btn btn-garis btn-ikon tombol-cari" aria-label="Cari">
                    <?= ikon('cari') ?>
                </a>

                <div class="lonceng" id="lonceng">
                    <button type="button" aria-label="Notifikasi surat" aria-expanded="false" data-lonceng>
                        <?= ikon('lonceng') ?>
                        <?php if ($lyHariIni > 0): ?>
                            <span class="lonceng-angka"><?= $lyHariIni ?></span>
                        <?php endif; ?>
                    </button>

                    <div class="notif" role="menu">
                        <div class="notif-kepala">
                            Surat terbaru
                            <span><?= $lyHariIni ?> hari ini</span>
                        </div>

                        <?php if (empty($lyNotif)): ?>
                            <p class="kosong" style="padding:24px 16px"><span>Belum ada surat yang dibuat.</span></p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($lyNotif as $n): ?>
                                    <?php [$lbl, $kls] = status_surat($n['status'] ?? ''); ?>
                                    <li>
                                        <a href="data_surat.php?cetak=<?= (int)$n['id'] ?>">
                                            <span class="avatar <?= warna_avatar($n['nama'] ?? '') ?>"><?= htmlspecialchars(inisial($n['nama'] ?? 'Warga')) ?></span>
                                            <span class="umpan-teks">
                                                <strong><?= htmlspecialchars($n['nama'] ?? 'Data terhapus') ?></strong>
                                                <span><?= htmlspecialchars(ucfirst($n['jenis_surat'] ?? 'Surat')) ?> · <?= waktu_singkat($n['created_at']) ?></span>
                                            </span>
                                            <span class="lencana <?= $kls ?>"><?= $lbl ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <a href="data_surat.php?tab=ulang" class="notif-kaki">Lihat seluruh riwayat</a>
                    </div>
                </div>

                <div class="profil">
                    <span class="avatar warna-0"><?= htmlspecialchars(inisial($lyAdminNama)) ?></span>
                    <div>
                        <strong><?= htmlspecialchars($lyAdminNama) ?></strong>
                        <small><?= htmlspecialchars($lyAdminJabatan) ?></small>
                    </div>
                </div>

            </div>

        </header>

<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Kerangka halaman (bagian awal)
|--------------------------------------------------------------------------
| Sama dengan panel admin: sidebar kiri + bilah atas.
| Halaman mengisi $langkahAktif (1–5) sebelum menyertakan berkas ini.
*/

require_once __DIR__ . '/../includes/ikon.php';

$langkahAktif = $langkahAktif ?? 1;

$daftarLangkah = [
    1 => ['Masukkan NIK', 'Nomor induk kependudukan'],
    2 => ['Periksa data diri', 'Pastikan data benar'],
    3 => ['Verifikasi wajah', 'Hadapkan wajah ke kamera'],
    4 => ['Pilih layanan', 'Surat atau bantuan'],
    5 => ['Selesaikan layanan', 'Cetak surat atau lihat bantuan'],
];
?>
<script>
/*
 * PAS SATU LAYAR — kios selalu tampil seperti desain (1440 × 900) di layar mendatar mana pun.
 * Seluruh halaman diperkecil/diperbesar (zoom) agar muat tanpa gulir, termasuk di laptop
 * dengan skala Windows 125–150%. Aturan @media dihitung ulang terhadap ukuran "virtual"
 * (ukuran layar dibagi zoom) supaya susunan tidak berubah ke mode gulir/tablet.
 */
(function () {
    var DESAIN_L = 1440, DESAIN_T = 900;
    var asli = [];          // [aturan @media, teks media asli]

    function kumpulkan() {
        asli = [];
        for (var i = 0; i < document.styleSheets.length; i++) {
            var ss = document.styleSheets[i], rules;
            try { rules = ss.cssRules; } catch (e) { continue; }
            for (var j = 0; j < rules.length; j++) {
                var r = rules[j];
                if (r.type === 4 && /(width|height|orientation)/.test(r.media.mediaText)) asli.push([r, r.media.mediaText]);
            }
        }
    }

    /* Nilai satu kueri media (dipisah koma = ATAU) terhadap ukuran virtual */
    function cocok(teks, L, T) {
        return teks.split(',').some(function (bagian) {
            bagian = bagian.trim();
            if (/^not\b|print|speech/.test(bagian)) return false;
            var syarat = bagian.match(/\([^)]*\)/g) || [];
            return syarat.every(function (s) {
                var m = s.match(/\((min|max)-(width|height)\s*:\s*([\d.]+)px\)/);
                if (m) {
                    var v = m[2] === 'width' ? L : T, n = parseFloat(m[3]);
                    return m[1] === 'min' ? v >= n : v <= n;
                }
                var o = s.match(/\(orientation\s*:\s*(portrait|landscape)\)/);
                if (o) return (o[1] === 'portrait') === (T > L);
                return window.matchMedia(s).matches;   // hover, prefers-reduced-motion, dll.
            });
        });
    }

    function pas() {
        var L = window.innerWidth, T = window.innerHeight, akar = document.documentElement;
        if (!asli.length) kumpulkan();
        if (L < T) {                      // layar berdiri: kembali ke perilaku biasa
            akar.style.zoom = '';
            document.body.classList.remove('kios-pas');
            asli.forEach(function (a) { a[0].media.mediaText = a[1]; });
            return;
        }
        var z = Math.min(L / DESAIN_L, T / DESAIN_T);
        var vL = L / z, vT = T / z;
        akar.style.zoom = z;
        akar.style.setProperty('--tinggi-kios', vT + 'px');
        document.body.classList.add('kios-pas');
        asli.forEach(function (a) {
            a[0].media.mediaText = cocok(a[1], vL, vT) ? 'all' : 'not all';
        });
    }

    pas();
    window.addEventListener('resize', pas);
    window.addEventListener('load', pas);
})();
</script>
<div class="shell">

    <aside class="sidebar" aria-label="Langkah pelayanan">

        <a href="index.php" class="brand">
            <img src="../assets/img/logo-admistra-192.png" alt="">
            <span>
                <strong>ADMISTRA <span>KIOS</span></strong>
                <small>Layanan mandiri desa</small>
            </span>
        </a>

        <nav class="nav">
            <p class="nav-judul">LANGKAH PELAYANAN</p>
            <ol class="langkah-kios">
                <?php foreach ($daftarLangkah as $no => $l): ?>
                    <?php $kelas = $no < $langkahAktif ? 'lewat' : ($no === $langkahAktif ? 'kini' : ''); ?>
                    <li class="<?= $kelas ?>" <?= $kelas === 'kini' ? 'aria-current="step"' : '' ?>>
                        <span class="nomor"><?= $kelas === 'lewat' ? ikon('cek') : $no ?></span>
                        <span><?= $l[0] ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>

        <div class="sidebar-kaki">
            <strong>Kios aktif <span class="titik"></span></strong>
        </div>

    </aside>

    <div class="utama">

        <header class="topbar">

            <div class="topbar-langkah">
                <div class="progres" aria-hidden="true">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="<?= $i <= $langkahAktif ? 'isi' : '' ?>"></i>
                    <?php endfor; ?>
                </div>
                <div>
                    <strong>Langkah <?= $langkahAktif ?> dari 5</strong>
                    <span><?= $daftarLangkah[$langkahAktif][0] ?></span>
                </div>
            </div>

            <div class="topbar-kanan">
                <span class="pil pil-tanggal"><?= ikon('kalender') ?><?= kop_tanggal() ?></span>
                <span class="pil pil-hijau pil-status"><span class="titik"></span> Kios online</span>
                <?php if ($langkahAktif > 1): ?>
                    <a href="index.php" class="btn btn-garis btn-kecil"><?= ikon('keluar') ?> Selesai</a>
                <?php endif; ?>
            </div>

        </header>

<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Grafik garis sederhana (SVG + titik HTML)
|--------------------------------------------------------------------------
| grafik_garis(['Jan', ...], [0, 3, ...], indeksSorot, 'surat')
| Hanya menampilkan data yang diberikan, tanpa pustaka luar.
*/

if (!function_exists('grafik_garis')) {

    function grafik_garis(array $label, array $nilai, $sorot = null, $satuan = 'surat')
    {
        $label = array_values($label);
        $nilai = array_values(array_map('intval', $nilai));
        $n = count($nilai);

        if ($n < 2) {
            return '';
        }

        $maks = max($nilai);
        $atas = max(4, (int)ceil($maks / 4) * 4);

        $titik = [];
        foreach ($nilai as $i => $v) {
            $x = $i / ($n - 1) * 100;
            $y = 100 - ($v / $atas) * 100;
            $titik[] = [round($x, 3), round($y, 3), $v];
        }

        /* Kurva halus (cubic) dalam koordinat 0..100 */
        $d = 'M' . $titik[0][0] . ' ' . $titik[0][1];
        for ($i = 1; $i < $n; $i++) {
            $p = $titik[$i - 1];
            $c = $titik[$i];
            $mx = ($p[0] + $c[0]) / 2;
            $d .= ' C' . $mx . ' ' . $p[1] . ' ' . $mx . ' ' . $c[1] . ' ' . $c[0] . ' ' . $c[1];
        }
        $area = $d . ' L100 100 L0 100 Z';

        if ($sorot === null) {
            $sorot = array_search($maks, $nilai, true);
        }

        $idGrad = 'g' . substr(md5(implode(',', $label) . implode(',', $nilai)), 0, 6);

        ob_start();
        ?>
        <div class="plot-bungkus">
            <div class="plot-skala" aria-hidden="true">
                <?php foreach ([1, .75, .5, .25, 0] as $f): ?>
                    <span><?= rtrim(rtrim(number_format($atas * $f, 1, ',', ''), '0'), ',') ?></span>
                <?php endforeach; ?>
            </div>

            <div class="plot" role="img" aria-label="Grafik jumlah <?= $satuan ?>">
                <div class="plot-kisi"><i></i><i></i><i></i><i></i><i></i></div>

                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="<?= $idGrad ?>" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#1A5CF5" stop-opacity=".22"/>
                            <stop offset="100%" stop-color="#1A5CF5" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="<?= $area ?>" fill="url(#<?= $idGrad ?>)"/>
                    <path d="<?= $d ?>" class="plot-garis"/>
                </svg>

                <?php foreach ($titik as $i => $t): ?>
                    <span
                        class="plot-titik <?= $i === $sorot ? 'sorot' : '' ?> <?= $t[0] > 85 ? 'ujung-kanan' : ($t[0] < 15 ? 'ujung-kiri' : '') ?>"
                        style="left: <?= $t[0] ?>%; top: <?= $t[1] ?>%"
                        tabindex="0"
                    >
                        <b><?= htmlspecialchars($label[$i]) ?>: <?= $t[2] ?> <?= $satuan ?></b>
                    </span>
                <?php endforeach; ?>
            </div>

            <div class="plot-label" aria-hidden="true">
                <?php foreach ($label as $i => $l): ?>
                    <span class="<?= $i === $sorot ? 'sorot' : '' ?>" style="left: <?= $titik[$i][0] ?>%"><?= htmlspecialchars($l) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

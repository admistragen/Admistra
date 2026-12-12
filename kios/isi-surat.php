<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Lengkapi data surat
|--------------------------------------------------------------------------
| Satu layar satu pertanyaan. Jawaban berupa tombol pilihan besar
| (warga cukup menyentuh, tidak perlu mengetik). Isian teks memakai
| papan ketik di layar. Selesai → pratinjau surat.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/_skema.php';
siapkan_skema();
require_once __DIR__ . '/../includes/surat.php';

$nik = trim($_GET['nik'] ?? '');
$templateId = (int)($_GET['template_id'] ?? 0);
$error = '';
$penduduk = null;
$template = null;
$def = [];

if (!preg_match('/^[0-9]{16}$/', $nik) || $templateId <= 0) {
    $error = 'Data pengajuan tidak valid.';
} else {
    $penduduk = surat_penduduk($conn, $nik);
    if (!$penduduk) {
        $error = 'Data pemohon tidak ditemukan.';
    } else {
        $template = surat_template_warga($conn, $templateId, (int)($penduduk['desa_id'] ?? 0));
        if (!$template) {
            $error = 'Jenis surat ini tidak tersedia di kios.';
        } else {
            $def = surat_isian_def($template['isian'] ?? '[]');
            if (!$def) {
                header('Location: preview-surat.php?nik=' . urlencode($nik) . '&template_id=' . $templateId);
                exit;
            }
        }
    }
}

$awal = json_decode((string)($_GET['isian'] ?? ''), true);
if (!is_array($awal)) {
    $awal = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi data surat — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        .isian-kios { grid-template-columns: minmax(0, 1.55fr) minmax(300px, 1fr); }
        .tanya { display: flex; flex-direction: column; min-height: 0; padding: 24px; }
        .tanya-atas { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .tanya-ke { font-size: var(--fs-sm); font-weight: 700; color: var(--biru); letter-spacing: .3px; text-transform: uppercase; }
        .tanya-titik { display: flex; gap: 6px; }
        .tanya-titik i { width: 22px; height: 6px; border-radius: 6px; background: var(--garis); }
        .tanya-titik i.aktif { background: var(--biru); }
        .tanya-titik i.isi { background: var(--biru-100, #C9D8FF); }
        .tanya h2 { margin: 14px 0 4px; font-size: 26px; font-weight: 800; line-height: 1.25; }
        .tanya-bantu { color: var(--redup); font-size: var(--fs-md); min-height: 20px; }
        .tanya-badan { flex: 1; min-height: 0; overflow-y: auto; margin-top: 16px; }
        .opsi { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .opsi button { min-height: 72px; padding: 14px 18px; border-radius: 14px; border: 2px solid var(--garis);
                       background: var(--putih); font-size: 18px; font-weight: 700; color: var(--teks); text-align: left;
                       display: flex; align-items: center; gap: 12px; }
        .opsi button::before { content: ""; flex: 0 0 22px; height: 22px; border-radius: 50%; border: 2px solid var(--garis); }
        .opsi button.pilih { border-color: var(--biru); background: var(--biru-50, #EEF3FF); }
        .opsi button.pilih::before { border: 7px solid var(--biru); }
        .opsi button.lainnya { color: var(--teks-2, #4A5578); font-weight: 600; }
        .kolom-teks { width: 100%; height: 64px; padding: 0 18px; border-radius: 14px; border: 2px solid var(--garis);
                      font-size: 22px; font-weight: 700; letter-spacing: .3px; background: var(--putih); color: var(--teks); }
        .kolom-teks:focus { outline: none; border-color: var(--biru); }
        .papan-ketik { display: grid; gap: 8px; margin-top: 14px; }
        .papan-ketik .baris { display: flex; gap: 8px; justify-content: center; }
        .papan-ketik button { flex: 1; max-width: 64px; height: 54px; border-radius: 10px; border: 1px solid var(--garis);
                              background: var(--putih); font-size: 20px; font-weight: 700; color: var(--teks); }
        .papan-ketik button:active { background: var(--biru-100, #C9D8FF); }
        .papan-ketik .lebar { max-width: none; flex: 4; font-size: 16px; }
        .papan-ketik .fungsi { max-width: 120px; flex: 1.6; font-size: 15px; background: var(--latar); }
        .tanya-bawah { display: flex; gap: 12px; margin-top: 16px; }
        .tanya-bawah .btn { min-height: 60px; font-size: 18px; }
        .tanya-bawah .maju { flex: 1; }
        .ringkas-jawab { list-style: none; margin: 0; padding: 0 16px 16px; overflow-y: auto; }
        .ringkas-jawab li { padding: 10px 12px; border-radius: 10px; cursor: pointer; }
        .ringkas-jawab li.aktif { background: var(--biru-50, #EEF3FF); }
        .ringkas-jawab small { display: block; color: var(--redup); font-size: 13px; }
        .ringkas-jawab b { font-size: 15px; }
        .ringkas-jawab .kosong-jawab { color: var(--redup); font-weight: 500; }
        .tanggal-kios { display: grid; grid-template-columns: 1fr 1.6fr 1.2fr; gap: 12px; }
        .tanggal-kios select { height: 64px; border-radius: 14px; border: 2px solid var(--garis); font-size: 20px; font-weight: 700;
                               padding: 0 12px; background: var(--putih); color: var(--teks); }
    </style>
</head>
<body class="kios">
<?php $langkahAktif = 5; include __DIR__ . '/_awal.php'; ?>
<main class="kios-halaman">
<?php if ($error): ?>
    <section class="kepala"><div><h1>Surat tidak dapat diproses</h1><p><?= surat_h($error) ?></p></div></section>
    <div class="kartu galat">
        <span class="ubin ubin-merah"><?= ikon('info') ?></span>
        <h2>Periksa kembali</h2>
        <p><?= surat_h($error) ?></p>
        <a href="index.php" class="btn btn-utama"><?= ikon('kiri') ?> Kembali ke halaman awal</a>
    </div>
<?php else: ?>
    <section class="kepala">
        <div>
            <h1><?= surat_h($template['jenis_surat']) ?></h1>
            <p>Jawab beberapa pertanyaan singkat. Cukup sentuh jawaban yang sesuai.</p>
        </div>
        <a href="pilih-surat.php?nik=<?= urlencode($nik) ?>" class="btn btn-garis"><?= ikon('kiri') ?> Pilih surat lain</a>
    </section>

    <div class="kios-isi isian-kios">
        <section class="kartu tanya">
            <div class="tanya-atas">
                <span class="tanya-ke" id="tanyaKe"></span>
                <span class="tanya-titik" id="tanyaTitik"></span>
            </div>
            <h2 id="tanyaJudul"></h2>
            <div class="tanya-bantu" id="tanyaBantu"></div>
            <div class="tanya-badan" id="tanyaBadan"></div>
            <div class="tanya-bawah">
                <button type="button" class="btn btn-garis" id="tombolMundur"><?= ikon('kiri') ?> Sebelumnya</button>
                <button type="button" class="btn btn-utama maju" id="tombolMaju">Lanjut <?= ikon('kanan') ?></button>
            </div>
        </section>

        <aside class="kartu" style="display:flex;flex-direction:column;min-height:0">
            <div class="kartu-kepala"><div class="kartu-judul"><?= ikon('surat') ?> Jawaban Anda</div></div>
            <ul class="ringkas-jawab" id="ringkasJawab"></ul>
            <p style="margin:auto 16px 16px;color:var(--redup);font-size:14px">
                Pemohon: <b style="color:var(--teks)"><?= surat_h($penduduk['nama'] ?? '') ?></b><br>
                Data diri Anda terisi otomatis dari data kependudukan.
            </p>
        </aside>
    </div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/_akhir.php'; ?>

<?php if (!$error): ?>
<script>
(function () {
    var DEF = <?= json_encode($def, JSON_UNESCAPED_UNICODE) ?>;
    var JAWAB = <?= json_encode((object)$awal, JSON_UNESCAPED_UNICODE) ?>;
    var NIK = <?= json_encode($nik) ?>;
    var TID = <?= (int)$templateId ?>;
    var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var ke = 0;
    var lainnyaTerbuka = false;

    var el = function (id) { return document.getElementById(id); };
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
    function nilai(f) { return (JAWAB[f.kode] || '').toString(); }
    function tglIndo(v) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
        return m ? (+m[3]) + ' ' + BULAN[+m[2] - 1] + ' ' + m[1] : v;
    }
    function tampilNilai(f) { var v = nilai(f); return f.jenis === 'tanggal' ? tglIndo(v) : v; }

    function ringkas() {
        el('ringkasJawab').innerHTML = DEF.map(function (f, i) {
            var v = tampilNilai(f);
            return '<li data-i="' + i + '" class="' + (i === ke ? 'aktif' : '') + '"><small>' + esc(f.label) + '</small>'
                + (v ? '<b>' + esc(v) + '</b>' : '<b class="kosong-jawab">' + (f.wajib ? 'Belum dijawab' : 'Boleh dilewati') + '</b>') + '</li>';
        }).join('');
        el('ringkasJawab').querySelectorAll('li').forEach(function (li) {
            li.addEventListener('click', function () { ke = +li.dataset.i; lainnyaTerbuka = false; gambar(); });
        });
    }

    function papanKetik(input) {
        var baris = ['1234567890', 'QWERTYUIOP', 'ASDFGHJKL', 'ZXCVBNM'];
        var h = '<div class="papan-ketik">' + baris.map(function (b) {
            return '<div class="baris">' + b.split('').map(function (c) { return '<button type="button" data-k="' + c + '">' + c + '</button>'; }).join('') + '</div>';
        }).join('') + '<div class="baris"><button type="button" data-k=",">,</button><button type="button" data-k=".">.</button>'
            + '<button type="button" data-k="-">-</button><button type="button" data-k="/">/</button>'
            + '<button type="button" class="lebar" data-k=" ">spasi</button>'
            + '<button type="button" class="fungsi" data-k="hapus">Hapus</button></div></div>';
        var wadah = document.createElement('div');
        wadah.innerHTML = h;
        wadah.querySelectorAll('button').forEach(function (b) {
            b.addEventListener('mousedown', function (e) { e.preventDefault(); });
            b.addEventListener('click', function () {
                var k = b.dataset.k;
                input.value = k === 'hapus' ? input.value.slice(0, -1) : (input.value + k).slice(0, 150);
                input.dispatchEvent(new Event('input'));
            });
        });
        return wadah.firstChild;
    }

    function pakaiTeks(f, kotak, lainnya) {
        var input = document.createElement('input');
        input.className = 'kolom-teks';
        input.type = 'text';
        input.maxLength = f.jenis === 'angka' ? 20 : 150;
        input.inputMode = f.jenis === 'angka' ? 'numeric' : 'text';
        input.placeholder = lainnya ? 'Tulis jawaban lain di sini' : 'Sentuh huruf di bawah untuk menulis';
        var v = nilai(f);
        input.value = lainnya && f.pilihan.indexOf(v) >= 0 ? '' : v;
        input.addEventListener('input', function () {
            if (f.jenis === 'angka') { input.value = input.value.replace(/\D/g, ''); }
            JAWAB[f.kode] = input.value.trim();
            perbarui();
        });
        kotak.appendChild(input);
        kotak.appendChild(papanKetik(input));
        setTimeout(function () { input.focus(); }, 50);
    }

    function pakaiTanggal(f, kotak) {
        var v = /^(\d{4})-(\d{2})-(\d{2})$/.exec(nilai(f)) || [];
        var kini = new Date();
        var h = '<div class="tanggal-kios"><select data-b="h"><option value="">Tanggal</option>';
        for (var d = 1; d <= 31; d++) { h += '<option value="' + d + '"' + (+v[3] === d ? ' selected' : '') + '>' + d + '</option>'; }
        h += '</select><select data-b="b"><option value="">Bulan</option>';
        BULAN.forEach(function (n, i) { h += '<option value="' + (i + 1) + '"' + (+v[2] === i + 1 ? ' selected' : '') + '>' + n + '</option>'; });
        h += '</select><select data-b="t"><option value="">Tahun</option>';
        for (var t = kini.getFullYear(); t >= kini.getFullYear() - 100; t--) { h += '<option value="' + t + '"' + (+v[1] === t ? ' selected' : '') + '>' + t + '</option>'; }
        h += '</select></div>';
        kotak.innerHTML = h;
        var sel = kotak.querySelectorAll('select');
        sel.forEach(function (s) {
            s.addEventListener('change', function () {
                var hh = sel[0].value, bb = sel[1].value, tt = sel[2].value;
                JAWAB[f.kode] = hh && bb && tt ? tt + '-' + ('0' + bb).slice(-2) + '-' + ('0' + hh).slice(-2) : '';
                perbarui();
            });
        });
    }

    function pakaiPilihan(f, kotak) {
        var v = nilai(f);
        var bukanDaftar = v !== '' && f.pilihan.indexOf(v) < 0;
        if (bukanDaftar) { lainnyaTerbuka = true; }
        var grid = document.createElement('div');
        grid.className = 'opsi';
        f.pilihan.forEach(function (p) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = p;
            if (p === v && !lainnyaTerbuka) { b.classList.add('pilih'); }
            b.addEventListener('click', function () {
                JAWAB[f.kode] = p;
                lainnyaTerbuka = false;
                gambar();
                setTimeout(maju, 220);   // otomatis lanjut setelah memilih
            });
            grid.appendChild(b);
        });
        if (f.lainnya) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'lainnya' + (lainnyaTerbuka ? ' pilih' : '');
            b.textContent = 'Lainnya (tulis sendiri)';
            b.addEventListener('click', function () {
                lainnyaTerbuka = true;
                if (f.pilihan.indexOf(nilai(f)) >= 0) { JAWAB[f.kode] = ''; }
                gambar();
            });
            grid.appendChild(b);
        }
        kotak.appendChild(grid);
        if (lainnyaTerbuka) {
            var sela = document.createElement('div');
            sela.style.marginTop = '14px';
            kotak.appendChild(sela);
            pakaiTeks(f, sela, true);
        }
    }

    function perbarui() {
        var f = DEF[ke];
        var ada = nilai(f) !== '';
        var terakhir = ke === DEF.length - 1;
        el('tombolMaju').disabled = f.wajib && !ada;
        el('tombolMaju').innerHTML = (terakhir ? 'Lihat surat' : (!ada && !f.wajib ? 'Lewati' : 'Lanjut'))
            + ' <?= str_replace(["\n", "'"], ['', "\\'"], ikon('kanan')) ?>';
        ringkas();
    }

    function gambar() {
        var f = DEF[ke];
        el('tanyaKe').textContent = 'Pertanyaan ' + (ke + 1) + ' dari ' + DEF.length;
        el('tanyaTitik').innerHTML = DEF.map(function (g, i) {
            return '<i class="' + (i === ke ? 'aktif' : (nilai(g) ? 'isi' : '')) + '"></i>';
        }).join('');
        el('tanyaJudul').textContent = f.label;
        el('tanyaBantu').textContent = f.bantuan || (f.wajib ? '' : 'Pertanyaan ini boleh dilewati.');
        var kotak = el('tanyaBadan');
        kotak.innerHTML = '';
        if (f.jenis === 'pilihan') { pakaiPilihan(f, kotak); }
        else if (f.jenis === 'tanggal') { pakaiTanggal(f, kotak); }
        else { pakaiTeks(f, kotak, false); }
        perbarui();
    }

    function maju() {
        var f = DEF[ke];
        if (f.wajib && !nilai(f)) { return; }
        if (ke < DEF.length - 1) { ke++; lainnyaTerbuka = false; gambar(); return; }
        /* Semua wajib terisi → pratinjau */
        for (var i = 0; i < DEF.length; i++) {
            if (DEF[i].wajib && !nilai(DEF[i])) { ke = i; gambar(); return; }
        }
        window.location.href = 'preview-surat.php?nik=' + encodeURIComponent(NIK) + '&template_id=' + TID
            + '&isian=' + encodeURIComponent(JSON.stringify(JAWAB));
    }

    el('tombolMaju').addEventListener('click', maju);
    el('tombolMundur').addEventListener('click', function () {
        if (ke > 0) { ke--; lainnyaTerbuka = false; gambar(); }
        else { window.location.href = 'pilih-surat.php?nik=' + encodeURIComponent(NIK); }
    });
    gambar();
})();
</script>
<?php endif; ?>
</body>
</html>

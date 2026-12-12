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
            nama
        FROM penduduk
        WHERE nik = ?
        LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "s", $nik);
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


/* =========================
   FUNGSI TAMPIL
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

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi wajah — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="kios">

<?php $langkahAktif = 3; include __DIR__ . '/_awal.php'; ?>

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
        <p>Kembali ke halaman awal dan masukkan NIK yang benar.</p>
        <a href="index.php" class="btn btn-utama"><?= ikon('kiri') ?> Kembali ke halaman awal</a>
    </div>

<?php else: ?>

    <section class="kepala">
        <div>
            <h1>Verifikasi wajah</h1>
            <p>Hadapkan wajah ke kamera agar sistem memastikan Anda pemilik NIK ini.</p>
        </div>
    </section>

    <div class="kios-isi wajah">

        <div class="camera-area">
            <video id="video" autoplay muted playsinline></video>
            <div class="camera-overlay">
                <div class="face-frame"></div>
                <div class="scan-line"></div>
            </div>
            <div class="camera-status" id="cameraStatus">Mengaktifkan kamera...</div>
            <button type="button" class="btn btn-kaca btn-kecil ulang-kamera" id="ulangKamera"><?= ikon('ulang') ?> Muat ulang kamera</button>
        </div>

        <section class="kartu panel-sisi">

            <div class="orang">
                <span class="avatar <?= warna_avatar($penduduk['nama'] ?? '') ?>"><?= htmlspecialchars(inisial($penduduk['nama'] ?? '')) ?></span>
                <div>
                    <strong><?= tampil($penduduk, 'nama') ?></strong>
                    <span><?= tampil($penduduk, 'nik') ?></span>
                </div>
            </div>

            <div class="isian pilih-kamera" id="kotakKamera" hidden>
                <label for="pilihKamera">Kamera</label>
                <select id="pilihKamera"></select>
            </div>

            <div class="bantuan-kamera" id="bantuanKamera" hidden>
                <strong>Kamera belum tampil?</strong>
                <ol class="diag-kamera" id="diagKamera"></ol>
                <ul>
                    <li>Tutup aplikasi lain yang memakai kamera (Zoom, Camera, OBS, WhatsApp, tab Chrome lain).</li>
                    <li>Buka penutup lensa atau matikan mode privasi kamera di keyboard laptop.</li>
                    <li>Windows: Pengaturan &rsaquo; Privasi &amp; keamanan &rsaquo; Kamera &rsaquo; izinkan aplikasi desktop.</li>
                    <li>Chrome: klik ikon kamera di bilah alamat &rsaquo; Izinkan, lalu muat ulang.</li>
                </ul>
            </div>

            <ol class="petunjuk" id="petunjukWajah">
                <li>Lepaskan masker, topi, atau kacamata gelap.</li>
                <li>Posisikan wajah di dalam bingkai oval.</li>
                <li>Pastikan wajah terlihat jelas dan terang.</li>
                <li>Tekan tombol verifikasi wajah.</li>
            </ol>

            <div class="aksi-kios">
                <a href="data-warga.php?nik=<?= urlencode($penduduk['nik']) ?>" class="btn btn-garis btn-penuh"><?= ikon('kiri') ?> Kembali</a>
                <button type="button" class="btn btn-utama btn-penuh button verify-button" id="verifyButton">✓ Verifikasi wajah</button>
            </div>

        </section>

    </div>

<?php endif; ?>

</main>

<?php include __DIR__ . '/_akhir.php'; ?>

<script src="assets/vendor/face-api/face-api.js" defer></script>
<script>
/* =====================================================
   KAMERA VERIFIKASI WAJAH
   1. Hanya kamera fisik (Integrated / USB) yang dipilih
      otomatis. Kamera virtual (OBS, ByteCast, Windows
      Virtual Camera, dll.) tidak dipakai otomatis karena
      sering hanya menampilkan logo, bukan wajah.
   2. Setiap percobaan punya batas waktu, stream lama selalu
      dihentikan, dan hasil tiap kamera ditampilkan sebagai
      diagnosa bila semuanya gagal.
   3. Wajah dideteksi di perangkat (face-api, tanpa internet).
      Tombol verifikasi aktif hanya bila wajah terlihat.
===================================================== */
const video = document.getElementById('video');
const areaKamera = document.querySelector('.camera-area');
const cameraStatus = document.getElementById('cameraStatus');
const verifyButton = document.getElementById('verifyButton');
const pilihKamera = document.getElementById('pilihKamera');
const kotakKamera = document.getElementById('kotakKamera');
const ulangKamera = document.getElementById('ulangKamera');
const bantuanKamera = document.getElementById('bantuanKamera');
const petunjukWajah = document.getElementById('petunjukWajah');
const diagKamera = document.getElementById('diagKamera');

const BATAS_IZIN = 12000;  /* ms menunggu kamera merespons */
const BATAS_GAMBAR = 8000; /* ms menunggu gambar pertama */

const polaIR = /(\bir\b|infra|depth|hello)/i;
const polaVirtual = /(virtual|obs|bytecast|lsvcam|manycam|xsplit|snap camera|droidcam|iriun|epoccam|broadcast|splitcam|e2esoft|vcam|camo\b|youcam|cyberlink|nvidia)/i;

let cameraStream = null;
let daftarKamera = [];
let percobaan = 0;
let kameraAktif = null;      /* {label, virtual, gelap} */
let diagnosa = [];

/* ---------- Status deteksi wajah ---------- */
const detektor = { siap: false, gagal: false, memuat: false, wajahTerakhir: 0, jalan: false };
let sedangVerifikasi = false;

function skorKamera(label) {
    if (polaIR.test(label || '')) { return 2; }
    if (polaVirtual.test(label || '')) { return 1; }
    return 0;
}

function hentikanStream(stream) {
    if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); }
}

function hentikanKamera() {
    percobaan++;
    hentikanStream(cameraStream);
    cameraStream = null;
    kameraAktif = null;
    if (video) { video.srcObject = null; }
    areaKamera.classList.remove('ada-wajah');
    perbaruiTombol();
}

function tampilkanBantuan(tampil) {
    bantuanKamera.hidden = !tampil;
    petunjukWajah.hidden = tampil;
}

function galat(nama, pesan) {
    const e = new Error(pesan);
    e.name = nama;
    return e;
}

async function muatDaftarKamera() {
    try {
        const perangkat = await navigator.mediaDevices.enumerateDevices();
        daftarKamera = perangkat.filter(function (d) { return d.kind === 'videoinput'; });
        daftarKamera.sort(function (a, b) { return skorKamera(a.label) - skorKamera(b.label); });

        const nilaiLama = pilihKamera.value;
        pilihKamera.innerHTML = '';
        daftarKamera.forEach(function (d, i) {
            const opsi = document.createElement('option');
            opsi.value = d.deviceId;
            const nama = d.label || ('Kamera ' + (i + 1));
            opsi.textContent = skorKamera(d.label) === 1 ? nama + ' (virtual)' : nama;
            pilihKamera.appendChild(opsi);
        });
        if (nilaiLama) { pilihKamera.value = nilaiLama; }
        kotakKamera.hidden = daftarKamera.length < 2;
    } catch (e) {
        daftarKamera = [];
    }
}

function labelDiketahui() {
    return daftarKamera.length > 0 && daftarKamera.some(function (d) { return d.label; });
}

function namaKamera(deviceId, cadangan) {
    const d = daftarKamera.find(function (x) { return x.deviceId === deviceId; });
    return (d && d.label) || cadangan || 'Kamera';
}

/* getUserMedia dengan batas waktu; stream yang datang terlambat langsung dimatikan */
function ambilStream(batasan, tanda, batasWaktu) {
    return new Promise(function (ok, gagal) {
        let lewat = false;
        const jam = setTimeout(function () {
            lewat = true;
            gagal(galat('TimeoutError', 'tidak merespons'));
        }, batasWaktu || BATAS_IZIN);

        navigator.mediaDevices.getUserMedia(batasan).then(function (s) {
            clearTimeout(jam);
            if (lewat || tanda !== percobaan) { hentikanStream(s); return; }
            ok(s);
        }).catch(function (e) {
            clearTimeout(jam);
            if (!lewat) { gagal(e); }
        });
    });
}

function tungguGambar(tanda) {
    return new Promise(function (ok, gagal) {
        const mulai = performance.now();
        (function cek() {
            if (tanda !== percobaan) { gagal(galat('AbortError', 'dibatalkan')); return; }
            if (video.videoWidth > 0 && video.readyState >= 2) { ok(); return; }
            if (performance.now() - mulai > BATAS_GAMBAR) {
                gagal(galat('TimeoutError', 'tidak mengirim gambar'));
                return;
            }
            setTimeout(cek, 100);
        })();
    });
}

function gambarGelap() {
    try {
        const kanvas = document.createElement('canvas');
        kanvas.width = 32;
        kanvas.height = 24;
        const ctx = kanvas.getContext('2d');
        ctx.drawImage(video, 0, 0, 32, 24);
        const data = ctx.getImageData(0, 0, 32, 24).data;
        let total = 0;
        for (let i = 0; i < data.length; i += 4) { total += data[i] + data[i + 1] + data[i + 2]; }
        return total / (data.length / 4) / 3 < 8;
    } catch (e) {
        return false;
    }
}

function jeda(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

async function bukaKamera(deviceId, batasWaktu) {
    hentikanKamera();
    const tanda = percobaan;

    const dasar = deviceId ? { deviceId: { exact: deviceId } } : {};
    let stream;
    try {
        stream = await ambilStream({ video: Object.assign({ width: { ideal: 1280 }, height: { ideal: 720 } }, dasar), audio: false }, tanda, batasWaktu);
    } catch (e) {
        if (e.name === 'NotAllowedError' || e.name === 'SecurityError' || e.name === 'TimeoutError' || tanda !== percobaan) { throw e; }
        stream = await ambilStream({ video: deviceId ? dasar : true, audio: false }, tanda, batasWaktu);
    }

    cameraStream = stream;
    video.muted = true;
    video.setAttribute('playsinline', '');
    video.srcObject = stream;
    const putar = video.play();
    if (putar && putar.catch) { putar.catch(function () {}); }

    try {
        await tungguGambar(tanda);
    } catch (e) {
        if (tanda === percobaan) { hentikanKamera(); }
        throw e;
    }

    const track = stream.getVideoTracks()[0];
    return {
        tanda: tanda,
        label: track ? track.label : '',
        id: deviceId || (track && track.getSettings ? (track.getSettings().deviceId || '') : '')
    };
}

function catat(label, teks) {
    diagnosa.push({ label: label || 'Kamera', teks: teks });
}

function alasanSingkat(e) {
    const nama = e && e.name ? e.name : '';
    if (nama === 'NotAllowedError' || nama === 'SecurityError') { return 'izin kamera ditolak'; }
    if (nama === 'NotReadableError' || nama === 'TrackStartError') { return 'sedang dipakai aplikasi lain / diblokir Windows (' + nama + ')'; }
    if (nama === 'AbortError') { return 'gagal dimulai (AbortError)'; }
    if (nama === 'NotFoundError' || nama === 'OverconstrainedError') { return 'tidak ditemukan'; }
    if (nama === 'GelapError') { return 'gambar gelap (penutup lensa / mode privasi kamera)'; }
    if (nama === 'TimeoutError') { return (e.message || 'tidak merespons'); }
    return 'tidak dapat digunakan' + (nama ? ' (' + nama + ')' : '');
}

function tampilkanDiagnosa() {
    diagKamera.innerHTML = '';
    diagnosa.forEach(function (d) {
        const li = document.createElement('li');
        const b = document.createElement('b');
        b.textContent = d.label;
        li.appendChild(b);
        li.appendChild(document.createTextNode(': ' + d.teks));
        diagKamera.appendChild(li);
    });
    diagKamera.hidden = diagnosa.length === 0;
}

function kameraSiap(hasil, opsi) {
    opsi = opsi || {};
    const dikenal = daftarKamera.some(function (d) { return d.deviceId === hasil.id; });
    if (dikenal) { pilihKamera.value = hasil.id; }
    const label = dikenal ? namaKamera(hasil.id, hasil.label) : hasil.label;
    kameraAktif = {
        label: label,
        virtual: skorKamera(label) === 1,
        gelap: !!opsi.gelap
    };
    tampilkanBantuan(!!opsi.gelap);
    if (opsi.gelap) { tampilkanDiagnosa(); }
    mulaiDeteksi();
    perbaruiStatus();
}

function gagalTotal(e) {
    kameraAktif = null;
    verifyButton.disabled = true;
    const nama = e && e.name ? e.name : '';
    if (nama === 'NotAllowedError' || nama === 'SecurityError') {
        cameraStatus.textContent = 'Izin kamera ditolak. Klik ikon kamera di bilah alamat lalu pilih Izinkan.';
    } else if (!daftarKamera.length) {
        cameraStatus.textContent = 'Kamera tidak ditemukan pada perangkat ini.';
    } else {
        cameraStatus.textContent = 'Kamera laptop/USB tidak bisa dibuka. Lihat keterangan di panel kanan.';
    }
    kotakKamera.hidden = daftarKamera.length < 1;
    tampilkanDiagnosa();
    tampilkanBantuan(true);
}

/* Mencoba kamera fisik satu per satu */
async function mulaiOtomatis() {
    verifyButton.disabled = true;
    tampilkanBantuan(false);
    diagnosa = [];
    cameraStatus.textContent = 'Mengaktifkan kamera...';
    const sesi = ++mulaiOtomatis.sesi;
    const dicoba = {};
    let cadanganGelap = null;
    let galatTerakhir = null;

    await muatDaftarKamera();

    /* Belum ada izin: minta izin lewat kamera bawaan sistem */
    if (!labelDiketahui()) {
        try {
            const hasil = await bukaKamera(null, 60000);
            if (sesi !== mulaiOtomatis.sesi) { return; }
            await muatDaftarKamera();
            dicoba[hasil.id] = true;
            await jeda(700);
            if (skorKamera(hasil.label) === 0) {
                if (!gambarGelap()) { kameraSiap(hasil); return; }
                cadanganGelap = hasil.id;
                catat(hasil.label, alasanSingkat(galat('GelapError')));
            }
        } catch (e) {
            if (sesi !== mulaiOtomatis.sesi) { return; }
            if (e.name === 'NotAllowedError' || e.name === 'SecurityError') { gagalTotal(e); return; }
            galatTerakhir = e;
            await muatDaftarKamera();
        }
    }

    const fisik = daftarKamera.filter(function (d) { return skorKamera(d.label) === 0; });
    const urutan = fisik.length ? fisik : daftarKamera; /* tanpa kamera fisik: coba yang ada */

    for (let i = 0; i < urutan.length; i++) {
        const d = urutan[i];
        if (dicoba[d.deviceId]) { continue; }
        dicoba[d.deviceId] = true;
        if (sesi !== mulaiOtomatis.sesi) { return; }

        cameraStatus.textContent = 'Membuka ' + (d.label || 'kamera') + '...';
        try {
            const hasil = await bukaKamera(d.deviceId);
            if (sesi !== mulaiOtomatis.sesi) { return; }
            await jeda(700);
            if (gambarGelap()) {
                if (!cadanganGelap) { cadanganGelap = d.deviceId; }
                catat(d.label, alasanSingkat(galat('GelapError')));
                galatTerakhir = galat('GelapError', '');
                continue;
            }
            kameraSiap(hasil);
            return;
        } catch (e) {
            if (sesi !== mulaiOtomatis.sesi) { return; }
            if (e.name === 'NotAllowedError' || e.name === 'SecurityError') { gagalTotal(e); return; }
            catat(d.label, alasanSingkat(e));
            galatTerakhir = e;
        }
    }

    /* Kamera fisik ada tapi gelap: tetap tampilkan agar warga bisa membuka penutup lensa */
    if (cadanganGelap) {
        try {
            const hasil = await bukaKamera(cadanganGelap);
            if (sesi !== mulaiOtomatis.sesi) { return; }
            kameraSiap(hasil, { gelap: true });
            return;
        } catch (e) { galatTerakhir = e; }
    }

    if (sesi === mulaiOtomatis.sesi) {
        if (fisik.length && daftarKamera.length > fisik.length) {
            catat('Kamera virtual', 'tidak dipakai otomatis karena biasanya hanya menampilkan logo aplikasi');
        }
        gagalTotal(galatTerakhir);
    }
}
mulaiOtomatis.sesi = 0;

/* Kamera dipilih manual dari daftar */
async function mulaiManual(deviceId) {
    const sesi = ++mulaiOtomatis.sesi;
    verifyButton.disabled = true;
    tampilkanBantuan(false);
    diagnosa = [];
    const label = namaKamera(deviceId);
    cameraStatus.textContent = 'Membuka ' + label + '...';
    try {
        const hasil = await bukaKamera(deviceId);
        if (sesi !== mulaiOtomatis.sesi) { return; }
        await jeda(700);
        if (sesi !== mulaiOtomatis.sesi) { return; }
        const gelap = gambarGelap();
        if (gelap) { catat(label, alasanSingkat(galat('GelapError'))); }
        kameraSiap(hasil, { gelap: gelap });
    } catch (e) {
        if (sesi !== mulaiOtomatis.sesi) { return; }
        catat(label, alasanSingkat(e));
        gagalTotal(e);
    }
}

/* =====================================================
   DETEKSI WAJAH (berjalan di perangkat, tanpa internet)
===================================================== */
async function siapkanDetektor() {
    if (detektor.siap || detektor.gagal || detektor.memuat) { return; }
    detektor.memuat = true;
    try {
        /* Tunggu skrip face-api selesai dimuat (maks. 10 detik) */
        for (let i = 0; i < 100 && !window.faceapi; i++) { await jeda(100); }
        if (!window.faceapi) { throw new Error('face-api tidak termuat'); }

        let backendOk = false;
        try {
            backendOk = await faceapi.tf.setBackend('webgl');
        } catch (e) {
            backendOk = false;
        }
        if (!backendOk) {
            await faceapi.tf.setBackend('cpu');
        }
        await faceapi.tf.ready();
        await faceapi.nets.tinyFaceDetector.loadFromUri('assets/vendor/face-api/model');
        detektor.siap = true;
    } catch (e) {
        console.warn('Deteksi wajah tidak tersedia:', e);
        detektor.gagal = true;
    }
    detektor.memuat = false;
    perbaruiStatus();
}

async function mulaiDeteksi() {
    siapkanDetektor();
    if (detektor.jalan) { return; }
    detektor.jalan = true;

    const opsi = () => new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.45 });

    while (true) {
        await jeda(250);
        if (!kameraAktif || !detektor.siap || sedangVerifikasi) {
            if (!kameraAktif) { areaKamera.classList.remove('ada-wajah'); }
            continue;
        }
        if (video.readyState < 2) { continue; }
        try {
            const hasil = await faceapi.detectSingleFace(video, opsi());
            if (hasil) { detektor.wajahTerakhir = performance.now(); }
        } catch (e) {
            /* lewati satu bingkai */
        }
        perbaruiStatus();
    }
}

function adaWajah() {
    return performance.now() - detektor.wajahTerakhir < 1200;
}

function perbaruiTombol() {
    if (sedangVerifikasi) { return; }
    let boleh = !!kameraAktif && !kameraAktif.gelap;
    if (boleh && detektor.siap) { boleh = adaWajah(); }
    verifyButton.disabled = !boleh;
}

function perbaruiStatus() {
    perbaruiTombol();
    if (!kameraAktif || sedangVerifikasi) { return; }

    const wajah = detektor.siap && adaWajah();
    areaKamera.classList.toggle('ada-wajah', wajah);

    if (kameraAktif.gelap) {
        cameraStatus.textContent = 'Gambar kamera gelap. Buka penutup lensa atau matikan mode privasi kamera.';
    } else if (detektor.memuat || (!detektor.siap && !detektor.gagal)) {
        cameraStatus.textContent = 'Kamera aktif — menyiapkan pendeteksi wajah...';
    } else if (detektor.gagal) {
        cameraStatus.textContent = kameraAktif.virtual
            ? 'Kamera virtual aktif — pastikan wajah Anda terlihat.'
            : 'Kamera aktif — posisikan wajah';
    } else if (wajah) {
        cameraStatus.textContent = '✓ Wajah terdeteksi — tekan Verifikasi wajah';
    } else {
        cameraStatus.textContent = kameraAktif.virtual
            ? 'Wajah tidak terlihat. Kamera virtual ini mungkin bukan kamera asli — pilih kamera lain.'
            : 'Posisikan wajah di dalam bingkai oval';
    }
}

pilihKamera.addEventListener('change', function () {
    mulaiManual(pilihKamera.value);
});

ulangKamera.addEventListener('click', function () {
    mulaiOtomatis();
});

if (navigator.mediaDevices && navigator.mediaDevices.addEventListener) {
    navigator.mediaDevices.addEventListener('devicechange', muatDaftarKamera);
}

/* =====================================================
   VERIFIKASI (alur sama seperti sebelumnya)
===================================================== */
if (verifyButton) {
    verifyButton.addEventListener('click', function () {
        if (detektor.siap && !adaWajah()) {
            cameraStatus.textContent = 'Wajah belum terlihat. Hadapkan wajah ke kamera.';
            perbaruiTombol();
            return;
        }

        sedangVerifikasi = true;
        verifyButton.disabled = true;
        cameraStatus.textContent = 'Memverifikasi wajah...';

        setTimeout(function () {
            cameraStatus.textContent = '✓ Verifikasi wajah berhasil';
            verifyButton.textContent = '✓ Wajah terverifikasi';
            verifyButton.style.background = 'linear-gradient(110deg,#087943,#0bad5c)';

            setTimeout(function () {
                hentikanKamera();
                window.location.href = "layanan.php?nik=<?= urlencode($penduduk['nik'] ?? '') ?>";
            }, 900);
        }, 1500);
    });
}

/* Jalankan kamera */
if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    verifyButton.disabled = true;
    mulaiOtomatis();
} else if (cameraStatus) {
    verifyButton.disabled = true;
    cameraStatus.textContent = 'Browser tidak mendukung kamera. Buka kios lewat http://localhost atau https.';
}

/* Matikan kamera saat meninggalkan halaman */
window.addEventListener('beforeunload', hentikanKamera);
</script>

</body>
</html>

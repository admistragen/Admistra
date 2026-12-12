<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_ilustrasi.php';

$error = "";
$penduduk = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nik = trim($_POST["nik"] ?? "");

    // Validasi NIK
    if ($nik === "") {

        $error = "Silakan masukkan NIK terlebih dahulu.";

    } elseif (!preg_match('/^[0-9]{16}$/', $nik)) {

        $error = "NIK harus terdiri dari 16 digit angka.";

    } else {

        // Cari NIK di database
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM penduduk WHERE nik = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $nik);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {

            header(
                "Location: data-warga.php?nik=" . urlencode($nik)
            );

            exit;

        } else {

            $error = "NIK tidak ditemukan dalam data penduduk.";

        }

        mysqli_stmt_close($stmt);
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masukkan NIK — Kios ADMISTRA</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="kios">

<?php $langkahAktif = 1; include __DIR__ . '/_awal.php'; ?>

<main class="kios-halaman">

    <section class="kepala">
        <div>
            <h1>Selamat datang 👋</h1>
            <p>Tempel kartu atau ketik NIK untuk mulai.</p>
        </div>
    </section>

    <div class="kios-isi kolom-2">

        <section class="kartu nik-kartu">
            <form method="POST" class="nik-form" id="formNik" autocomplete="off" style="display:flex;flex-direction:column;height:100%">

                <label for="nikInput">Nomor Induk Kependudukan (NIK)</label>

                <input
                    type="text"
                    id="nikInput"
                    class="nik-layar"
                    name="nik"
                    maxlength="16"
                    inputmode="numeric"
                    pattern="[0-9]{16}"
                    placeholder="Masukkan 16 digit angka"
                    value="<?= htmlspecialchars($_POST['nik'] ?? ($_GET['nik'] ?? '')) ?>"
                    required
                >

                <div class="nik-hitung">
                    <span></span>
                    <span><b id="nikJumlah">0</b> / 16 digit</span>
                </div>

                <?php if ($error): ?>
                    <div class="pesan pesan-gagal nik-salah" role="alert" style="margin-bottom:0">
                        <?= ikon('info') ?> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="papan" aria-label="Papan angka">
                    <button type="button" data-angka="1">1</button>
                    <button type="button" data-angka="2">2</button>
                    <button type="button" data-angka="3">3</button>
                    <button type="button" data-angka="4">4</button>
                    <button type="button" data-angka="5">5</button>
                    <button type="button" data-angka="6">6</button>
                    <button type="button" data-angka="7">7</button>
                    <button type="button" data-angka="8">8</button>
                    <button type="button" data-angka="9">9</button>
                    <button type="button" class="fungsi" data-aksi="kosongkan">Kosongkan</button>
                    <button type="button" data-angka="0">0</button>
                    <button type="button" class="fungsi" data-aksi="hapus" aria-label="Hapus satu angka">Hapus</button>
                </div>

                <button type="submit" class="btn btn-utama btn-penuh auth-button">
                    Lanjutkan <?= ikon('panah-kanan') ?>
                </button>

            </form>
        </section>

        <aside class="sisi-info">
            <section class="nfc-kios nfc-premium" id="nfcKartu" aria-live="polite">
                <div class="nfc-kepala">
                    <span class="nfc-label">Cara tercepat</span>
                    <span class="lencana lencana-hijau" id="nfcLencana"><span class="titik"></span> NFC siap</span>
                </div>
                <div class="nfc-ilustrasi"><?= ilustrasi_nfc() ?></div>
                <h2>Tempel e-KTP atau kartu warga</h2>
                <p id="nfcStatus">Data Anda langsung dicari.</p>
                <p id="nfcAlat" hidden style="font-size:.85em;opacity:.85;margin-top:.35em"></p>
                <button type="button" class="btn btn-putih btn-penuh" id="nfcAktifkan" hidden>
                    <?= ikon('kartu') ?> Aktifkan NFC perangkat ini
                </button>
            </section>
        </aside>

    </div>

</main>

<?php include __DIR__ . '/_akhir.php'; ?>

<script>
/* Papan angka NIK untuk layar sentuh */
(function () {
    var input = document.getElementById('nikInput');
    var jumlah = document.getElementById('nikJumlah');
    if (!input) { return; }

    function perbarui() {
        input.value = input.value.replace(/\D/g, '').slice(0, 16);
        jumlah.textContent = input.value.length;
    }

    document.querySelectorAll('.papan button').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var angka = tombol.getAttribute('data-angka');
            var aksi = tombol.getAttribute('data-aksi');

            if (angka !== null && input.value.length < 16) {
                input.value += angka;
            } else if (aksi === 'hapus') {
                input.value = input.value.slice(0, -1);
            } else if (aksi === 'kosongkan') {
                input.value = '';
            }

            perbarui();
        });
    });

    input.addEventListener('input', perbarui);
    perbarui();
})();
</script>


<script>
/* =====================================================
   NFC KIOS
   - Pembaca NFC USB (mode keyboard): kode diketik sangat cepat
     lalu Enter. Ketikan cepat ini dikenali sebagai kartu.
   - Web NFC (Chrome Android): dipakai bila perangkat mendukung.
   Kode kartu dicocokkan ke NIK lewat nfc-cek.php.
===================================================== */
(function () {
    var form = document.getElementById('formNik');
    var input = document.getElementById('nikInput');
    var kartu = document.getElementById('nfcKartu');
    var status = document.getElementById('nfcStatus');
    var lencana = document.getElementById('nfcLencana');
    var tombolWeb = document.getElementById('nfcAktifkan');
    var alatEl = document.getElementById('nfcAlat');
    var sibuk = false;

    /* Sakelar suara kios */
    var SUARA_TIT = true;      /* bunyi "tit" saat kartu dikenali */
    var SUARA_UCAPAN = true;   /* ucapan "Selamat, Anda berhasil masuk" */

    var audioCtx = null;
    function tit(frek, lama) {
        if (!SUARA_TIT) { return; }
        try {
            audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
            var osc = audioCtx.createOscillator();
            var gain = audioCtx.createGain();
            osc.type = 'square';
            osc.frequency.value = frek || 1800;
            gain.gain.value = 0.15;
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + (lama || 0.15));
        } catch (e) { /* suara tidak wajib */ }
    }

    /* Bunyi tit + ucapan, lalu jalankan lanjut(). Pengaman 5 detik bila suara gagal. */
    function suaraBerhasil(lanjut) {
        var selesai = false;
        function sekali() { if (!selesai) { selesai = true; lanjut(); } }
        setTimeout(sekali, 5000);
        tit(1800, 0.15);
        if (!SUARA_UCAPAN || !('speechSynthesis' in window)) { setTimeout(sekali, 400); return; }
        try {
            var u = new SpeechSynthesisUtterance('Selamat, Anda berhasil masuk');
            u.lang = 'id-ID';
            var suara = (window.speechSynthesis.getVoices() || []).filter(function (v) { return /^id/i.test(v.lang); })[0];
            if (suara) { u.voice = suara; }
            u.onend = sekali;
            u.onerror = sekali;
            setTimeout(function () { window.speechSynthesis.speak(u); }, 200);
        } catch (e) { setTimeout(sekali, 400); }
    }

    function tampil(keadaan, teks) {
        kartu.dataset.keadaan = keadaan;
        status.textContent = teks;
        lencana.innerHTML = '<span class="titik' + (keadaan === 'gagal' ? ' mati' : '') + '"></span> ' +
            (keadaan === 'baca' ? 'Membaca kartu' : keadaan === 'gagal' ? 'Kartu ditolak' : keadaan === 'ok' ? 'Kartu dikenali' : 'NFC siap');
    }

    function proses(kode) {
        kode = (kode || '').replace(/[^0-9a-z]/gi, '').toUpperCase();
        if (sibuk || kode.length < 4) { return; }
        sibuk = true;
        tampil('baca', 'Membaca kartu, mohon tunggu...');

        var data = new URLSearchParams();
        data.append('kode', kode);

        fetch('nfc-cek.php', { method: 'POST', body: data })
            .then(function (r) { return r.json(); })
            .then(function (hasil) {
                if (hasil.ok) {
                    tampil('ok', 'Selamat, Anda berhasil masuk. Membuka data Anda...');
                    input.value = hasil.nik;
                    input.dispatchEvent(new Event('input'));
                    suaraBerhasil(function () { form.submit(); });
                } else {
                    tit(400, 0.35);
                    tampil('gagal', hasil.pesan || 'Kartu tidak dikenali.');
                    sibuk = false;
                    setTimeout(function () { if (!sibuk) { tampil('siap', 'Data Anda langsung dicari.'); } }, 6000);
                }
            })
            .catch(function () {
                tampil('gagal', 'Gagal menghubungi server. Coba lagi atau ketik NIK.');
                sibuk = false;
            });
    }

    /* --- Pemindai ESP32 + RC522 lewat WiFi (api/nfc-scan.php) --- */
    function tanyaPemindai() {
        var jeda = 1000;
        fetch('nfc-terakhir.php', { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (h) {
                if (h.online) {
                    alatEl.hidden = false;
                    alatEl.textContent = '\u25CF ' + h.nama + ' terhubung';
                } else if (h.ada_pemindai) {
                    alatEl.hidden = false;
                    alatEl.textContent = 'Pemindai kartu belum terhubung. Anda tetap bisa mengetik NIK.';
                    jeda = 5000;
                } else {
                    alatEl.hidden = true;
                    jeda = 10000;
                }
                if (h.tap && h.tap.uid) { proses(h.tap.uid); }
            })
            .catch(function () { jeda = 10000; })
            .then(function () { setTimeout(tanyaPemindai, jeda); });
    }
    tanyaPemindai();

    /* --- Pembaca NFC USB (keyboard wedge) --- */
    var buffer = '';
    var mulai = 0;
    var terakhir = 0;
    var cadangan = null;

    document.addEventListener('keydown', function (e) {
        var kini = performance.now();

        if (e.key === 'Enter') {
            var cepat = buffer.length >= 4 && (kini - mulai) / buffer.length < 45;
            if (cepat) {
                e.preventDefault();
                if (cadangan !== null) { input.value = cadangan; input.dispatchEvent(new Event('input')); }
                proses(buffer);
            }
            buffer = '';
            cadangan = null;
            return;
        }

        if (e.key.length === 1 && /[0-9a-zA-Z:]/.test(e.key)) {
            if (kini - terakhir > 100) {
                buffer = '';
                mulai = kini;
                cadangan = input.value;
            }
            buffer += e.key;
            terakhir = kini;
        }
    }, true);

    /* --- Web NFC (perangkat dengan chip NFC) --- */
    function mulaiWebNfc() {
        var pembaca = new NDEFReader();
        return pembaca.scan().then(function () {
            tombolWeb.hidden = true;
            tampil('siap', 'NFC aktif. Tempelkan e-KTP ke bagian belakang perangkat.');

            pembaca.onreading = function (ev) {
                var kode = ev.serialNumber || '';
                (ev.message.records || []).forEach(function (rec) {
                    if (rec.recordType === 'text') {
                        var teks = new TextDecoder(rec.encoding || 'utf-8').decode(rec.data).trim();
                        if (/^\d{16}$/.test(teks)) { kode = teks; }
                    }
                });
                proses(kode);
            };

            pembaca.onreadingerror = function () {
                tampil('gagal', 'Kartu tidak terbaca. Tempelkan lebih lama.');
            };
        });
    }

    if ('NDEFReader' in window) {
        /* Coba langsung (izin sudah pernah diberikan), bila gagal tampilkan tombol */
        mulaiWebNfc().catch(function (err) {
            /* Tombol hanya perlu bila browser meminta izin; perangkat tanpa chip NFC dilewati */
            tombolWeb.hidden = !(err && err.name === 'NotAllowedError');
        });
        tombolWeb.addEventListener('click', function () {
            mulaiWebNfc().catch(function (err) { tampil('gagal', 'NFC tidak dapat diaktifkan: ' + err.message); });
        });
    }
})();
</script>

</body>
</html>

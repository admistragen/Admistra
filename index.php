<?php
/* =====================================================================
   ADMISTRA — Halaman depan (landing premium)
   - Penjelasan sistem + gambar kios
   - Masuk RESMI (database aktif) — tanpa pendaftaran, akun dari admin
   - Akses DEMO untuk juri (atur di config/demo.php)
   - Unduh aplikasi Android (APK di folder unduh/) + pasang sebagai PWA
   Panel tetap di /panel/, kios web tetap di /kios/
===================================================================== */

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ---------- Aplikasi Android (berkas di folder unduh/) ---------- */
$aplikasi = [
    'petugas' => [
        'berkas' => 'admistra-petugas.apk',
        'judul'  => 'ADMISTRA Petugas',
        'untuk'  => 'Sekdes · Kades · Admin Kabupaten',
        'ket'    => 'Pantau layanan, kelola data warga & bansos, dan unduh laporan PDF dari HP.',
    ],
    'kios' => [
        'berkas' => 'admistra-kios.apk',
        'judul'  => 'ADMISTRA Kios',
        'untuk'  => 'Tablet / perangkat kios desa',
        'ket'    => 'Layanan mandiri warga: tempel e-KTP (NFC), verifikasi wajah, lalu cetak surat.',
    ],
];
foreach ($aplikasi as $k => $a) {
    $p = __DIR__ . '/unduh/' . $a['berkas'];
    $aplikasi[$k]['ada'] = is_file($p);
    $aplikasi[$k]['ukuran'] = is_file($p) ? number_format(filesize($p) / 1048576, 1, ',', '.') . ' MB' : '';
    $aplikasi[$k]['tanggal'] = is_file($p) ? date('d M Y', filemtime($p)) : '';
}

/* ---------- Mode demo ---------- */
$demo = is_file(__DIR__ . '/config/demo.php') ? (include __DIR__ . '/config/demo.php') : [];
$demoAktif = !empty($demo['aktif']);

$tahun = date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ADMISTRA — Administrative Smart Service Transformation</title>
  <meta name="description" content="ADMISTRA: sistem informasi desa dengan kios layanan mandiri (e-KTP NFC & verifikasi wajah), data warga, data bansos, dan laporan desa dalam satu panel.">
  <meta name="theme-color" content="#050B24">
  <meta property="og:title" content="ADMISTRA — Sistem Informasi Desa">
  <meta property="og:description" content="Kios layanan surat mandiri, data warga, bansos, dan laporan desa dalam satu sistem.">
  <meta property="og:image" content="assets/img/kios-admistra.jpg">
  <link rel="icon" type="image/png" href="assets/img/favicon.png">
  <link rel="apple-touch-icon" href="assets/img/logo-admistra-192.png">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="preload" as="image" href="assets/img/kios-admistra.webp" type="image/webp">
  <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>

<div class="progres-gulir" id="progresGulir"></div>

<header class="atas" id="atas">
  <div class="wadah atas-isi">
    <a href="#beranda" class="merek"><img src="assets/img/logo-admistra-192.png" alt=""><span>ADMISTRA</span></a>
    <nav class="nav" id="nav">
      <a href="#beranda" class="aktif">Beranda</a>
      <a href="#masuk">Masuk &amp; Demo</a>
      <a href="#alur">Alur kios</a>
      <a href="#fitur">Fitur</a>
      <a href="#peran">Untuk siapa?</a>
      <a href="#aplikasi">Aplikasi Android</a>
      <a href="#tanya">Tanya jawab</a>
    </nav>
    <a href="#masuk" class="tombol utama kecil atas-masuk">Masuk <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    <button class="menu-hp" id="menuHp" aria-label="Buka menu"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  </div>
</header>

<main>
  <!-- ================= HERO ================= -->
  <section class="hero" id="beranda">
    <div class="hero-latar" aria-hidden="true">
      <span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span>
      <span class="kisi"></span>
    </div>

    <div class="wadah hero-isi">
      <div class="hero-teks">
        <span class="lencana gelap animasi-masuk" style="--t:.05s"><i></i> Administrative Smart Service Transformation</span>
        <h1 class="animasi-masuk" style="--t:.15s">Surat desa selesai<br><span class="putar" id="kataPutar">dalam hitungan menit.</span></h1>
        <p class="lead animasi-masuk" style="--t:.3s">ADMISTRA menghadirkan <b>kios layanan mandiri</b> di balai desa: warga cukup menempelkan e-KTP, verifikasi wajah, pilih surat, dan surat langsung tercetak. Semua tercatat rapi di panel Sekretaris Desa, Kepala Desa, dan Admin Kabupaten.</p>
        <div class="hero-aksi animasi-masuk" style="--t:.45s">
          <a href="#masuk" class="tombol utama besar">Masuk ke sistem <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
          <?php if ($demoAktif): ?>
          <a href="#demo" class="tombol kaca besar"><svg viewBox="0 0 24 24"><path d="M8 5.5v13l10.5-6.5z"/></svg> Coba demo</a>
          <?php endif; ?>
          <a href="#aplikasi" class="tombol kaca besar"><svg viewBox="0 0 24 24"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18h2"/></svg> Aplikasi Android</a>
        </div>
        <div class="hero-angka animasi-masuk" style="--t:.6s">
          <div><b data-hitung="11">0</b><small>Template surat resmi</small></div>
          <div><b data-hitung="4">0</b><small>Peran pengguna</small></div>
          <div><b data-hitung="2">0</b><small>Aplikasi Android</small></div>
          <div><b data-hitung="6">0</b><small>Program bansos tercatat</small></div>
        </div>
      </div>

      <div class="hero-kios" id="heroKios">
        <div class="kios-cahaya" aria-hidden="true"></div>
        <picture>
          <source srcset="assets/img/kios-admistra.webp" type="image/webp">
          <img src="assets/img/kios-admistra.jpg" alt="Kios layanan mandiri ADMISTRA dengan layar sentuh, kamera, dan printer surat" class="kios-gambar" width="1023" height="1537">
        </picture>
        <div class="chip c1"><span class="ubin-kecil w-sian"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2.5"/><path d="M7 10h4M7 14h6"/></svg></span><div><b>e-KTP terbaca</b><small>Data warga ditemukan</small></div></div>
        <div class="chip c2"><span class="ubin-kecil w-hijau"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span><div><b>Wajah terverifikasi</b><small>Kamera kios</small></div></div>
        <div class="chip c3"><span class="ubin-kecil w-biru"><svg viewBox="0 0 24 24"><path d="M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg></span><div><b>Surat dicetak</b><small>Keterangan Domisili</small></div></div>
      </div>
    </div>

    <div class="pita" aria-hidden="true">
      <div class="pita-isi">
        <?php $surat = ['Keterangan Domisili', 'Keterangan Usaha', 'Keterangan Tidak Mampu', 'Pengantar SKCK', 'Keterangan Belum Menikah', 'Pengantar KTP & KK', 'Keterangan Kelahiran', 'Keterangan Kematian', 'Keterangan Penghasilan', 'Keterangan Kehilangan', 'Keterangan Pindah'];
        for ($u = 0; $u < 2; $u++) foreach ($surat as $s) echo '<span><i></i>Surat ' . h($s) . '</span>'; ?>
      </div>
    </div>
  </section>

  <!-- ================= MASUK & DEMO ================= -->
  <section class="bagian masuk-bagian" id="masuk">
    <div class="wadah">
      <div class="judul-bagian tengah muncul">
        <span class="label-bagian">Masuk</span>
        <h2>Satu pintu masuk, <span>semua peran.</span></h2>
        <p>Petugas masuk dengan akun resmi dari admin. Juri dan pengunjung dapat mencoba setiap bagian sistem lewat akses demo.</p>
      </div>

      <div class="masuk-grid <?= $demoAktif ? '' : 'tunggal' ?>">
        <!-- Masuk resmi -->
        <div class="kartu-masuk muncul" id="kartuMasuk">
          <div class="km-kepala">
            <img src="assets/img/logo-admistra-192.png" alt="">
            <div>
              <span class="pil-hidup"><i></i> Terhubung ke database</span>
              <h3>Masuk resmi</h3>
              <p>Sekretaris Desa · Kepala Desa · Admin Kabupaten</p>
            </div>
          </div>

          <div id="sudahMasuk" class="sudah-masuk" hidden>
            <div class="avatar" id="smAvatar">A</div>
            <div class="sm-teks"><b id="smNama">Pengguna</b><small id="smPeran">Petugas</small></div>
            <a href="panel/#/beranda" class="tombol utama penuh">Lanjut ke panel <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
            <button type="button" class="tombol garis penuh" id="gantiAkun">Masuk dengan akun lain</button>
          </div>

          <form id="formMasuk" autocomplete="on" novalidate>
            <label class="isian">
              <span>Nama pengguna</span>
              <div class="kolom"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                <input name="username" autocomplete="username" placeholder="Nama pengguna dari admin" required></div>
            </label>
            <label class="isian">
              <span>Kata sandi</span>
              <div class="kolom"><svg viewBox="0 0 24 24"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg>
                <input name="password" type="password" autocomplete="current-password" placeholder="••••••••" required>
                <button type="button" class="lihat-sandi" id="lihatSandi" aria-label="Tampilkan kata sandi"><svg viewBox="0 0 24 24"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
            </label>
            <div id="galat" class="galat" role="alert" hidden></div>
            <button class="tombol utama penuh" id="tombolMasuk">Masuk <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
            <div class="km-info">
              <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.5"/></svg>
              <p><b>Tidak ada pendaftaran.</b> Akun dibuat oleh Admin Kabupaten. Lupa kata sandi? Hubungi admin Anda untuk mengatur ulang.</p>
            </div>
          </form>
        </div>

        <?php if ($demoAktif): ?>
        <!-- Akses demo -->
        <div class="demo muncul" id="demo">
          <div class="demo-kepala">
            <div>
              <span class="label-demo">Akses demo · Untuk juri</span>
              <h3>Coba setiap bagian sistem</h3>
              <p>Pilih peran di bawah. Akun demo memakai data contoh <b>Pekon Demo ADMISTRA</b>.</p>
            </div>
          </div>

          <div class="tab-demo" role="tablist">
            <button role="tab" class="aktif" data-tab="kios">Kios warga</button>
            <button role="tab" data-tab="sekdes">Sekdes</button>
            <button role="tab" data-tab="kades">Kades</button>
            <button role="tab" data-tab="pusat">Admin</button>
          </div>

          <div class="panel-demo aktif" data-panel="kios">
            <div class="pd-judul"><span class="ubin w-sian"><svg viewBox="0 0 24 24"><rect x="5" y="2.5" width="14" height="19" rx="2.5"/><path d="M9 18h6M9 7h6M9 11h6"/></svg></span>
              <div><b>Website Kios (layanan warga)</b><small>Tanpa akun — warga cukup memakai NIK</small></div></div>
            <ol class="pd-langkah">
              <li>Masukkan NIK demo di bawah (sudah terisi otomatis).</li>
              <li>Periksa data diri warga.</li>
              <li>Izinkan kamera, lalu tekan <b>Verifikasi wajah</b>.</li>
              <li>Pilih <b>Buat surat</b> atau <b>Informasi bantuan</b>.</li>
              <li>Isi keperluan, lihat pratinjau, lalu cetak surat.</li>
            </ol>
            <div class="kredensial"><span>NIK demo</span><code><?= h($demo['nik_kios'] ?? '') ?></code><button type="button" class="salin" data-salin="<?= h($demo['nik_kios'] ?? '') ?>">Salin</button></div>
            <a href="kios/?nik=<?= urlencode($demo['nik_kios'] ?? '') ?>" target="_blank" rel="noopener" class="tombol utama penuh">Buka website kios <svg viewBox="0 0 24 24"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg></a>
          </div>

          <?php
          $demoPeran = [
              'sekdes' => ['Sekretaris Desa', 'w-biru', 'Mengelola layanan surat harian desa', ['Cetak surat manual untuk warga', 'Ubah template surat resmi', 'Kelola data warga & data bansos', 'Lihat riwayat surat & laporan'], '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>'],
              'kades'  => ['Kepala Desa', 'w-ungu', 'Memantau pelayanan & mengambil keputusan', ['Pantau layanan surat hari ini', 'Lihat surat yang dicetak', 'Cek status kios & petugas', 'Laporan & statistik desa'], '<path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>'],
              'pusat'  => ['Admin Kabupaten', 'w-hijau', 'Mengelola banyak desa sekaligus', ['Kelola desa & akun petugas', 'Aktifkan kios & pemindai NFC', 'Data penduduk & bansos lintas desa', 'Jejak audit seluruh aktivitas'], '<path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6"/>'],
          ];
          foreach ($demoPeran as $kode => [$judul, $warna, $ket, $poin, $ikon]):
              $akun = $demo['akun'][$kode] ?? null; if (!$akun) continue; ?>
          <div class="panel-demo" data-panel="<?= $kode ?>">
            <div class="pd-judul"><span class="ubin <?= $warna ?>"><svg viewBox="0 0 24 24"><?= $ikon ?></svg></span>
              <div><b>Website <?= h($judul) ?></b><small><?= h($ket) ?></small></div></div>
            <ul class="pd-poin"><?php foreach ($poin as $p) echo '<li>' . h($p) . '</li>'; ?></ul>
            <div class="kredensial"><span>Pengguna</span><code><?= h($akun['username']) ?></code><button type="button" class="salin" data-salin="<?= h($akun['username']) ?>">Salin</button></div>
            <div class="kredensial"><span>Kata sandi</span><code><?= h($akun['password']) ?></code><button type="button" class="salin" data-salin="<?= h($akun['password']) ?>">Salin</button></div>
            <button type="button" class="tombol utama penuh masuk-demo" data-u="<?= h($akun['username']) ?>" data-p="<?= h($akun['password']) ?>">Masuk sebagai <?= h($judul) ?> <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
            <div class="galat galat-demo" hidden></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ================= ALUR KIOS (interaktif) ================= -->
  <section class="bagian gelap" id="alur">
    <div class="wadah">
      <div class="judul-bagian tengah muncul">
        <span class="label-bagian terang">Alur layanan kios</span>
        <h2>Lima langkah, <span>surat di tangan.</span></h2>
        <p>Warga melayani dirinya sendiri di kios. Petugas cukup memantau dari panel.</p>
      </div>
      <div class="alur">
        <ol class="alur-daftar" id="alurDaftar">
          <li class="aktif"><span class="no">1</span><div><b>Tempel e-KTP atau ketik NIK</b><small>Data warga langsung dicari dari database desa.</small></div><i class="garis-waktu"></i></li>
          <li><span class="no">2</span><div><b>Periksa data diri</b><small>Nama, alamat, dan data KTP tampil untuk dicek.</small></div><i class="garis-waktu"></i></li>
          <li><span class="no">3</span><div><b>Verifikasi wajah</b><small>Kamera kios memastikan warga hadir langsung.</small></div><i class="garis-waktu"></i></li>
          <li><span class="no">4</span><div><b>Pilih layanan</b><small>Buat surat atau cek informasi bantuan sosial.</small></div><i class="garis-waktu"></i></li>
          <li><span class="no">5</span><div><b>Cetak surat</b><small>Surat resmi bernomor tercetak &amp; masuk riwayat.</small></div><i class="garis-waktu"></i></li>
        </ol>
        <div class="layar-kios" aria-hidden="true">
          <div class="lk-bingkai">
            <div class="lk-atas"><img src="assets/img/logo-admistra-192.png" alt=""><b>ADMISTRA</b><span id="lkJam">09:30</span></div>
            <div class="lk-isi">
              <div class="lk-adegan aktif" data-adegan="1">
                <div class="nfc-gelombang"><span></span><span></span><span></span><div class="ktp">e-KTP</div></div>
                <b>Tempel e-KTP Anda</b><small>atau ketik NIK</small>
                <div class="nik-ketik"><span id="nikKetik"></span><i></i></div>
              </div>
              <div class="lk-adegan" data-adegan="2">
                <b class="kiri">Periksa data diri</b>
                <div class="data-baris"><small>Nama</small><span>Andi Pratama</span></div>
                <div class="data-baris"><small>NIK</small><span>1810 9999 0101 0001</span></div>
                <div class="data-baris"><small>Alamat</small><span>Dusun I, RT 001/RW 001</span></div>
                <div class="data-baris"><small>Pekerjaan</small><span>Wiraswasta</span></div>
                <div class="lk-tombol">Data sudah benar</div>
              </div>
              <div class="lk-adegan" data-adegan="3">
                <div class="oval-wajah"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="4"/><path d="M5 20c1.5-3.5 4-5 7-5s5.5 1.5 7 5"/></svg><span class="pindai"></span></div>
                <b>Hadapkan wajah ke kamera</b><small class="hijau">✓ Wajah terverifikasi</small>
              </div>
              <div class="lk-adegan" data-adegan="4">
                <b class="kiri">Pilih layanan</b>
                <div class="lk-menu pilih"><span class="w-biru"></span>Buat surat<i>›</i></div>
                <div class="lk-menu"><span class="w-hijau"></span>Informasi bantuan<i>›</i></div>
                <div class="lk-menu"><span class="w-ungu"></span>Cek permohonan<i>›</i></div>
              </div>
              <div class="lk-adegan" data-adegan="5">
                <div class="kertas"><i class="kop"></i><b>SURAT KETERANGAN DOMISILI</b><small>Nomor: 470/012/DEMO/<?= $tahun ?></small><i></i><i></i><i class="pendek"></i><i></i></div>
                <b>Surat sedang dicetak…</b><small>Silakan ambil di bawah layar</small>
              </div>
            </div>
          </div>
          <div class="lk-printer"><span></span></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= FITUR (bento) ================= -->
  <section class="bagian" id="fitur">
    <div class="wadah">
      <div class="judul-bagian muncul">
        <div><span class="label-bagian">Fitur</span>
        <h2>Pelayanan rapi,<br><span>warga terlayani.</span></h2></div>
        <p>Semua kebutuhan administrasi desa dalam satu sistem — dari warga datang ke kios sampai laporan bulanan untuk kabupaten.</p>
      </div>
      <div class="bento">
        <article class="kartu-fitur besar sorot muncul">
          <div class="ubin w-biru"><svg viewBox="0 0 24 24"><rect x="5" y="2.5" width="14" height="19" rx="2.5"/><path d="M9 18h6M9 7h6M9 11h6"/></svg></div>
          <h3>Kios layanan mandiri</h3>
          <p>Warga memilih sendiri surat yang dibutuhkan — domisili, SKTM, pengantar SKCK, keterangan usaha, dan lainnya — lalu langsung dicetak tanpa menunggu petugas.</p>
          <div class="mini-surat"><span>Domisili</span><span>SKTM</span><span>SKCK</span><span>Usaha</span><span>Kelahiran</span><span>+6</span></div>
        </article>
        <article class="kartu-fitur sorot muncul"><div class="ubin w-sian"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2.5"/><path d="M7 10h4M7 14h6M16.5 10.5c.8.8.8 2.2 0 3"/></svg></div>
          <h3>e-KTP (NFC) &amp; wajah</h3><p>Tempel e-KTP, data langsung ditemukan. Kamera memastikan warga hadir langsung.</p></article>
        <article class="kartu-fitur sorot muncul"><div class="ubin w-ungu"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg></div>
          <h3>Template surat resmi</h3><p>Kop desa, kode klasifikasi arsip, dan nomor surat terisi otomatis.</p></article>
        <article class="kartu-fitur sorot muncul"><div class="ubin w-hijau"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5.5 6.5-5.5s5.5 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14.5c2.2 0 3.8 1.5 4.5 4"/></svg></div>
          <h3>Data warga &amp; bansos</h3><p>PKH, BPNT, BLT, PBI-JK, PIP, dan desil kesejahteraan dalam satu tempat.</p></article>
        <article class="kartu-fitur sorot muncul"><div class="ubin w-kuning"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/></svg></div>
          <h3>Laporan &amp; statistik</h3><p>Grafik layanan dan laporan bulanan yang bisa diunduh sebagai PDF.</p></article>
        <article class="kartu-fitur lebar sorot muncul"><div class="ubin w-merah"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></div>
          <div><h3>Aman &amp; terpantau</h3><p>Hak akses per peran, kios harus diaktivasi admin, sesi bisa dicabut, dan jejak audit untuk setiap aktivitas penting.</p></div></article>
      </div>
    </div>
  </section>

  <!-- ================= PERAN ================= -->
  <section class="bagian latar-lembut" id="peran">
    <div class="wadah">
      <div class="judul-bagian tengah muncul">
        <span class="label-bagian">Untuk siapa?</span>
        <h2>Satu sistem, <span>empat pengguna.</span></h2>
        <p>Setiap peran melihat menu yang sesuai tugasnya — di web maupun di aplikasi Android.</p>
      </div>
      <div class="grid-peran">
        <article class="kartu-peran muncul"><span class="nomor">01</span><h3>Warga</h3><p>Datang ke kios desa, tempel e-KTP, pilih surat, dan cek informasi bantuan tanpa antre lama.</p></article>
        <article class="kartu-peran muncul"><span class="nomor">02</span><h3>Sekretaris Desa</h3><p>Cetak surat manual, kelola template, data warga &amp; bansos, serta riwayat surat.</p></article>
        <article class="kartu-peran muncul"><span class="nomor">03</span><h3>Kepala Desa</h3><p>Pantau layanan harian, surat yang dicetak, status kios &amp; petugas, dan laporan desa.</p></article>
        <article class="kartu-peran muncul"><span class="nomor">04</span><h3>Admin Kabupaten</h3><p>Kelola banyak desa, buat akun petugas, aktifkan kios &amp; pemindai NFC, dan lihat jejak audit.</p></article>
      </div>
    </div>
  </section>

  <!-- ================= TAMPILAN PANEL ================= -->
  <section class="bagian" id="tampilan">
    <div class="wadah">
      <div class="judul-bagian tengah muncul">
        <span class="label-bagian">Panel</span>
        <h2>Lihat <span>tampilannya.</span></h2>
        <p>Panel web dan aplikasi HP memakai gaya yang sama, jadi petugas tidak perlu belajar dua kali.</p>
      </div>
      <div class="mockup-wadah">
      <div class="mockup" id="mockup">
        <aside class="mk-sisi">
          <div class="mk-merek"><img src="assets/img/logo-admistra-192.png" alt=""><b>ADMISTRA</b></div>
          <small>MENU UTAMA</small>
          <i class="aktif">Beranda</i><i>Cetak manual</i><i>Template surat</i><i>Data warga</i><i>Data bansos</i><i>Laporan &amp; statistik</i>
          <small>ARSIP</small><i>Riwayat surat</i>
        </aside>
        <div class="mk-utama">
          <div class="mk-atas"><div><b>Selamat pagi, Sekretaris Desa</b><small>Ringkasan layanan hari ini</small></div><span class="mk-av">SD</span></div>
          <div class="mk-stat">
            <div class="w-biru"><small>Surat hari ini</small><b>24</b></div>
            <div class="w-hijau"><small>Warga dilayani</small><b>19</b></div>
            <div class="w-kuning"><small>Kios aktif</small><b>2</b></div>
            <div class="w-ungu"><small>Penerima bansos</small><b>312</b></div>
          </div>
          <div class="mk-bawah">
            <div class="mk-grafik"><b>Layanan 7 hari terakhir</b>
              <svg viewBox="0 0 300 110" preserveAspectRatio="none"><defs><linearGradient id="g" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#1A5CF5" stop-opacity=".25"/><stop offset="1" stop-color="#1A5CF5" stop-opacity="0"/></linearGradient></defs>
                <path d="M0 90 C30 85 45 70 75 72 S120 40 150 45 195 80 225 60 270 18 300 22 V110 H0Z" fill="url(#g)"/>
                <path class="garis-grafik" d="M0 90 C30 85 45 70 75 72 S120 40 150 45 195 80 225 60 270 18 300 22" fill="none" stroke="#1A5CF5" stroke-width="2.5"/></svg>
            </div>
            <div class="mk-daftar"><b>Surat terbaru</b>
              <p><span class="w-biru"></span>Surat Keterangan Domisili<small>08.12</small></p>
              <p><span class="w-hijau"></span>SKTM<small>08.40</small></p>
              <p><span class="w-ungu"></span>Pengantar SKCK<small>09.05</small></p>
              <p><span class="w-kuning"></span>Keterangan Usaha<small>09.31</small></p>
            </div>
          </div>
        </div>
      </div>
      </div>
      <p class="catatan-kecil">Ilustrasi tampilan. Angka hanya contoh.</p>
    </div>
  </section>

  <!-- ================= APLIKASI ANDROID ================= -->
  <section class="bagian" id="aplikasi">
    <div class="wadah">
      <div class="kotak-aplikasi muncul">
        <div class="ka-atas">
          <div class="ka-teks">
            <span class="lencana terang"><i></i> Aplikasi Android</span>
            <h2>ADMISTRA di genggaman.</h2>
            <p>Dua aplikasi asli Android: satu untuk petugas, satu untuk perangkat kios. Akun sama dengan website.</p>
          </div>
          <div class="ka-qr" id="kaQr" hidden>
            <div id="qrKotak"></div>
            <small>Pindai untuk membuka<br>halaman ini di HP</small>
          </div>
        </div>

        <div class="grid-apk">
          <?php foreach ($aplikasi as $kode => $a): ?>
          <div class="kartu-apk">
            <div class="apk-kepala">
              <div class="apk-ikon"><img src="assets/img/logo-admistra-192.png" alt=""><span><?= $kode === 'kios' ? 'K' : 'P' ?></span></div>
              <div><b><?= h($a['judul']) ?></b><small><?= h($a['untuk']) ?></small></div>
            </div>
            <p><?= h($a['ket']) ?></p>
            <?php if ($a['ada']): ?>
              <a href="unduh/<?= h($a['berkas']) ?>" class="tombol putih penuh" download>
                <svg viewBox="0 0 24 24"><path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/></svg>
                <span>Unduh APK<small><?= h($a['ukuran']) ?> · <?= h($a['tanggal']) ?></small></span>
              </a>
            <?php else: ?>
              <div class="apk-segera">Berkas APK belum diunggah ke folder <code>unduh/</code></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="ka-bawah">
          <div class="ka-server">
            <b>Setelah aplikasi terpasang</b>
            <p>Buka <b>Alamat server</b> di aplikasi, lalu isi alamat berikut:</p>
            <div class="kredensial terang"><code id="alamatServer">…</code><button type="button" class="salin" id="salinServer">Salin</button></div>
            <small>Aplikasi Kios perlu diaktivasi dengan kode kios &amp; PIN dari Admin Kabupaten. Bila Android meminta, izinkan "Instal dari sumber ini".</small>
          </div>
          <div class="ka-pwa">
            <b>Tanpa unduh APK?</b>
            <p>Pasang panel web langsung dari peramban sebagai aplikasi.</p>
            <button type="button" class="tombol garis-putih" id="tombolPasang"><svg viewBox="0 0 24 24"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M12 7v6M9.5 10.5 12 13l2.5-2.5"/></svg><span>Pasang aplikasi web</span></button>
            <div class="ka-panduan" id="panduanPasang" hidden>
              <ol><li>Buka halaman ini di <b>Chrome</b>.</li><li>Ketuk menu <b>⋮</b> di kanan atas.</li><li>Pilih <b>Instal aplikasi</b> / <b>Tambahkan ke layar utama</b>.</li></ol>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= TANYA JAWAB ================= -->
  <section class="bagian latar-lembut" id="tanya">
    <div class="wadah sempit">
      <div class="judul-bagian tengah muncul"><span class="label-bagian">Tanya jawab</span><h2>Ada <span>pertanyaan?</span></h2></div>
      <details class="muncul" open><summary>Bagaimana cara mendapatkan akun?</summary><p>ADMISTRA tidak memiliki pendaftaran terbuka. Akun Sekretaris Desa dan Kepala Desa dibuat oleh Admin Kabupaten agar hanya petugas resmi yang bisa mengakses data warga.</p></details>
      <details class="muncul"><summary>Apa bedanya akses demo dan masuk resmi?</summary><p>Masuk resmi memakai akun petugas sungguhan. Akses demo memakai akun contoh dengan data fiktif “Pekon Demo ADMISTRA” agar sistem bisa dicoba tanpa mengganggu data desa.</p></details>
      <details class="muncul"><summary>Apakah warga perlu akun?</summary><p>Tidak. Warga cukup datang ke kios desa dan menempelkan e-KTP atau mengetik NIK.</p></details>
      <details class="muncul"><summary>Apakah akun web sama dengan aplikasi Android?</summary><p>Ya. Satu akun bisa dipakai di panel web dan aplikasi ADMISTRA Petugas.</p></details>
      <details class="muncul"><summary>Saya lupa kata sandi, apa yang harus dilakukan?</summary><p>Hubungi Admin Kabupaten untuk mengatur ulang kata sandi.</p></details>
    </div>
  </section>
</main>

<footer class="kaki">
  <div class="wadah kaki-isi">
    <div class="merek"><img src="assets/img/logo-admistra-192.png" alt=""><span>ADMISTRA</span></div>
    <p>Administrative Smart Service Transformation · © <?= $tahun ?></p>
    <nav><a href="#masuk">Masuk</a><a href="#alur">Alur kios</a><a href="#aplikasi">Aplikasi</a><a href="kios/">Kios web</a></nav>
  </div>
</footer>

<div class="toast" id="toast" role="status"></div>
<script src="assets/js/landing.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer onload="window.buatQr && buatQr()"></script>
</body>
</html>

/* =====================================================================
   ADMISTRA — Halaman depan: masuk resmi, akses demo, animasi, pasang app
   Sesi disimpan dengan kunci yang sama seperti panel (admistra_token /
   admistra_pengguna), jadi setelah masuk langsung diarahkan ke panel.
===================================================================== */
'use strict';

(() => {
  const API = 'api/index.php';
  const PERAN = { sekdes: 'Sekretaris Desa', admin: 'Sekretaris Desa', kades: 'Kepala Desa', admin_pusat: 'Admin Kabupaten' };
  const hemat = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  const simpan = {
    get token() { try { return localStorage.getItem('admistra_token'); } catch { return null; } },
    set token(v) { try { v ? localStorage.setItem('admistra_token', v) : localStorage.removeItem('admistra_token'); } catch { /* abaikan */ } },
    get pengguna() { try { return JSON.parse(localStorage.getItem('admistra_pengguna') || 'null'); } catch { return null; } },
    set pengguna(v) { try { v ? localStorage.setItem('admistra_pengguna', JSON.stringify(v)) : localStorage.removeItem('admistra_pengguna'); } catch { /* abaikan */ } },
  };

  function infoPeramban() {
    const ua = navigator.userAgent;
    const b = /Edg\//.test(ua) ? 'Edge' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : 'Peramban';
    const os = /Windows/.test(ua) ? 'Windows' : /Android/.test(ua) ? 'Android' : /Mac OS/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : '';
    return `Web · ${b}${os ? ' di ' + os : ''}`;
  }

  let waktuToast;
  function toast(pesan) {
    const t = $('#toast');
    t.textContent = pesan;
    t.classList.add('tampil');
    clearTimeout(waktuToast);
    waktuToast = setTimeout(() => t.classList.remove('tampil'), 2200);
  }

  /** Kirim permintaan masuk ke API; mengembalikan data atau melempar galat */
  async function masuk(username, password) {
    let res, j;
    try {
      res = await fetch(`${API}?r=auth/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ username, password, aplikasi: 'web', perangkat_info: infoPeramban() }),
      });
    } catch {
      throw new Error('Tidak bisa terhubung ke server. Periksa koneksi internet Anda.');
    }
    try { j = await res.json(); } catch { throw new Error(`Balasan server tidak valid (${res.status}).`); }
    if (!j.ok) throw new Error(j.pesan || 'Gagal masuk.');
    simpan.token = j.data.token;
    simpan.pengguna = j.data.pengguna;
    return j.data;
  }

  /* ---------------- Masuk resmi ---------------- */
  const form = $('#formMasuk');
  const galat = $('#galat');
  const tombol = $('#tombolMasuk');
  const kotakSudah = $('#sudahMasuk');

  const tampilGalat = (el, pesan) => { el.textContent = pesan; el.hidden = !pesan; };

  function tampilSudahMasuk(p) {
    form.hidden = true;
    kotakSudah.hidden = false;
    const nama = p.nama || p.username || 'Pengguna';
    $('#smNama').textContent = nama;
    $('#smPeran').textContent = [p.jabatan || PERAN[p.role] || 'Petugas', p.desa_nama].filter(Boolean).join(' · ');
    $('#smAvatar').textContent = nama.split(/\s+/).map((k) => k[0]).slice(0, 2).join('').toUpperCase();
  }
  if (simpan.token && simpan.pengguna) tampilSudahMasuk(simpan.pengguna);

  async function keluarDulu() {
    const token = simpan.token;
    if (token) {
      try { await fetch(`${API}?r=auth/keluar`, { method: 'POST', headers: { 'X-Admistra-Token': token, 'Content-Type': 'application/json' }, body: '{}' }); } catch { /* abaikan */ }
    }
    simpan.token = null; simpan.pengguna = null;
  }

  $('#gantiAkun').addEventListener('click', async () => {
    await keluarDulu();
    kotakSudah.hidden = true; form.hidden = false;
    form.username.focus();
  });

  $('#lihatSandi').addEventListener('click', (e) => {
    const b = e.currentTarget;
    const lihat = form.password.type === 'password';
    form.password.type = lihat ? 'text' : 'password';
    b.classList.toggle('aktif', lihat);
    b.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    tampilGalat(galat, '');
    const username = form.username.value.trim();
    const password = form.password.value;
    if (!username || !password) { tampilGalat(galat, 'Isi nama pengguna dan kata sandi.'); return; }
    const asli = tombol.innerHTML;
    tombol.disabled = true;
    tombol.textContent = 'Memeriksa…';
    try {
      await masuk(username, password);
      tombol.textContent = 'Berhasil, membuka panel…';
      location.href = 'panel/#/beranda';
    } catch (err) {
      tampilGalat(galat, err.message);
      tombol.disabled = false;
      tombol.innerHTML = asli;
    }
  });

  /* ---------------- Akses demo ---------------- */
  const demo = $('#demo');
  if (demo) {
    $$('.tab-demo button', demo).forEach((b) => b.addEventListener('click', () => {
      $$('.tab-demo button', demo).forEach((x) => x.classList.toggle('aktif', x === b));
      $$('.panel-demo', demo).forEach((p) => p.classList.toggle('aktif', p.dataset.panel === b.dataset.tab));
    }));

    $$('.masuk-demo', demo).forEach((b) => b.addEventListener('click', async () => {
      const g = b.parentElement.querySelector('.galat-demo');
      tampilGalat(g, '');
      const asli = b.innerHTML;
      b.disabled = true;
      b.textContent = 'Masuk ke demo…';
      try {
        await keluarDulu();
        await masuk(b.dataset.u, b.dataset.p);
        b.textContent = 'Berhasil, membuka panel…';
        location.href = 'panel/#/beranda';
      } catch (err) {
        tampilGalat(g, err.message + ' (Pastikan akun demo sudah diimpor ke database.)');
        b.disabled = false;
        b.innerHTML = asli;
      }
    }));
  }

  /* ---------------- Salin teks ---------------- */
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('.salin');
    if (!b) return;
    const teks = b.dataset.salin ?? $('#alamatServer').textContent;
    try { await navigator.clipboard.writeText(teks); } catch {
      const t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); } catch { /* abaikan */ }
      t.remove();
    }
    toast('Disalin: ' + teks);
  });

  /* ---------------- Header, menu, progres gulir ---------------- */
  const atas = $('#atas');
  const nav = $('#nav');
  const progres = $('#progresGulir');
  const gulir = () => {
    atas.classList.toggle('gulir', scrollY > 30);
    const maks = document.documentElement.scrollHeight - innerHeight;
    progres.style.transform = `scaleX(${maks > 0 ? scrollY / maks : 0})`;
  };
  addEventListener('scroll', gulir, { passive: true });
  gulir();

  $('#menuHp').addEventListener('click', () => nav.classList.toggle('buka'));
  $$('a', nav).forEach((a) => a.addEventListener('click', () => nav.classList.remove('buka')));

  const tautan = $$('a', nav);
  const bagian = tautan.map((a) => document.querySelector(a.getAttribute('href'))).filter(Boolean);
  const pengamatNav = new IntersectionObserver((entri) => entri.forEach((en) => {
    if (en.isIntersecting) tautan.forEach((a) => a.classList.toggle('aktif', a.getAttribute('href') === '#' + en.target.id));
  }), { rootMargin: '-45% 0px -50% 0px' });
  bagian.forEach((b) => pengamatNav.observe(b));

  /* ---------------- Muncul saat digulir (bertahap) ---------------- */
  const grupTunda = new Map();
  $$('.muncul').forEach((el) => {
    const induk = el.parentElement;
    const n = grupTunda.get(induk) || 0;
    grupTunda.set(induk, n + 1);
    el.style.setProperty('--tunda', `${Math.min(n, 6) * 0.08}s`);
  });
  const pengamatMuncul = new IntersectionObserver((entri) => entri.forEach((en) => {
    if (en.isIntersecting) { en.target.classList.add('tampak'); pengamatMuncul.unobserve(en.target); }
  }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  $$('.muncul').forEach((el) => pengamatMuncul.observe(el));

  /* ---------------- Kata berganti di judul ---------------- */
  const kata = ['dalam hitungan menit.', 'tanpa antre panjang.', 'langsung tercetak.', 'tercatat otomatis.'];
  const elKata = $('#kataPutar');
  if (elKata && !hemat) {
    let i = 0;
    setInterval(() => {
      elKata.classList.add('ganti');
      setTimeout(() => { i = (i + 1) % kata.length; elKata.textContent = kata[i]; elKata.classList.remove('ganti'); }, 450);
    }, 3200);
  }

  /* ---------------- Angka menghitung naik ---------------- */
  const pengamatAngka = new IntersectionObserver((entri) => entri.forEach((en) => {
    if (!en.isIntersecting) return;
    const el = en.target; const akhir = +el.dataset.hitung; const mulai = performance.now();
    const langkah = (t) => {
      const p = Math.min((t - mulai) / 1400, 1);
      el.textContent = Math.round(akhir * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(langkah);
    };
    hemat ? (el.textContent = akhir) : requestAnimationFrame(langkah);
    pengamatAngka.unobserve(el);
  }), { threshold: 0.5 });
  $$('[data-hitung]').forEach((el) => pengamatAngka.observe(el));

  /* ---------------- Sorot kartu mengikuti kursor ---------------- */
  $$('.sorot').forEach((k) => k.addEventListener('pointermove', (e) => {
    const r = k.getBoundingClientRect();
    k.style.setProperty('--mx', `${e.clientX - r.left}px`);
    k.style.setProperty('--my', `${e.clientY - r.top}px`);
  }));

  /* ---------------- Kios hero: miring mengikuti kursor ---------------- */
  const heroKios = $('#heroKios');
  const gambarKios = heroKios && $('.kios-gambar', heroKios);
  if (gambarKios && !hemat && matchMedia('(pointer: fine)').matches) {
    $('#beranda').addEventListener('pointermove', (e) => {
      const x = e.clientX / innerWidth - 0.5;
      const y = e.clientY / innerHeight - 0.5;
      gambarKios.style.transform = `rotateY(${x * 14}deg) rotateX(${-y * 8}deg)`;
    });
    $('#beranda').addEventListener('pointerleave', () => { gambarKios.style.transform = ''; });
  }

  /* ---------------- Mockup panel: tegak saat digulir ---------------- */
  const mockup = $('#mockup');
  if (mockup) {
    const atur = () => {
      const r = mockup.getBoundingClientRect();
      const p = Math.min(Math.max((innerHeight - r.top) / (innerHeight * 0.8), 0), 1);
      mockup.style.setProperty('--rx', `${(1 - p) * 16}deg`);
      mockup.style.setProperty('--sk', (0.92 + p * 0.08).toFixed(3));
      if (p > 0.5) mockup.classList.add('tampak');
    };
    if (!hemat) { addEventListener('scroll', atur, { passive: true }); atur(); } else mockup.classList.add('tampak');
  }

  /* ---------------- Alur kios: berganti otomatis ---------------- */
  const alur = $('#alurDaftar');
  if (alur) {
    const item = $$('li', alur);
    const adegan = $$('.lk-adegan');
    const DURASI = 3600;
    let aktif = 0; let pewaktu; let terlihat = false;
    const nik = '1810999901010001';
    let ketik;

    const tampilkan = (n) => {
      aktif = n;
      item.forEach((li, i) => {
        li.classList.remove('aktif');
        if (i === n) { void li.offsetWidth; li.classList.add('aktif'); }
      });
      adegan.forEach((a) => a.classList.toggle('aktif', +a.dataset.adegan === n + 1));
      clearInterval(ketik);
      if (n === 0) {
        const el = $('#nikKetik'); el.textContent = ''; let k = 0;
        ketik = setInterval(() => { el.textContent = nik.slice(0, ++k).replace(/(\d{4})(?=\d)/g, '$1 '); if (k >= nik.length) clearInterval(ketik); }, 140);
      }
      clearTimeout(pewaktu);
      if (terlihat && !hemat) pewaktu = setTimeout(() => tampilkan((aktif + 1) % item.length), DURASI);
    };
    alur.style.setProperty('--durasi', `${DURASI}ms`);
    item.forEach((li, i) => li.addEventListener('click', () => tampilkan(i)));

    new IntersectionObserver(([en]) => {
      terlihat = en.isIntersecting;
      if (terlihat) tampilkan(aktif); else clearTimeout(pewaktu);
    }, { threshold: 0.3 }).observe(alur);

    const jam = $('#lkJam');
    const segarJam = () => { const d = new Date(); jam.textContent = `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`; };
    segarJam(); setInterval(segarJam, 30000);
  }

  /* ---------------- Alamat server untuk aplikasi Android ---------------- */
  const dasar = location.origin + location.pathname.replace(/[^/]*$/, '');
  const elServer = $('#alamatServer');
  if (elServer) elServer.textContent = dasar;

  /* QR untuk membuka halaman ini di HP (perpustakaan dimuat dari CDN) */
  window.buatQr = () => {
    if (!window.QRCode || !/^https?:/.test(location.protocol)) return;
    const kotak = $('#qrKotak');
    kotak.innerHTML = '';
    new window.QRCode(kotak, { text: dasar + '#aplikasi', width: 236, height: 236, colorDark: '#0B1B4D', colorLight: '#ffffff', correctLevel: window.QRCode.CorrectLevel.M });
    $('#kaQr').hidden = false;
  };
  if (window.QRCode) window.buatQr();

  /* ---------------- Pasang aplikasi (PWA) ---------------- */
  const tombolPasang = $('#tombolPasang');
  const panduan = $('#panduanPasang');
  let tundaPasang = null;

  if ('serviceWorker' in navigator) {
    addEventListener('load', () => navigator.serviceWorker.register('sw.js').catch(() => { /* abaikan */ }));
  }
  addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); tundaPasang = e; });

  const sudahTerpasang = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  if (sudahTerpasang()) { tombolPasang.querySelector('span').textContent = 'Aplikasi web terpasang'; tombolPasang.disabled = true; }
  addEventListener('appinstalled', () => { tundaPasang = null; panduan.hidden = true; tombolPasang.querySelector('span').textContent = 'Berhasil dipasang'; });

  tombolPasang.addEventListener('click', async () => {
    if (tundaPasang) { tundaPasang.prompt(); await tundaPasang.userChoice; tundaPasang = null; return; }
    if (/iPhone|iPad|iPod/.test(navigator.userAgent)) {
      panduan.innerHTML = '<ol><li>Buka halaman ini di <b>Safari</b>.</li><li>Ketuk tombol <b>Bagikan</b>.</li><li>Pilih <b>Tambah ke Layar Utama</b>.</li></ol>';
    }
    panduan.hidden = !panduan.hidden;
  });
})();

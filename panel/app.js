/* =====================================================================
   ADMISTRA Panel Web — kerangka aplikasi: masuk, menu per peran, rute
===================================================================== */
'use strict';

const PERAN = {
  sekdes: { label: 'Sekretaris Desa', judul: 'Sekretaris Desa' },
  admin: { label: 'Sekretaris Desa', judul: 'Sekretaris Desa' },
  kades: { label: 'Kepala Desa', judul: 'Kepala Desa' },
  admin_pusat: { label: 'Admin Kabupaten', judul: 'Admin Kabupaten' },
};
const jenisPeran = (role) => (role === 'admin' ? 'sekdes' : role === 'admin_pusat' ? 'pusat' : role);

/** Menu sisi per peran: [bagian, [[rute, label, ikon], ...]] */
const MENU = {
  sekdes: [
    ['Menu utama', [['beranda', 'Beranda', 'home'], ['cetak', 'Cetak manual', 'cetak'], ['template', 'Template surat', 'template'], ['penduduk', 'Data warga', 'warga'], ['bansos', 'Data bansos', 'bansos'], ['laporan', 'Laporan & statistik', 'grafik']]],
    ['Arsip', [['surat', 'Riwayat surat', 'riwayat']]],
    ['Akun', [['profil', 'Profil', 'orang']]],
  ],
  kades: [
    ['Menu utama', [['beranda', 'Pantau layanan', 'home'], ['surat', 'Surat dicetak', 'surat'], ['bansos', 'Data bansos', 'bansos'], ['laporan', 'Laporan & statistik', 'grafik']]],
    ['Data desa', [['penduduk', 'Data warga', 'warga'], ['template', 'Template surat', 'template']]],
    ['Pemantauan', [['perangkat', 'Kios & petugas', 'kios']]],
    ['Akun', [['profil', 'Profil', 'orang']]],
  ],
  pusat: [
    ['Menu utama', [['beranda', 'Beranda', 'home'], ['desa', 'Desa', 'gedung'], ['penduduk', 'Data penduduk', 'warga'], ['bansos', 'Data bansos', 'bansos'], ['template', 'Template surat', 'template'], ['laporan', 'Laporan & statistik', 'grafik']]],
    ['Arsip', [['surat', 'Riwayat cetak', 'riwayat'], ['audit', 'Jejak audit', 'audit']]],
    ['Sistem', [['perangkat', 'Kios & akun', 'kios'], ['pemindai', 'Pemindai NFC', 'nfc'], ['pengaturan', 'Pengaturan', 'gear'], ['profil', 'Profil', 'orang']]],
  ],
};

/** Hak akses rute (dicek juga oleh API di server) */
const AKSES = {
  beranda: ['sekdes', 'kades', 'pusat'], surat: ['sekdes', 'kades', 'pusat'], template: ['sekdes', 'kades', 'pusat'],
  laporan: ['sekdes', 'kades', 'pusat'], profil: ['sekdes', 'kades', 'pusat'],
  editor: ['sekdes', 'pusat'], cetak: ['sekdes'],
  penduduk: ['sekdes', 'kades', 'pusat'], 'penduduk-form': ['pusat'], bansos: ['sekdes', 'kades', 'pusat'],
  perangkat: ['kades', 'pusat'], pemindai: ['pusat'], audit: ['pusat'], pengaturan: ['pusat'], desa: ['pusat'],
};

const App = {
  pengguna: null,
  versi: 0,
  detak: null,
  desa: '',

  get jenis() { return jenisPeran(this.pengguna?.role); },
  daftarDesa: [],
  get desaFilter() { try { return localStorage.getItem('admistra_desa') || ''; } catch { return ''; } },
  set desaFilter(v) { try { v ? localStorage.setItem('admistra_desa', v) : localStorage.removeItem('admistra_desa'); } catch { /* abaikan */ } },
  namaDesa(id) { return (this.daftarDesa.find((d) => String(d.id) === String(id)) || {}).nama || ''; },

  /** Muat daftar desa (admin kabupaten) untuk pemilih & formulir */
  async muatDesa() {
    if (this.jenis !== 'pusat') return;
    try { this.daftarDesa = await Api.get('desa', { desa_id: '' }); } catch { this.daftarDesa = []; }
    if (this.desaFilter && !this.daftarDesa.some((d) => String(d.id) === this.desaFilter)) this.desaFilter = '';
    const sel = document.getElementById('pilihDesa');
    if (sel) {
      sel.innerHTML = `<option value="">Semua desa (${this.daftarDesa.length})</option>` + this.daftarDesa.map((d) => `<option value="${d.id}" ${String(d.id) === this.desaFilter ? 'selected' : ''}>${esc(d.nama)}</option>`).join('');
    }
    this.segarLabelDesa();
  },

  /** Teks tombol pilih desa mengikuti desa yang sedang dipilih */
  segarLabelDesa() {
    const l = document.getElementById('labelDesa');
    if (l) l.textContent = this.desaFilter ? this.namaDesa(this.desaFilter) : `Semua desa (${this.daftarDesa.length})`;
  },

  /** Daftar pilih desa bergaya panel (bukan dropdown bawaan browser) */
  menuDesa(e) {
    e.stopPropagation();
    const ada = document.querySelector('.menu-desa');
    if (ada) { ada.remove(); return; }
    const sel = document.getElementById('pilihDesa');
    const warna = ['w-biru', 'w-ungu', 'w-sian', 'w-hijau', 'w-kuning', 'w-oranye'];
    const kini = this.desaFilter;
    const baris = (id, judul, ket, ub, aktif = true) => `<button type="button" class="${String(id) === kini ? 'dipilih' : ''} ${aktif ? '' : 'mati'}" data-id="${id}">
        ${ub}<span class="isi"><b>${esc(judul)}</b><small>${esc(ket)}</small></span>${String(id) === kini ? ikon('cek') : ''}</button>`;
    const m = document.createElement('div');
    m.className = 'menu-desa';
    m.innerHTML = `<div class="judul-menu">Pilih desa</div>
      ${this.daftarDesa.length > 6 ? `<div class="kolom-cari kecil">${ikon('cari')}<input placeholder="Cari desa…"></div>` : ''}
      <div class="daftar-desa">${baris('', 'Semua desa', `${this.daftarDesa.length} desa · ringkasan kabupaten`, ubin('gedung', 'w-biru', true))}
      ${this.daftarDesa.map((d, i) => baris(d.id, d.nama, d.aktif ? (d.kecamatan || 'Desa aktif') : 'Nonaktif', ubin('gedung', d.aktif ? warna[i % warna.length] : 'w-abu', true), d.aktif)).join('')}</div>`;
    document.getElementById('tombolDesa').appendChild(m);
    m.addEventListener('click', (ev) => ev.stopPropagation());
    m.querySelectorAll('[data-id]').forEach((b) => b.addEventListener('click', () => {
      m.remove();
      if (sel.value === b.dataset.id) return;
      sel.value = b.dataset.id;
      sel.dispatchEvent(new Event('change'));
    }));
    const cari = m.querySelector('input');
    if (cari) {
      cari.focus();
      cari.addEventListener('input', () => m.querySelectorAll('[data-id]').forEach((b) => { b.hidden = !b.textContent.toLowerCase().includes(cari.value.toLowerCase()); }));
    }
    setTimeout(() => document.addEventListener('click', () => m.remove(), { once: true }));
  },

  mulai() {
    this.pengguna = Sesi.token ? Sesi.pengguna : null;
    window.addEventListener('hashchange', () => this.tampil());
    if (this.pengguna) {
      this.kerangka();
      this.segarkanPengguna();
    } else this.layarMasuk();
  },

  /** Ambil data akun terbaru dari server (foto profil, nama, jabatan) */
  async segarkanPengguna() {
    try {
      const h = await Api.get('auth/saya');
      if (h) this.terapkanPengguna(h.pengguna);
    } catch (e) { /* tetap pakai data tersimpan */ }
  },

  /** Pakai data akun dari server; gambar ulang bila foto/nama berubah (mis. diganti dari aplikasi mobile) */
  terapkanPengguna(baru) {
    if (!baru || !this.pengguna || baru.id !== this.pengguna.id) return;
    const lama = this.pengguna;
    const fotoBerubah = baru.punya_foto !== lama.punya_foto || baru.foto_v !== lama.foto_v;
    const namaBerubah = baru.nama !== lama.nama || baru.jabatan !== lama.jabatan;
    this.simpanPengguna(baru);
    if (fotoBerubah || namaBerubah) {
      this.gambarAvatarAtas();
      const n = document.querySelector('#tombolPengguna .nama-pengguna');
      if (n) n.innerHTML = `<b>${esc(baru.nama)}</b><small>${esc(baru.jabatan || baru.peran)}</small>`;
      if (Rute.sekarang().bagian[0] === 'profil') this.tampil();
    }
  },

  /** Simpan perubahan akun ke memori & penyimpanan peramban */
  simpanPengguna(baru) {
    this.pengguna = Object.assign(this.pengguna || {}, baru);
    Sesi.pengguna = this.pengguna;
  },

  gambarAvatarAtas() {
    const lama = document.querySelector('#tombolPengguna .avatar');
    if (lama) lama.outerHTML = avatar(this.pengguna.nama, 42, fotoAkun(this.pengguna));
  },

  /* ---------------- Masuk ---------------- */
  layarMasuk(pesan) {
    clearInterval(this.detak);
    delete document.body.dataset.peran;
    document.body.innerHTML = `
    <div class="masuk">
      <form class="masuk-kartu" id="formMasuk" autocomplete="on">
        <div class="masuk-logo"><img src="../assets/img/logo-admistra-192.png" alt=""></div>
        <h2>ADMISTRA</h2>
        <p class="sub">Masuk untuk melanjutkan</p>
        ${pesan ? catatan(esc(pesan), 'peringatan', 'w-kuning') + '<div style="height:14px"></div>' : ''}
        <label class="isian"><span>Nama pengguna</span><input name="username" autocomplete="username" required></label>
        <label class="isian"><span>Kata sandi</span><input name="password" type="password" autocomplete="current-password" required></label>
        <div id="galatMasuk"></div>
        <button class="tombol utama penuh" data-sibuk="Memeriksa…">Masuk</button>
        <p class="sub" style="margin-top:16px;text-align:center">Belum punya akun? Akun dibuat oleh admin.<br><a href="../" style="color:var(--biru);font-weight:700">← Halaman depan ADMISTRA</a></p>
      </form>
    </div>`;
    const f = document.getElementById('formMasuk');
    f.username.focus();
    f.addEventListener('submit', async (e) => {
      e.preventDefault();
      const b = f.querySelector('button');
      document.getElementById('galatMasuk').innerHTML = '';
      try {
        const h = await aksi(b, () => Api.post('auth/login', { username: f.username.value.trim(), password: f.password.value, aplikasi: 'web' }));
        Sesi.token = h.token;
        Sesi.pengguna = h.pengguna;
        this.pengguna = h.pengguna;
        if (!location.hash || location.hash === '#/') location.hash = '#/beranda';
        this.kerangka();
        toast(`Selamat datang, ${h.pengguna.nama}`);
      } catch (err) {
        document.getElementById('galatMasuk').innerHTML = catatan(esc(err.message), 'peringatan', 'w-merah') + '<div style="height:14px"></div>';
      }
    });
  },

  async keluar() {
    try { await Api.post('auth/keluar'); } catch { /* abaikan */ }
    Sesi.token = null; Sesi.pengguna = null; this.pengguna = null;
    this.layarMasuk();
  },

  keluarPaksa(pesan) {
    if (!this.pengguna) return;
    Sesi.token = null; Sesi.pengguna = null; this.pengguna = null;
    this.layarMasuk(pesan);
  },

  /* ---------------- Kerangka setelah masuk ---------------- */
  kerangka() {
    const p = this.pengguna;
    const jenis = this.jenis;
    const menu = MENU[jenis] || MENU.sekdes;
    // Warna tampilan mengikuti peran (lihat panel.css v9)
    document.body.dataset.peran = jenis;
    document.body.innerHTML = `
    <div class="kerangka">
      <aside class="sisi" id="sisi">
        <div class="merek"><span class="logo"><img src="../assets/img/logo-admistra-192.png" alt=""></span><div><b>ADMISTRA</b><small>${esc(jenis === 'pusat' ? 'Admin Kabupaten' : (p.desa || PERAN[p.role]?.judul || p.peran))}</small></div></div>
        ${menu.map(([bag, isi]) => `<div class="label">${esc(bag)}</div><nav>${isi.map(([r, l, ik]) =>
      `<a href="#/${r}" data-rute="${r}">${ikon(ik)}<span>${esc(l)}</span>${r === 'perangkat' ? '<span class="titik tersembunyi" id="titikPerangkat"></span>' : ''}</a>`).join('')}</nav>`).join('')}
        <nav><a href="#" id="tautKeluar">${ikon('keluar')}<span>Keluar</span></a></nav>
        <div class="status-layanan" id="statusLayanan">Terhubung</div>
      </aside>
      <div class="utama-isi">
        <header class="atas">
          <button class="lonceng menu-hp" id="tombolMenu" aria-label="Menu">${ikon('menu')}</button>
          <form class="kolom-cari" id="formCari">${ikon('cari')}<input name="q" placeholder="${jenis === 'kades' ? 'Cari surat…' : 'Cari warga…'}"></form>
          <div class="kanan">
            ${jenis === 'pusat' ? `<div class="pilih-desa" id="tombolDesa" role="button" tabindex="0" title="Pilih desa">${ikon('gedung')}<span id="labelDesa">Semua desa</span><select id="pilihDesa" hidden><option value="">Semua desa</option></select></div>`
        : lencana(p.desa || this.desa || 'ADMISTRA', 'w-biru', 'gedung').replace('class="lencana', 'id="lencanaDesa" class="lencana')}
            <button class="lonceng" id="tombolLonceng" aria-label="Perlu perhatian">${ikon('lonceng')}<i class="tersembunyi" id="jumlahLonceng">0</i></button>
            <div class="pengguna" id="tombolPengguna">${avatar(p.nama, 42, fotoAkun(p))}<div class="nama-pengguna"><b>${esc(p.nama)}</b><small>${esc(p.jabatan || p.peran)}</small></div>${ikon('bawah')}</div>
          </div>
        </header>
        <main class="konten" id="konten"></main>
      </div>
    </div>`;

    document.getElementById('tautKeluar').addEventListener('click', async (e) => {
      e.preventDefault();
      if (await konfirmasi('Keluar dari panel?', 'Anda perlu masuk lagi untuk memakai panel.', 'Keluar', true)) this.keluar();
    });
    document.getElementById('tombolMenu').addEventListener('click', () => document.getElementById('sisi').classList.toggle('buka'));
    document.getElementById('formCari').addEventListener('submit', (e) => {
      e.preventDefault();
      const q = e.target.q.value.trim();
      Rute.ke((jenis === 'kades' ? 'surat' : 'penduduk') + (q ? '?q=' + encodeURIComponent(q) : ''));
    });
    document.getElementById('tombolLonceng').addEventListener('click', () => this.tampilPerhatian());
    document.getElementById('tombolPengguna').addEventListener('click', (e) => this.menuPengguna(e));
    const sel = document.getElementById('pilihDesa');
    if (sel) sel.addEventListener('change', () => { this.desaFilter = sel.value; this.segarLabelDesa(); this.tampil(); });
    const tDesa = document.getElementById('tombolDesa');
    if (tDesa) {
      tDesa.addEventListener('click', (e) => this.menuDesa(e));
      tDesa.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); this.menuDesa(e); } });
    }

    this.muatDesa().then(() => this.tampil());
    this.mulaiDetak();
  },

  menuPengguna(e) {
    e.stopPropagation();
    const ada = document.querySelector('.menu-pengguna');
    if (ada) { ada.remove(); return; }
    const m = document.createElement('div');
    m.className = 'menu-pengguna';
    m.innerHTML = `<a href="#/profil">${ikon('orang')}Profil & kata sandi</a><a href="#" class="merah" data-keluar>${ikon('keluar')}Keluar</a>`;
    document.getElementById('tombolPengguna').appendChild(m);
    m.querySelector('[data-keluar]').addEventListener('click', (ev) => { ev.preventDefault(); this.keluar(); });
    setTimeout(() => document.addEventListener('click', () => m.remove(), { once: true }));
  },

  perhatian: [],
  tampilPerhatian() {
    const d = this.perhatian;
    const ikonTipe = { kios: ['wifiMati', 'w-merah'], keamanan: ['kunci', 'w-kuning'], wajah: ['wajah', 'w-ungu'], surat: ['surat', 'w-biru'] };
    dialog({
      judul: 'Perlu perhatian', ik: 'lonceng', warna: 'w-kuning',
      isi: d.length ? d.map((p) => { const [ik, w] = ikonTipe[p.tipe] || ['info', 'w-biru']; return `<div class="daftar-item">${ubin(ik, w, true)}<div class="isi"><b>${esc(p.judul)}</b><small>${esc(p.keterangan)}</small></div></div>`; }).join('')
        : catatan('Semua layanan berjalan normal.', 'cekLingkar', 'w-hijau'),
    });
  },

  /** Detak tiap 30 detik: status online + cek server */
  mulaiDetak() {
    clearInterval(this.detak);
    const jalan = async () => {
      const s = document.getElementById('statusLayanan');
      try {
        const h = await Api.post('detak');
        if (h && h.pengguna) this.terapkanPengguna(h.pengguna);
        if (s) { s.className = 'status-layanan'; s.textContent = 'Terhubung'; s.title = 'Tersinkron ' + jamMenit(new Date()); }
      } catch (e) {
        if (s) { s.className = 'status-layanan galat'; s.textContent = 'Server terputus'; s.title = e.message; }
      }
    };
    jalan();
    this.detak = setInterval(jalan, 30000);
    // Saat tab dibuka lagi, langsung cek data akun terbaru (tidak menunggu 30 detik)
    if (!this.pantauTab) {
      this.pantauTab = true;
      document.addEventListener('visibilitychange', () => { if (!document.hidden && this.pengguna) this.segarkanPengguna(); });
    }
  },

  /** Perbarui lencana lonceng & menu dari data beranda */
  perbaruiRingkas(b) {
    if (!b) return;
    this.perhatian = b.perhatian || [];
    this.desa = b.desa || this.desa;
    const j = document.getElementById('jumlahLonceng');
    if (j) { j.textContent = this.perhatian.length; j.classList.toggle('tersembunyi', !this.perhatian.length); }
    const ld = document.getElementById('lencanaDesa');
    if (ld && this.desa && this.jenis !== 'pusat') ld.lastChild.textContent = this.desa;
    const tp = document.getElementById('titikPerangkat');
    const offline = (b.kios_total || 0) - (b.kios_online || 0);
    if (tp) { tp.textContent = offline; tp.classList.toggle('tersembunyi', offline <= 0); }
  },

  /* ---------------- Tampilkan rute ---------------- */
  async tampil() {
    this.segarLabelDesa();
    if (!this.pengguna) return;
    const el = document.getElementById('konten');
    if (!el) return;
    const r = Rute.sekarang();
    const akar = r.bagian[0] || 'beranda';
    document.querySelectorAll('.sisi nav a[data-rute]').forEach((a) => a.classList.toggle('aktif', a.dataset.rute === akar));
    document.getElementById('sisi')?.classList.remove('buka');
    window.scrollTo(0, 0);

    const v = ++this.versi;
    const boleh = AKSES[akar];
    if (!boleh) { el.innerHTML = kosong('Halaman tidak ditemukan', '', 'info'); return; }
    if (!boleh.includes(this.jenis)) { el.innerHTML = kosong('Tidak ada akses', 'Menu ini tidak tersedia untuk peran Anda.', 'kunci'); return; }
    const fn = Halaman[akar];
    el.innerHTML = memuat();
    try {
      await fn(el, r, () => v === this.versi);
    } catch (e) {
      if (v !== this.versi) return;
      el.innerHTML = `<div class="kartu">${kosong('Gagal memuat', e.message, 'peringatan')}<div style="text-align:center"><button class="tombol kedua" onclick="App.tampil()">${ikon('segar')}Coba lagi</button></div></div>`;
    }
  },
};

/** Kepala halaman standar */
/* Kepala halaman bergradasi biru, sama dengan KepalaHalaman di aplikasi mobile.
   bawah: isi tambahan di dalam kepala (mis. kotak kaca atau pemilih bulan). */
function kepala(judul, sub = '', aksiHtml = '', kembali = '', bawah = '') {
  return `${kembali ? `<a class="kembali" href="#/${kembali}">${ikon('kiri')}Kembali</a>` : ''}
  <section class="spanduk kepala-halaman"><div class="baris"><div><h1>${esc(judul)}</h1>${sub ? `<p>${sub}</p>` : ''}</div>${aksiHtml ? `<div class="aksi">${aksiHtml}</div>` : ''}</div>${bawah}</section>`;
}
/* Kotak kaca di kepala (RingkasKaca mobile). isi: [nilai, label, rute] — rute boleh '#id' atau kosong */
function kotakKaca(isi, id = '') {
  const tautan = (ke) => {
    if (ke && ke.length > 1 && ke.startsWith('#')) { // gulir ke kartu di halaman yang sama (bukan pindah rute)
      return `href="#" onclick="event.preventDefault();document.getElementById('${ke.slice(1)}')?.scrollIntoView({behavior:'smooth',block:'start'})"`;
    }
    return ke && ke !== '#' ? `href="#/${ke}"` : 'href="#" onclick="event.preventDefault()"';
  };
  return `<div class="kaca k${isi.length}" ${id ? `id="${id}"` : ''}>${isi.map(([n, l, ke, data]) => `<a ${tautan(ke)} ${data || ''}><b>${n}</b><small>${esc(l)}</small></a>`).join('')}</div>`;
}

const Halaman = {};
document.addEventListener('DOMContentLoaded', () => App.mulai());


/* v9: angka di kartu & spanduk menghitung naik saat tampil */
(function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const animasi = (el) => {
    if (el.dataset.naik) return;
    el.dataset.naik = '1';
    const teks = el.textContent.trim();
    if (!/^\d{1,3}(\.\d{3})*$/.test(teks)) return;
    const target = +teks.replace(/\./g, '');
    if (!target) return;
    const mulai = performance.now(), lama = 900;
    const langkah = (t) => {
      const p = Math.min(1, (t - mulai) / lama), e = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * e).toLocaleString('id-ID');
      if (p < 1) requestAnimationFrame(langkah);
    };
    requestAnimationFrame(langkah);
  };
  let antre = false;
  new MutationObserver(() => {
    if (antre) return;
    antre = true;
    requestAnimationFrame(() => {
      antre = false;
      document.querySelectorAll('.stat .angka, .spanduk .kaca b, .kartu-desa .angka-desa b').forEach(animasi);
    });
  }).observe(document.documentElement, { childList: true, subtree: true });
})();

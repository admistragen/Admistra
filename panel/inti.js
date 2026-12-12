/* =====================================================================
   ADMISTRA Panel Web — inti
   Memakai API yang SAMA dengan aplikasi mobile (../api/index.php),
   jadi hak akses, data, dan jejak audit selalu sama dengan di HP.
===================================================================== */
'use strict';

/* ---------------- Ikon (SVG garis) ---------------- */
const IKON = {
  home: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
  gedung: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10 21v-3h4v3"/>',
  warga: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
  surat: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
  template: '<rect x="3" y="3" width="18" height="7" rx="1.5"/><rect x="3" y="14" width="8" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
  grafik: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  riwayat: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 3"/>',
  audit: '<path d="m3 6 2 2 3-3M3 13l2 2 3-3M12 6h9M12 13h9M12 19h9"/>',
  kios: '<path d="M18 8V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h8M10 19v-4M7 19h5"/><rect x="16" y="11" width="6" height="10" rx="1.5"/>',
  orang: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
  keluar: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
  cari: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
  lonceng: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
  tambah: '<path d="M12 5v14M5 12h14"/>',
  cetak: '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
  ubah: '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
  hapus: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6"/>',
  mata: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
  mataTutup: '<path d="M9.9 4.24A9 9 0 0 1 12 4c6.5 0 10 7 10 7a18 18 0 0 1-2.16 3.19M6.6 6.6A17.6 17.6 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M2 2l20 20M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
  segar: '<path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/>',
  wifi: '<path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a15 15 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/>',
  wifiMati: '<path d="M2 2l20 20M8.5 16a5 5 0 0 1 7 0M5 12.5a10 10 0 0 1 5.2-2.8M19 12.5a10 10 0 0 0-2.3-1.7M2 9a15 15 0 0 1 4.5-2.8M22 9a15 15 0 0 0-11-3.9"/><circle cx="12" cy="19.5" r="1"/>',
  perisai: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
  gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
  x: '<path d="M18 6 6 18M6 6l12 12"/>',
  cek: '<path d="M20 6 9 17l-5-5"/>',
  cekLingkar: '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
  kiri: '<path d="m15 18-6-6 6-6"/>',
  kanan: '<path d="m9 18 6-6-6-6"/>',
  bawah: '<path d="m6 9 6 6 6-6"/>',
  peringatan: '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
  nfc: '<path d="M6 8.3a6 6 0 0 1 0 7.4M9.5 6a10 10 0 0 1 0 12M13 4a14 14 0 0 1 0 16M16.5 2a18 18 0 0 1 0 20"/>',
  wajah: '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
  unduh: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
  gambar: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
  kunci: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
  simpan: '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
  daya: '<path d="M18.4 6.6a9 9 0 1 1-12.8 0M12 2v10"/>',
  putus: '<path d="M9 17H7a5 5 0 0 1 0-10h2M15 7h2a5 5 0 0 1 4 8M8 12h4M2 2l20 20"/>',
  menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
  bansos: '<path d="M11 14h2a2 2 0 1 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 16"/><path d="m7 20 1.6-1.4c.3-.4.8-.6 1.4-.6h4c1.1 0 2.1-.4 2.8-1.2l4.6-4.4a2 2 0 0 0-2.8-2.9l-4.2 3.9M2 15l6 6"/><path d="M19.5 8.5c.7-.7 1.5-1.6 1.5-2.7A2.7 2.7 0 0 0 16 4a2.8 2.8 0 0 0-5 1.8c0 1.2.8 2.1 1.5 2.8L16 12z"/>',
  lampu: '<path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/>',
  tebal: '<path d="M6 4h8a4 4 0 0 1 0 8H6zM6 12h9a4 4 0 0 1 0 8H6z"/>',
  miring: '<path d="M19 4h-9M14 20H5M15 4 9 20"/>',
  garisBawah: '<path d="M6 4v6a6 6 0 0 0 12 0V4M4 20h16"/>',
  rataKiri: '<path d="M21 6H3M15 12H3M17 18H3"/>',
  rataTengah: '<path d="M21 6H3M17 12H7M19 18H5"/>',
  rataKanan: '<path d="M21 6H3M21 12H9M21 18H7"/>',
  rataPenuh: '<path d="M21 6H3M21 12H3M21 18H3"/>',
  daftar: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
  urung: '<path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-15-6.7L3 13"/>',
  ulang: '<path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 15-6.7L21 13"/>',
  bintang: '<path d="m12 3 2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.8 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/>',
  jam: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  tablet: '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M12 18h.01"/>',
  hp: '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M12 18h.01"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
  kotak: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
  tambahOrang: '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
  naik: '<path d="M7 17 17 7M8 7h9v9"/>',
  turun: '<path d="M7 7l10 10M17 8v9H8"/>',
  minus: '<path d="M5 12h14"/>',
  garis: '<path d="M3 12h18"/>',
  kode: '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>',
};

function ikon(nama, kelas = '') {
  return `<svg class="ik ${kelas}" viewBox="0 0 24 24" aria-hidden="true">${IKON[nama] || IKON.info}</svg>`;
}

/* ---------------- Format ---------------- */
const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_P = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const angka = (n) => Number(n || 0).toLocaleString('id-ID');
const urai = (t) => { if (!t) return null; const d = new Date(String(t).replace(' ', 'T')); return isNaN(d) ? null : d; };
const dua = (n) => String(n).padStart(2, '0');
const jamMenit = (d) => `${dua(d.getHours())}.${dua(d.getMinutes())}`;

function waktuRelatif(t) {
  const d = urai(t); if (!d) return '-';
  const dt = (Date.now() - d) / 1000;
  const kini = new Date(); const kmrn = new Date(Date.now() - 864e5);
  const sama = (a, b) => a.toDateString() === b.toDateString();
  if (dt < 60) return 'Baru saja';
  if (dt < 3600) return `${Math.floor(dt / 60)} menit lalu`;
  if (sama(d, kini)) return `Hari ini ${jamMenit(d)}`;
  if (sama(d, kmrn)) return `Kemarin ${jamMenit(d)}`;
  return `${d.getDate()} ${BULAN_P[d.getMonth()]} ${jamMenit(d)}`;
}
const tanggalJam = (t) => { const d = urai(t); return d ? `${d.getDate()} ${BULAN_P[d.getMonth()]} ${d.getFullYear()} · ${jamMenit(d)}` : '-'; };
const tanggalPanjang = (d = new Date()) => `${HARI[d.getDay()]}, ${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
/** Nama sapaan: kata pertama nama, melewati gelar seperti H., Hj., Dr., Ir. */
function namaSapa(nama) {
  const k = String(nama || '').trim().split(/\s+/);
  const gelar = /^(h|hj|dr|drs|dra|ir|kh|prof|st|s\.?pd)\.?$/i;
  return (k.find((x) => !gelar.test(x)) || k[0] || '').replace(/,$/, '');
}
function salam() { const j = new Date().getHours(); return j < 11 ? 'Selamat pagi' : j < 15 ? 'Selamat siang' : j < 18 ? 'Selamat sore' : 'Selamat malam'; }
function inisial(n) { const k = String(n || '').trim().split(/\s+/).filter(Boolean); return !k.length ? '?' : k.length === 1 ? k[0].slice(0, 2).toUpperCase() : (k[0][0] + k[1][0]).toUpperCase(); }
const WARNA_AVATAR = ['w-biru', 'w-ungu', 'w-hijau', 'w-sian', 'w-kuning', 'w-merah'];
/** Avatar bulat. [foto] = kunci dari fotoAkun()/fotoWarga(); bila ada, foto dimuat otomatis menggantikan inisial. */
function avatar(nama, ukuran = 44, foto = '') {
  let h = 0; for (const c of String(nama || '')) h = (h * 31 + c.charCodeAt(0)) | 0;
  return `<div class="avatar ${WARNA_AVATAR[Math.abs(h) % WARNA_AVATAR.length]}" ${foto ? `data-foto="${esc(foto)}"` : ''} style="width:${ukuran}px;height:${ukuran}px;font-size:${Math.round(ukuran * .36)}px">${esc(inisial(nama))}</div>`;
}
const fotoAkun = (a) => (a && a.punya_foto ? `akun/foto|${a.id}|${a.foto_v || ''}` : '');
const fotoWarga = (w) => (w && w.punya_foto ? `penduduk/foto|${w.id}|${w.foto_v || ''}` : '');

/* Foto dimuat lewat API (butuh token), disimpan sementara agar tidak diunduh ulang */
const FotoCache = new Map();
function ambilFoto(kunci) {
  if (!FotoCache.has(kunci)) {
    const [rute, id, v] = kunci.split('|');
    FotoCache.set(kunci, Api.gambar(rute, { id, v, desa_id: '' }).catch(() => null));
  }
  return FotoCache.get(kunci);
}
function pasangFoto(akar = document) {
  akar.querySelectorAll('[data-foto]:not([data-foto-siap])').forEach((el) => {
    el.dataset.fotoSiap = '1';
    ambilFoto(el.dataset.foto).then((u) => {
      if (!u) return;
      el.style.backgroundImage = `url("${u}")`;
      el.classList.add('ada-foto');
    });
  });
}
new MutationObserver(() => pasangFoto()).observe(document.documentElement, { childList: true, subtree: true });

/** Perkecil foto di peramban sebelum diunggah (sisi terpanjang maks. 900 px, JPEG) */
function kecilkanFoto(file, maks = 900) {
  return new Promise((selesai) => {
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      const r = Math.min(1, maks / Math.max(img.width, img.height));
      const c = document.createElement('canvas');
      c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(url);
      c.toBlob((b) => selesai(b || file), 'image/jpeg', 0.88);
    };
    img.onerror = () => { URL.revokeObjectURL(url); selesai(file); };
    img.src = url;
  });
}

/** Unggah foto ke rute (akun/foto/simpan atau penduduk/foto/simpan) */
async function unggahFoto(rute, id, file) {
  const fd = new FormData();
  fd.append('id', id);
  fd.append('foto', await kecilkanFoto(file), 'foto.jpg');
  return Api.unggah(rute, fd);
}

/** Kotak pilih foto bulat dengan pratinjau. Kembalikan HTML; pasang dengan pasangPilihFoto(). */
function pilihFotoHtml(nama, foto, ukuran = 96, teks = 'Foto profil') {
  return `<div class="pilih-foto"><label class="pf-bulat" title="Pilih foto">${avatar(nama || '?', ukuran, foto)}
      <span class="pf-kamera">${ikon('gambar')}</span><input type="file" accept="image/jpeg,image/png,image/webp" hidden></label>
    <div><b>${esc(teks)}</b><small>JPG / PNG, wajah terlihat jelas. Klik foto untuk memilih.</small></div></div>`;
}
/** Kembalikan fungsi pengambil berkas terpilih (atau null) */
function pasangPilihFoto(akar, padaPilih) {
  const inp = akar.querySelector('.pilih-foto input[type=file]');
  const av = akar.querySelector('.pilih-foto .avatar');
  let berkas = null;
  inp.addEventListener('change', () => {
    const f = inp.files[0]; if (!f) return;
    if (!/^image\//.test(f.type)) { toast('Pilih berkas gambar.'); return; }
    berkas = f;
    av.style.backgroundImage = `url("${URL.createObjectURL(f)}")`;
    av.classList.add('ada-foto');
    padaPilih && padaPilih(f);
  });
  return () => berkas;
}
const lencana = (teks, w = 'w-biru', ik = '') => `<span class="lencana ${w} ${ik ? 'tanpa-titik' : ''}">${ik ? ikon(ik) : ''}${esc(teks)}</span>`;
function lencanaStatus(s) {
  return { berhasil: lencana('Selesai', 'w-hijau'), diproses: lencana('Diproses', 'w-kuning'), ditolak: lencana('Ditolak', 'w-merah') }[s] || lencana(s || '-', 'w-abu');
}
function lencanaOnline(online, aktif = true) {
  if (!aktif) return lencana('Nonaktif', 'w-abu', 'daya');
  return online ? lencana('Online', 'w-hijau', 'wifi') : lencana('Offline', 'w-merah', 'wifiMati');
}
const ubin = (ik, w = 'w-biru', kecil = false) => `<div class="ubin ${w} ${kecil ? 'kecil' : ''}">${ikon(ik)}</div>`;
const catatan = (teks, ik = 'lampu', w = 'w-biru') => `<div class="catatan ${w}">${ikon(ik)}<div>${teks}</div></div>`;
const kosong = (judul, ket = '', ik = 'surat') => `<div class="kosong"><div class="ubin">${ikon(ik)}</div><b>${esc(judul)}</b>${esc(ket)}</div>`;
const memuat = (t = 'Memuat data…') => `<div class="memuat">${esc(t)}</div>`;

/* ---------------- Referensi bantuan (sama dengan mobile & includes/bantuan.php) ---------------- */
const JENIS_BANTUAN = [
  ['PKH', 'PKH', 'Program Keluarga Harapan'],
  ['BPNT', 'BPNT / Sembako', 'Bantuan Pangan Non Tunai'],
  ['BLT', 'BLT Dana Desa', 'Bantuan Langsung Tunai dari dana desa'],
  ['PBI-JK', 'PBI-JK', 'Iuran BPJS Kesehatan ditanggung pemerintah'],
  ['PIP', 'PIP', 'Program Indonesia Pintar untuk anak sekolah'],
  ['Bantuan Lainnya', 'Bantuan lainnya', 'Bantuan sosial dari program lain'],
];
const KET_DESIL = ['Sangat miskin', 'Miskin', 'Hampir miskin', 'Rentan miskin', 'Rentan', 'Menengah bawah', 'Menengah', 'Menengah atas', 'Mampu', 'Sangat mampu'];
const labelBantuan = (k) => (JENIS_BANTUAN.find((j) => j[0] === k) || [k, k])[1];
function skalaDesil(d) {
  let h = '<div class="skala-desil">';
  for (let n = 1; n <= 10; n++) {
    const w = n <= 4 ? 'var(--hijau)' : n === 5 ? 'var(--kuning)' : 'var(--biru)';
    const isi = d && n <= d;
    h += `<i style="background:${isi ? w : 'color-mix(in srgb, ' + w + ' 14%, white)'};color:${isi ? '#fff' : w};${d === n ? 'outline:2px solid var(--malam);outline-offset:1px' : ''}">${n}</i>`;
  }
  return h + '</div>';
}

/* ---------------- Sesi & API ---------------- */
const Sesi = {
  get token() { try { return localStorage.getItem('admistra_token'); } catch { return null; } },
  set token(v) { try { v ? localStorage.setItem('admistra_token', v) : localStorage.removeItem('admistra_token'); } catch { /* abaikan */ } },
  get pengguna() { try { return JSON.parse(localStorage.getItem('admistra_pengguna') || 'null'); } catch { return null; } },
  set pengguna(v) { try { v ? localStorage.setItem('admistra_pengguna', JSON.stringify(v)) : localStorage.removeItem('admistra_pengguna'); } catch { /* abaikan */ } },
};

class GalatApi extends Error {
  constructor(pesan, http = 0, kode = null) { super(pesan); this.http = http; this.kode = kode; }
}

function infoPeramban() {
  const ua = navigator.userAgent;
  const b = /Edg\//.test(ua) ? 'Edge' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : 'Peramban';
  const os = /Windows/.test(ua) ? 'Windows' : /Android/.test(ua) ? 'Android' : /Mac OS/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : '';
  return `Web · ${b}${os ? ' di ' + os : ''}`;
}

const Api = {
  dasar: '../api/index.php',
  url(rute, q = {}) {
    const p = new URLSearchParams({ r: rute });
    // Admin kabupaten: filter desa terpilih dipakai otomatis
    if (typeof App !== 'undefined' && App.jenis === 'pusat' && App.desaFilter && !('desa_id' in q)) p.set('desa_id', App.desaFilter);
    Object.entries(q).forEach(([k, v]) => { if (v !== undefined && v !== null && v !== '') p.set(k, v); });
    return `${this.dasar}?${p}`;
  },
  async kirim(url, opsi = {}) {
    const h = { Accept: 'application/json', ...(opsi.headers || {}) };
    if (Sesi.token) h['X-Admistra-Token'] = Sesi.token;
    let res, teks;
    try {
      res = await fetch(url, { ...opsi, headers: h });
      teks = await res.text();
    } catch (e) {
      throw new GalatApi('Tidak bisa terhubung ke server. Pastikan Apache & MySQL di XAMPP menyala.');
    }
    let j;
    try { j = JSON.parse(teks); } catch {
      throw new GalatApi(`Balasan server tidak valid (${res.status}). ${teks.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140)}`, res.status);
    }
    if (!j.ok) {
      if (['SESI_HABIS', 'AKUN_NONAKTIF'].includes(j.kode)) App.keluarPaksa(j.pesan);
      throw new GalatApi(j.pesan || `Terjadi kesalahan (${res.status}).`, res.status, j.kode);
    }
    return j.data;
  },
  get(rute, q) { return this.kirim(this.url(rute, q)); },
  post(rute, isi = {}) {
    return this.kirim(this.url(rute), {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...isi, perangkat_info: infoPeramban() }),
    });
  },
  unggah(rute, form) { return this.kirim(this.url(rute), { method: 'POST', body: form }); },
  /** Unduh berkas (mis. laporan PDF) lalu simpan lewat peramban */
  async unduh(rute, q, namaBerkas) {
    const res = await fetch(this.url(rute, q), { headers: Sesi.token ? { 'X-Admistra-Token': Sesi.token } : {} });
    const jenis = res.headers.get('Content-Type') || '';
    if (!res.ok || !jenis.includes('pdf')) {
      let pesan = 'Server tidak mengirim berkas PDF.';
      try { pesan = (await res.json()).pesan || pesan; } catch (e) { /* bukan JSON */ }
      throw new Error(pesan);
    }
    const url = URL.createObjectURL(await res.blob());
    const a = document.createElement('a');
    a.href = url; a.download = namaBerkas; document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 4000);
  },
  async gambar(rute, q) {
    const res = await fetch(this.url(rute, q), { headers: Sesi.token ? { 'X-Admistra-Token': Sesi.token } : {} });
    if (!res.ok) return null;
    return URL.createObjectURL(await res.blob());
  },
};

/* ---------------- Toast, dialog, konfirmasi ---------------- */
function toast(teks) {
  let w = document.querySelector('.toast-wadah');
  if (!w) { w = document.createElement('div'); w.className = 'toast-wadah'; document.body.appendChild(w); }
  const t = document.createElement('div');
  t.className = 'toast';
  t.innerHTML = `${ikon('info')}<span>${esc(teks)}</span>`;
  w.appendChild(t);
  setTimeout(() => t.remove(), 3800);
}

/** Buka dialog. Kembalikan { el, tutup } */
function dialog({ judul, ik = 'info', warna = 'w-biru', isi = '', kaki = '', lebar = false, onTutup }) {
  const latar = document.createElement('div');
  latar.className = 'layar-gelap';
  latar.innerHTML = `<div class="dialog ${lebar ? 'lebar' : ''}" role="dialog" aria-modal="true">
      <div class="kepala">${ubin(ik, warna, true)}<h3>${esc(judul)}</h3><button class="tombol hantu" data-tutup aria-label="Tutup">${ikon('x')}</button></div>
      <div class="isi">${isi}</div>${kaki ? `<div class="kaki">${kaki}</div>` : ''}</div>`;
  const tutup = () => { latar.remove(); document.removeEventListener('keydown', esc_); onTutup && onTutup(); };
  const esc_ = (e) => { if (e.key === 'Escape') tutup(); };
  latar.addEventListener('mousedown', (e) => { if (e.target === latar) tutup(); });
  latar.querySelectorAll('[data-tutup]').forEach((b) => b.addEventListener('click', tutup));
  document.addEventListener('keydown', esc_);
  document.body.appendChild(latar);
  const fokus = latar.querySelector('input,select,textarea');
  fokus && setTimeout(() => fokus.focus(), 50);
  return { el: latar, tutup };
}

function konfirmasi(judul, pesan, teksYa = 'Lanjutkan', bahaya = false) {
  return new Promise((selesai) => {
    let jawab = false;
    const d = dialog({
      judul, ik: bahaya ? 'peringatan' : 'info', warna: bahaya ? 'w-merah' : 'w-biru',
      isi: `<p style="margin:0;color:var(--teks-2)">${esc(pesan)}</p>`,
      kaki: `<button class="tombol kedua" data-tutup>Batal</button><button class="tombol ${bahaya ? 'bahaya' : 'utama'}" data-ya>${esc(teksYa)}</button>`,
      onTutup: () => selesai(jawab),
    });
    d.el.querySelector('[data-ya]').addEventListener('click', () => { jawab = true; d.tutup(); });
  });
}

/** Jalankan aksi tombol dengan status sibuk + tampilkan galat */
async function aksi(tombol, kerja, berhasil) {
  const asli = tombol ? tombol.innerHTML : '';
  if (tombol) { tombol.disabled = true; tombol.innerHTML = '<span class="putar"></span>' + (tombol.dataset.sibuk || 'Memproses…'); }
  try {
    const h = await kerja();
    if (berhasil) toast(berhasil);
    return h;
  } catch (e) {
    toast(e.message || 'Terjadi kesalahan.');
    throw e;
  } finally {
    if (tombol && tombol.isConnected) { tombol.disabled = false; tombol.innerHTML = asli; }
  }
}

/* ---------------- Cetak & pratinjau HTML ---------------- */
function cetakHtml(html) {
  const f = document.createElement('iframe');
  f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
  document.body.appendChild(f);
  f.srcdoc = html;
  f.onload = () => {
    setTimeout(() => {
      f.contentWindow.focus();
      f.contentWindow.print();
      setTimeout(() => f.remove(), 60000);
    }, 400);
  };
}

/** Kertas A4 yang menyesuaikan lebar wadah */
function pratinjau(wadah, html) {
  wadah.innerHTML = '<div class="kertas-wadah"><iframe title="Pratinjau surat"></iframe></div>';
  const kw = wadah.firstElementChild;
  const f = kw.querySelector('iframe');
  f.srcdoc = html;
  const sesuai = () => {
    const lebarA4 = 794;
    const tersedia = kw.clientWidth - 36;
    const s = Math.min(1, tersedia / lebarA4);
    f.style.width = lebarA4 + 'px';
    f.style.height = '1123px';
    f.style.transform = `scale(${s})`;
    kw.style.height = (1123 * s + 36) + 'px';
  };
  sesuai();
  new ResizeObserver(sesuai).observe(kw);
}

/* ---------------- Grafik (SVG) ---------------- */
const Grafik = {
  /** Garis halus multi-seri, seperti dasbor */
  garis(label, seri, tinggi = 260) {
    const L = 640, P = { l: 44, r: 16, t: 16, b: 30 };
    const maks = Math.max(1, ...seri.flatMap((s) => s.data));
    const atap = Math.ceil(maks / 4) * 4 || 4;
    const x = (i) => P.l + (label.length === 1 ? (L - P.l - P.r) / 2 : i * (L - P.l - P.r) / (label.length - 1));
    const y = (v) => P.t + (tinggi - P.t - P.b) * (1 - v / atap);
    let s = `<svg viewBox="0 0 ${L} ${tinggi}">`;
    for (let k = 0; k <= 4; k++) {
      const v = atap * k / 4;
      s += `<line x1="${P.l}" x2="${L - P.r}" y1="${y(v)}" y2="${y(v)}" stroke="#E5E9F2"/><text x="${P.l - 10}" y="${y(v) + 4}" text-anchor="end" font-size="11" fill="#7A84A1">${Math.round(v)}</text>`;
    }
    label.forEach((l, i) => { s += `<text x="${x(i)}" y="${tinggi - 8}" text-anchor="middle" font-size="11" fill="#7A84A1">${esc(l)}</text>`; });
    seri.forEach((sr, si) => {
      const t = sr.data.map((v, i) => `${x(i)},${y(v)}`).join(' ');
      const id = 'g' + Math.random().toString(36).slice(2, 8) + si;
      s += `<defs><linearGradient id="${id}a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${sr.w}" stop-opacity=".28"/><stop offset="1" stop-color="${sr.w}" stop-opacity="0"/></linearGradient>
        <linearGradient id="${id}b" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#0B3BC4"/><stop offset=".5" stop-color="${sr.w}"/><stop offset="1" stop-color="#5FB0FF"/></linearGradient>
        <filter id="${id}c" x="-10%" y="-30%" width="120%" height="160%"><feDropShadow dx="0" dy="6" stdDeviation="6" flood-color="${sr.w}" flood-opacity=".35"/></filter></defs>`;
      s += `<polygon points="${P.l},${y(0)} ${t} ${x(sr.data.length - 1)},${y(0)}" fill="url(#${id}a)"/>`;
      s += `<polyline points="${t}" fill="none" stroke="url(#${id}b)" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round" filter="url(#${id}c)"/>`;
      sr.data.forEach((v, i) => { s += `<circle cx="${x(i)}" cy="${y(v)}" r="4.5" fill="#fff" stroke="${sr.w}" stroke-width="2.5"><title>${esc(label[i])}: ${v}</title></circle>`; });
    });
    return s + '</svg>';
  },
  /** Daftar batang mendatar */
  mendatar(data, w = 'var(--biru)', maksBaris = 8) {
    if (!data || !data.length) return '<p class="sub" style="margin:0">Belum ada data.</p>';
    const tampil = data.slice(0, maksBaris);
    const m = Math.max(1, ...tampil.map((d) => d.jumlah));
    return tampil.map((d) => `<div class="batang-baris"><div class="teks"><span>${esc(d.label)}</span><b>${angka(d.jumlah)}</b></div>
      <div class="jalur"><i style="width:${(d.jumlah / m * 100).toFixed(1)}%;--w:${w}"></i></div></div>`).join('');
  },
  /** Batang tegak 7 hari, sama dengan GrafikBatang di aplikasi mobile (batang terakhir disorot) */
  batang(data, sorot = null) {
    if (!data || !data.length) return '<p class="sub" style="margin:0">Belum ada data.</p>';
    const m = Math.max(1, ...data.map((d) => d.jumlah));
    const s = sorot === null ? data.length - 1 : sorot;
    return `<div class="grafik-batang">${data.map((d, i) => `<div class="kolom-batang ${i === s ? 'sorot' : ''}">
      <span class="nilai">${angka(d.jumlah)}</span><i style="height:${Math.max(3, d.jumlah / m * 100).toFixed(1)}%"></i><span class="label">${esc(d.label)}</span></div>`).join('')}</div>`;
  },
  /** Donat status surat */
  donat(selesai, proses, tolak) {
    const total = selesai + proses + tolak;
    const R = 52, K = 2 * Math.PI * R;
    let mulai = 0, busur = '';
    [[selesai, '#0E9F6E'], [proses, '#D98A06'], [tolak, '#E5484D']].forEach(([n, w]) => {
      if (!n) return;
      const p = n / total * K;
      busur += `<circle r="${R}" cx="70" cy="70" fill="none" stroke="${w}" stroke-width="16" stroke-dasharray="${Math.max(p - 3, 1)} ${K}" stroke-dashoffset="${-mulai}" stroke-linecap="round" transform="rotate(-90 70 70)"/>`;
      mulai += p;
    });
    const leg = (l, n, w) => `<div class="donat-baris"><i style="background:${w}"></i><span>${l}</span><b>${n}</b></div>`;
    return `<div class="donat"><svg viewBox="0 0 140 140"><circle r="${R}" cx="70" cy="70" fill="none" stroke="#EEF3FF" stroke-width="16"/>${busur}
    <text x="70" y="68" text-anchor="middle" font-size="26" font-weight="800" fill="#101935">${total}</text><text x="70" y="88" text-anchor="middle" font-size="11" fill="#7A84A1">surat</text></svg>
    <div class="donat-ket">${leg('Selesai', selesai, '#0E9F6E')}${leg('Diproses', proses, '#D98A06')}${leg('Ditolak', tolak, '#E5484D')}</div></div>`;
  },
};

/* ---------------- Router hash (#/rute/param?q=...) ---------------- */
const Rute = {
  peta: {},
  daftar(pola, fn) { this.peta[pola] = fn; },
  sekarang() {
    const h = location.hash.replace(/^#\/?/, '') || 'beranda';
    const [jalur, qs] = h.split('?');
    const bagian = jalur.split('/').filter(Boolean);
    return { jalur, bagian, q: Object.fromEntries(new URLSearchParams(qs || '')) };
  },
  ke(h) { location.hash = '#/' + h.replace(/^#?\/?/, ''); },
};

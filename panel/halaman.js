/* =====================================================================
   ADMISTRA Panel Web — halaman bersama, sekretaris desa, kepala desa
===================================================================== */
'use strict';

const DASAR_WEB = new URL('../', location.href).href; // http://host/admistra/

/* ---------------- Komponen kecil ---------------- */
function statKartu(ik, w, label, nilai, ket = '', rute = '') {
  /* Sama dengan StatKartu di aplikasi mobile: ubin ikon + panah, angka besar, label, keterangan */
  return `<div class="kartu stat a-${w.replace('w-', '')} ${rute ? 'klik' : ''}" ${rute ? `onclick="Rute.ke('${rute}')"` : ''}>
    <div class="stat-atas">${ubin(ik, w)}${rute ? `<span class="stat-panah"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg></span>` : ''}</div>
    <div class="angka">${nilai}</div><div class="stat-label">${esc(label)}</div>${ket ? `<div class="ket">${ket}</div>` : ''}</div>`;
}
/* Kartu aksi besar bergradasi (KartuAksiBesarUmum di mobile) */
function aksiBesar(ik, judul, ket, tombol, rute, onclick = '') {
  const klik = onclick || `Rute.ke('${rute}')`;
  return `<div class="aksi-besar klik" onclick="${klik}"><div class="isi"><h3>${esc(judul)}</h3><p>${ket}</p>
    <span class="tombol-pil">${esc(tombol)}${ikon('kanan')}</span></div><div class="ikon-besar">${ikon(ik)}</div></div>`;
}
const barisInfo = (l, v) => `<div class="baris-info"><span>${esc(l)}</span><b>${v === null || v === undefined || v === '' ? '-' : esc(v)}</b></div>`;
function kartuPerhatian(daftar) {
  const ikonTipe = { kios: ['wifiMati', 'w-merah'], keamanan: ['kunci', 'w-kuning'], wajah: ['wajah', 'w-ungu'], surat: ['surat', 'w-biru'] };
  const tujuan = { kios: 'perangkat', keamanan: 'profil', wajah: 'penduduk?filter=tanpa_wajah', surat: 'surat' };
  return `<div class="kartu perhatian"><div class="kepala-kartu">${ubin('lonceng', 'w-oranye', true)}<h3>Perlu perhatian</h3>${daftar.length ? `<span class="kanan">${lencana(String(daftar.length), 'w-biru', null, true)}</span>` : ''}</div>
    ${daftar.length ? daftar.slice(0, 5).map((p) => { const [ik, w] = ikonTipe[p.tipe] || ['info', 'w-biru']; return `<div class="daftar-item klik" onclick="Rute.ke('${tujuan[p.tipe] || 'surat'}')">${ubin(ik, w, true)}<div class="isi"><b>${esc(p.judul)}</b><small>${esc(p.keterangan)}</small></div>${ikon('kanan')}</div>`; }).join('')
      : catatan('Semua layanan berjalan normal.', 'cekLingkar', 'w-hijau')}</div>`;
}
const ikonKanal = (s) => (s === 'kios' ? ['tablet', 'w-sian'] : s === 'sekdes' ? ['ubah', 'w-ungu'] : ['kios', 'w-biru']);
function tabelSurat(item, kosongTeks = 'Belum ada surat', ringkas = false) {
  if (!item.length) return kosong(kosongTeks, 'Surat dari kios, aplikasi sekdes, dan web tampil di sini.', 'surat');
  if (ringkas) {
    return `<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Pemohon</th><th>Surat</th><th>Waktu</th><th>Status</th></tr></thead><tbody>
    ${item.map((s) => `<tr class="klik" onclick="Rute.ke('surat/${s.id}')">
      <td><div class="sel-orang">${avatar(s.nama, 36)}<div><b>${esc(s.nama)}</b><span class="redup">${esc(s.nik || '-')}</span></div></div></td>
      <td><b style="display:block;font-weight:600">${esc(s.jenis_surat || '-')}</b><span class="redup">${s.desa && App.jenis === 'pusat' && !App.desaFilter ? esc(s.desa) + ' · ' : ''}${esc(s.kanal)} · ${esc(s.nomor_surat || '-')}</span></td>
      <td class="redup" style="white-space:nowrap">${esc(waktuRelatif(s.waktu))}</td><td>${lencanaStatus(s.status)}</td></tr>`).join('')}
    </tbody></table></div>`;
  }
  return `<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Pemohon</th><th>Jenis surat</th><th>Nomor</th><th>Kanal</th><th>Waktu</th><th>Status</th></tr></thead><tbody>
    ${item.map((s) => {
    const [ik, w] = ikonKanal(s.sumber); return `<tr class="klik" onclick="Rute.ke('surat/${s.id}')">
      <td><div class="sel-orang">${avatar(s.nama, 36)}<div><b>${esc(s.nama)}</b><span class="redup">${esc(s.nik || '-')}</span></div></div></td>
      <td>${esc(s.jenis_surat || '-')}${s.desa && App.jenis === 'pusat' && !App.desaFilter ? `<span class="redup" style="display:block">${esc(s.desa)}</span>` : ''}</td><td class="redup">${esc(s.nomor_surat || '-')}</td>
      <td><span style="display:inline-flex;gap:8px;align-items:center">${ubin(ik, w, true)}<span><b style="display:block;font-weight:600">${esc(s.kanal)}</b><span class="redup">${esc(s.petugas || '')}</span></span></span></td>
      <td class="redup">${esc(waktuRelatif(s.waktu))}</td><td>${lencanaStatus(s.status)}</td></tr>`;
  }).join('')}
  </tbody></table></div>`;
}
function navHalaman(d, hal, onPindah, satuan = 'data') {
  return `<div class="halaman-nav"><span>${angka(d.total)} ${satuan}</span><span style="display:flex;gap:8px">
    <button class="tombol kedua kecil" data-hal="${hal - 1}" ${hal <= 1 ? 'disabled' : ''}>${ikon('kiri')}Sebelumnya</button>
    <button class="tombol kedua kecil" data-hal="${hal + 1}" ${!d.lagi ? 'disabled' : ''}>Berikutnya${ikon('kanan')}</button></span></div>`;
}
function pasangNav(el, onPindah) {
  el.querySelectorAll('[data-hal]').forEach((b) => b.addEventListener('click', () => onPindah(+b.dataset.hal)));
}
const tundaKetik = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

/* =================================================================
   BERANDA (berbeda per peran)
================================================================= */
Halaman.beranda = async (el, r, masih) => {
  /* Susunan sama dengan beranda aplikasi mobile (SekdesApp / KadesApp / PusatApp) */
  const jenis = App.jenis;
  const p = App.pengguna;
  const kabupaten = jenis === 'pusat' && !App.desaFilter;
  const kini = new Date();
  const [b, pr, lap] = await Promise.all([
    Api.get('beranda'),
    jenis === 'kades' ? Api.get('perangkat').catch(() => null) : Promise.resolve(null),
    jenis === 'kades' ? Api.get('laporan', { bulan: kini.getMonth() + 1, tahun: kini.getFullYear() }).catch(() => null) : Promise.resolve(null),
  ]);
  if (!masih()) return;
  App.perbaruiRingkas(b);

  const naik = b.surat_bulan_lalu > 0 ? Math.round((b.surat_bulan_ini - b.surat_bulan_lalu) * 100 / b.surat_bulan_lalu) : null;
  const st = b.status_bulan || {};
  const persenBansos = b.penduduk > 0 ? Math.round(b.penerima_bansos * 100 / b.penduduk) : 0;
  const kanal = b.kanal_bulan || [];
  const suratMandiri = (kanal.find((k) => /^kios/i.test(k.label)) || {}).jumlah || 0;
  const kaca = (isi) => kotakKaca(isi);

  /* ---------- Kepala halaman (KepalaHalaman + RingkasKaca) ---------- */
  const sub = jenis === 'pusat' ? `${kabupaten ? 'Admin Kabupaten' : esc(b.desa)} · ${tanggalPanjang()}` : `${tanggalPanjang()} · ${esc(b.desa)}`;
  let bawah;
  if (jenis === 'kades') {
    bawah = `<a class="angka-kepala" href="#/surat"><small>Surat bulan ini</small><span><b>${angka(b.surat_bulan_ini)}</b>
        ${naik !== null ? `<i class="naik-turun ${naik >= 0 ? 'naik' : 'turun'}">${ikon(naik >= 0 ? 'naik' : 'turun')}${naik >= 0 ? '+' : ''}${naik}% dari bulan lalu</i>` : ''}</span></a>`
      + kaca([[angka(b.surat_hari_ini), 'Hari ini', 'surat'], [`${b.kios_online}/${b.kios_total}`, 'Kios online', 'perangkat'], [angka(b.penerima_bansos), 'Data bansos', 'bansos']]);
  } else if (jenis === 'pusat') {
    bawah = kaca([[angka(kabupaten ? b.jumlah_desa : 1), kabupaten ? 'Desa' : 'Desa dipilih', 'desa'], [angka(b.penduduk), 'Penduduk', 'penduduk'], [angka(b.surat_hari_ini), 'Surat hari ini', 'surat']]);
  } else {
    bawah = kaca([[angka(b.surat_hari_ini), 'Surat hari ini', 'surat'], [angka(b.surat_bulan_ini), 'Bulan ini', 'laporan'], [`${b.template_aktif}/${b.template_total}`, 'Template di kios', 'template']]);
  }
  const spanduk = `<section class="spanduk"><div class="baris"><div><p>${sub}</p><h1>${salam()}, ${esc(namaSapa(p.nama))} 👋</h1></div>
      <div class="aksi"><button class="tombol kedua ikon-saja" onclick="App.tampil()" title="Muat ulang">${ikon('segar')}</button>
      <button class="tombol kedua" id="unduhRingkas">${ikon('unduh')}Ringkasan</button></div></div>${bawah}</section>`;

  /* ---------- Kartu-kartu bersama ---------- */
  const kartuGrafik = `<div class="kartu klik kartu-grafik" onclick="Rute.ke('surat')"><div class="kepala-kartu">${ubin('grafik', 'w-biru', true)}<h3>Surat 7 hari terakhir</h3><a class="kanan" href="#/surat">${jenis === 'sekdes' ? 'Riwayat' : 'Lihat'}</a></div>
      ${Grafik.batang(b.mingguan)}</div>`;
  const kartuStatus = `<div class="kartu"><div class="kepala-kartu">${ubin('cekLingkar', 'w-hijau', true)}<h3>Status surat bulan ini</h3></div>
${Grafik.donat(st.berhasil || 0, st.diproses || 0, st.ditolak || 0)}</div>`;
  const perhatian = (b.perhatian || []).length ? kartuPerhatian(b.perhatian) : '';
  const kartuSurat = `<div class="kartu"><div class="kepala-kartu">${ubin('surat', 'w-biru', true)}<h3>Surat terbaru</h3><a class="kanan" href="#/surat">Lihat semua</a></div>${tabelSurat(b.surat_terbaru, 'Belum ada surat', true)}</div>`;
  const jarak = '<div class="jarak"></div>';

  let isi;
  if (jenis === 'sekdes') {
    /* Sekdes: Kios terkendala → Warga & Bansos → Perlu perhatian → Grafik → Status → Surat terbaru */
    isi = `<div class="kisi baris-aksi">
        ${aksiBesar('cetak', 'Kios terkendala?', 'Cetak surat manual untuk warga langsung dari panel ini.', 'Cetak manual', 'cetak')}
        ${statKartu('warga', 'w-sian', 'Warga terdata', angka(b.penduduk), 'lihat data warga', 'penduduk')}
        ${statKartu('bansos', 'w-hijau', 'Data bansos', angka(b.penerima_bansos), `${persenBansos}% warga menerima`, 'bansos')}
      </div>${jarak}
      <div class="kisi k21">${kartuGrafik}<div class="kolom-samping">${perhatian ? perhatian + jarak : ''}${kartuStatus}</div></div>${jarak}
      ${kartuSurat}`;
  } else if (jenis === 'kades') {
    /* Kades: Bansos & Surat mandiri → Template → Kios & sekdes → Perlu perhatian → Grafik → Jenis → Status → Surat terbaru */
    const baris = pr ? [
      ...pr.kios.slice(0, 3).map((k) => `<div class="daftar-item">${ubin('tablet', k.online && k.aktif ? 'w-sian' : 'w-abu', true)}<div class="isi"><b>${esc(k.kode)}</b><small>${k.teraktivasi ? `${k.surat_hari_ini || 0} surat hari ini · ${esc(waktuRelatif(k.last_seen))}` : 'Belum diaktivasi'}</small></div>${lencanaOnline(k.online, k.aktif)}</div>`),
      ...pr.akun.slice(0, 3).map((a) => `<div class="daftar-item">${avatar(a.nama, 38, fotoAkun(a))}<div class="isi"><b>${esc(a.nama)}</b><small>${esc(a.peran)}${a.last_seen ? ' · ' + esc(waktuRelatif(a.last_seen)) : ''}</small></div>${lencanaOnline(a.online, a.aktif)}</div>`),
    ].join('') : '';
    const kartuPerangkat = `<div class="kartu"><div class="kepala-kartu">${ubin('wifi', 'w-hijau', true)}<h3>Kios & sekdes</h3><a class="kanan" href="#/perangkat">Lihat</a></div>
      ${baris || '<p class="sub">Belum ada perangkat.</p>'}</div>`;
    const jenisSurat = lap && lap.jenis ? lap.jenis : [];
    const kartuJenis = `<div class="kartu"><div class="kepala-kartu">${ubin('daftar', 'w-ungu', true)}<h3>Jenis surat bulan ini</h3></div>
      ${jenisSurat.length ? Grafik.mendatar(jenisSurat.map((j) => ({ label: j.label, jumlah: j.jumlah })), 'var(--ungu)', 6) : '<p class="sub" style="margin:0">Belum ada surat bulan ini.</p>'}</div>`;
    isi = `<div class="kisi baris-aksi">
        ${statKartu('bansos', 'w-hijau', 'Data bansos', angka(b.penerima_bansos), `${persenBansos}% dari ${angka(b.penduduk)} warga`, 'bansos')}
        ${statKartu('tablet', 'w-sian', 'Surat mandiri', angka(suratMandiri), 'lewat kios bulan ini', 'surat')}
        ${aksiBesar('template', 'Template surat', `${b.template_aktif} dari ${b.template_total} template tampil di kios. Lihat isi & pratinjaunya.`, 'Lihat template', 'template')}
      </div>${jarak}
      <div class="kisi k21">${kartuGrafik}<div class="kolom-samping">${kartuPerangkat}</div></div>${jarak}
      <div class="kisi ${perhatian ? 'k3' : 'k2'}">${perhatian}${kartuJenis}${kartuStatus}</div>${jarak}
      ${kartuSurat}`;
  } else {
    /* Pusat: 4 kartu angka → Perlu perhatian → Desa & status kios → Grafik → Kanal layanan → Surat terbaru */
    const perangkatOn = (b.kios_online || 0) + (b.akun_online || 0);
    const perangkatTotal = (b.kios_total || 0) + (b.akun_total || 0);
    const stat = statKartu('wajah', 'w-ungu', 'Belum ada wajah', angka(b.tanpa_wajah), 'belum bisa pakai kios', 'penduduk?filter=tanpa_wajah')
      + statKartu('bansos', 'w-hijau', 'Data bansos', angka(b.penerima_bansos), `${persenBansos}% penduduk menerima`, 'penduduk?filter=bansos')
      + statKartu('surat', 'w-biru', 'Surat bulan ini', angka(b.surat_bulan_ini), naik !== null ? `${naik >= 0 ? '+' : ''}${naik}% dari bulan lalu` : `${b.surat_hari_ini} hari ini`, 'surat')
      + statKartu('wifi', 'w-oranye', 'Perangkat online', `${perangkatOn}/${perangkatTotal}`, `${b.kios_online}/${b.kios_total} kios · ${b.akun_online || 0}/${b.akun_total || 0} akun`, 'perangkat');
    const daftarDesa = (b.desa_ringkas || []);
    const warnaDesa = ['w-biru', 'w-ungu', 'w-sian', 'w-hijau', 'w-kuning', 'w-oranye'];
    const kartuDesa = kabupaten ? `<div class="kartu"><div class="kepala-kartu">${ubin('gedung', 'w-biru', true)}<h3>Desa & status kios</h3><a class="kanan" href="#/desa">Kelola</a></div>
      ${!daftarDesa.length ? kosong('Belum ada desa', 'Tambahkan desa pertama di menu Desa.', 'gedung') : daftarDesa.map((d, i) => `<div class="daftar-item klik" data-desa="${d.id}">
        ${ubin('gedung', d.aktif ? warnaDesa[i % warnaDesa.length] : 'w-abu', true)}<div class="isi"><b>${esc(d.nama)}</b><small>${angka(d.penduduk)} warga · ${angka(d.surat_bulan)} surat bln ini</small></div>
        ${!d.aktif ? lencana('Nonaktif', 'w-abu', 'daya') : lencana(`${d.kios_online}/${d.kios_total} kios`, d.kios_online > 0 ? 'w-hijau' : 'w-abu', d.kios_online > 0 ? 'wifi' : 'wifiMati')}${ikon('kanan')}</div>`).join('')}</div>` : '';
    const kartuKanal = `<div class="kartu"><div class="kepala-kartu">${ubin('kios', 'w-sian', true)}<h3>Kanal layanan bulan ini</h3></div>
      ${kanal.length ? Grafik.mendatar(kanal, 'var(--sian)', 4) : '<p class="sub" style="margin:0">Belum ada surat bulan ini.</p>'}</div>`;
    isi = `<div class="kisi k4">${stat}</div>${jarak}
      ${kartuDesa ? `<div class="kisi k21">${kartuDesa}<div class="kolom-samping">${perhatian || kartuPerhatian([])}</div></div>${jarak}` : (perhatian ? perhatian + jarak : '')}
      <div class="kisi k21">${kartuGrafik}<div class="kolom-samping">${kartuKanal}</div></div>${jarak}
      ${kartuSurat}`;
  }

  el.innerHTML = spanduk + isi;

  el.querySelectorAll('[data-desa]').forEach((tr) => tr.addEventListener('click', () => {
    App.desaFilter = tr.dataset.desa;
    const sel = document.getElementById('pilihDesa'); if (sel) sel.value = tr.dataset.desa;
    App.tampil();
  }));
  document.getElementById('unduhRingkas').addEventListener('click', (e) => {
    const d = new Date();
    aksi(e.currentTarget, async () => {
      const l = await Api.get('laporan', { bulan: d.getMonth() + 1, tahun: d.getFullYear(), html: 1 });
      cetakHtml(l.html);
    });
  });
};

/* =================================================================
   SURAT — daftar & detail
================================================================= */
Halaman.surat = async (el, r, masih) => {
  if (r.bagian[1]) return detailSurat(el, +r.bagian[1], masih);
  const jenis = App.jenis;
  let q = r.q.q || '';
  let filter = r.q.filter || 'semua';
  let hal = 1;
  const judul = jenis === 'kades' ? 'Surat dicetak' : jenis === 'pusat' ? 'Riwayat cetak' : 'Riwayat surat';
  const subJudul = jenis === 'kades' ? 'Surat dari kios & sekdes' : jenis === 'pusat' ? 'Semua surat dari kios & sekdes' : 'Semua surat dari kios & cetak manual';
  el.innerHTML = `${kepala(judul, subJudul,
    jenis === 'sekdes' ? `<a class="tombol utama" href="#/cetak">${ikon('cetak')}Cetak manual</a>` : '')}
    <div class="kartu">
      <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:14px">
        <div class="kolom-cari" style="max-width:420px">${ikon('cari')}<input id="cariSurat" placeholder="Cari nama, NIK, nomor, jenis surat…" value="${esc(q)}"></div>
      </div>
      <div class="chip-baris" id="chipSurat">${[['semua', 'Semua'], ['hari', 'Hari ini'], ['minggu', '7 hari'], ['bulan', 'Bulan ini'], ['kios', 'Dari kios'], ['sekdes', 'Cetak manual'], ['diproses', 'Diproses'], ['ditolak', 'Ditolak']]
      .map(([k, l]) => `<button class="chip ${k === filter ? 'aktif' : ''}" data-f="${k}">${l}</button>`).join('')}</div>
      <div id="isiSurat">${memuat()}</div>
    </div>`;
  const isi = el.querySelector('#isiSurat');
  const muat = async () => {
    isi.innerHTML = memuat();
    const prm = { q, hal };
    if (['hari', 'minggu', 'bulan'].includes(filter)) prm.periode = filter;
    if (['kios', 'sekdes'].includes(filter)) prm.sumber = filter;
    if (['diproses', 'ditolak'].includes(filter)) prm.status = filter;
    try {
      const d = await Api.get('surat', prm);
      if (!masih()) return;
      isi.innerHTML = tabelSurat(d.item, 'Tidak ada surat') + navHalaman(d, hal, null, 'surat');
      pasangNav(isi, (h) => { hal = h; muat(); });
    } catch (e) { isi.innerHTML = kosong('Gagal memuat', e.message, 'peringatan'); }
  };
  el.querySelector('#cariSurat').addEventListener('input', tundaKetik((e) => { q = e.target.value.trim(); hal = 1; muat(); }));
  el.querySelectorAll('#chipSurat .chip').forEach((c) => c.addEventListener('click', () => {
    filter = c.dataset.f; hal = 1;
    el.querySelectorAll('#chipSurat .chip').forEach((x) => x.classList.toggle('aktif', x === c));
    muat();
  }));
  await muat();
};

async function detailSurat(el, id, masih) {
  const s = await Api.get('surat/detail', { id });
  if (!masih()) return;
  const sekdes = App.jenis === 'sekdes';
  el.innerHTML = `${kepala(s.jenis_surat || 'Surat', esc(s.nomor_surat || 'Tanpa nomor'), sekdes ? `
      <button class="tombol kedua" id="ubahStatus">${ikon('audit')}Ubah status</button>
      <button class="tombol utama" id="cetakUlang">${ikon('cetak')}Cetak ulang</button>` : '', 'surat')}
    <div class="kisi k12">
      <div>
        <div class="kartu">
          <div class="kepala-kartu">${avatar(s.nama, 52)}<div><h3>${esc(s.nama)}</h3><div class="sub">NIK ${esc(s.nik || '-')}</div></div><div class="kanan">${lencanaStatus(s.status)}</div></div>
          ${barisInfo('Kanal', s.kanal)}${barisInfo(s.sumber === 'kios' ? 'Kios' : 'Petugas', s.petugas)}${barisInfo('Waktu cetak', tanggalJam(s.waktu))}${barisInfo('Jumlah cetak', s.jumlah_cetak + ' kali')}
          ${s.status === 'ditolak' && s.alasan_tolak ? '<div class="jarak"></div>' + catatan('Alasan ditolak: ' + esc(s.alasan_tolak), 'peringatan', 'w-merah') : ''}
        </div>
      </div>
      <div class="kartu"><div class="kepala-kartu"><h3>Pratinjau surat</h3></div><div id="kertas"></div></div>
    </div>`;
  pratinjau(el.querySelector('#kertas'), s.html);
  if (!sekdes) return;
  el.querySelector('#cetakUlang').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    cetakHtml(s.html);
    await Api.post('surat/cetak-ulang', { id: s.id });
  }));
  el.querySelector('#ubahStatus').addEventListener('click', () => {
    const opsi = [['berhasil', 'Selesai', 'Surat sudah diserahkan & dicap basah'], ['diproses', 'Diproses', 'Menunggu tanda tangan / pemeriksaan'], ['ditolak', 'Ditolak', 'Surat dibatalkan, wajib isi alasan']];
    const d = dialog({
      judul: 'Ubah status surat', ik: 'audit',
      isi: opsi.map(([v, l, k]) => `<label class="pilih-kartu ${s.status === v ? 'aktif' : ''}"><input type="radio" name="st" value="${v}" ${s.status === v ? 'checked' : ''}><div class="isi"><b>${l}</b><small>${k}</small></div></label>`).join('')
        + `<label class="isian" id="wadahAlasan" style="${s.status === 'ditolak' ? '' : 'display:none'}"><span>Alasan penolakan</span><textarea name="alasan" maxlength="255">${esc(s.alasan_tolak || '')}</textarea></label>`,
      kaki: `<button class="tombol kedua" data-tutup>Batal</button><button class="tombol utama" data-simpan>Simpan</button>`,
    });
    d.el.querySelectorAll('input[name=st]').forEach((i) => i.addEventListener('change', () => {
      d.el.querySelectorAll('.pilih-kartu').forEach((k) => k.classList.toggle('aktif', k.contains(i) && i.checked));
      d.el.querySelector('#wadahAlasan').style.display = i.value === 'ditolak' ? '' : 'none';
    }));
    d.el.querySelector('[data-simpan]').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
      const status = d.el.querySelector('input[name=st]:checked').value;
      await Api.post('surat/status', { id: s.id, status, alasan: d.el.querySelector('textarea').value.trim() });
      d.tutup(); App.tampil();
    }, 'Status surat diperbarui'));
  });
}

/* =================================================================
   TEMPLATE — daftar, lihat, editor (sekdes)
================================================================= */
Halaman.template = async (el, r, masih) => {
  if (r.bagian[1]) return lihatTemplate(el, +r.bagian[1], masih);
  const d = await Api.get('template');
  if (!masih()) return;
  const sekdes = App.jenis === 'sekdes' || App.jenis === 'pusat';
  const t = d.item;
  let tampil = 'semua';
  el.innerHTML = `${kepala('Template surat', sekdes ? 'Template yang tampil akan muncul di kios' : 'Dibuat sekretaris desa',
    sekdes ? `<a class="tombol utama" href="#/editor/0">${ikon('tambah')}Template baru</a>` : '', '',
    kotakKaca([[angka(t.length), 'Semua template', '#', 'data-tampil="semua"'], [angka(t.filter((x) => x.aktif).length), 'Tampil di kios', '#', 'data-tampil="aktif"'],
    [angka(t.filter((x) => !x.aktif).length), 'Disembunyikan', '#', 'data-tampil="sembunyi"']]))}
    <div class="kartu">
      <div class="kolom-cari" style="max-width:420px;margin-bottom:16px">${ikon('cari')}<input id="cariTpl" placeholder="Cari template…"></div>
      <div id="isiTpl"></div>
    </div>`;
  const gambar = (q) => {
    const f = t.filter((x) => (tampil === 'semua' || (tampil === 'aktif') === !!x.aktif)
      && (!q || (x.nama_template + ' ' + x.jenis_surat).toLowerCase().includes(q.toLowerCase())));
    el.querySelector('#isiTpl').innerHTML = !f.length ? kosong('Belum ada template', sekdes ? 'Buat template agar warga bisa mencetak surat di kios.' : 'Template dibuat oleh sekretaris desa.', 'template')
      : `<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Template</th><th>Jenis surat</th><th class="kanan">Dipakai</th><th>Dibuat / diubah oleh</th><th>Diperbarui</th><th>Status</th></tr></thead><tbody>
        ${f.map((x) => `<tr class="klik" onclick="Rute.ke('template/${x.id}')"><td><div class="sel-orang">${ubin('template', x.aktif ? 'w-biru' : 'w-abu', true)}<div><b>${esc(x.nama_template)}</b><span class="redup">${x.bersama ? 'Resmi · semua pekon' : esc(x.desa || '')}${x.kode_klasifikasi ? ' · ' + esc(x.kode_klasifikasi) : ''}${x.jumlah_isian ? ' · ' + x.jumlah_isian + ' pertanyaan' : ''}</span></div></div></td>
          <td>${esc(x.jenis_surat)}</td><td class="kanan"><b>${angka(x.dipakai)}</b></td><td>${esc(x.pembuat || 'Sekretaris desa')}</td><td class="redup">${esc(waktuRelatif(x.diperbarui))}</td>
          <td>${x.aktif ? lencana('Tampil di kios', 'w-hijau') : lencana('Disembunyikan', 'w-abu')}</td></tr>`).join('')}</tbody></table></div>`;
  };
  gambar('');
  el.querySelector('#cariTpl').addEventListener('input', (e) => gambar(e.target.value.trim()));
  el.querySelectorAll('[data-tampil]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    tampil = tampil === a.dataset.tampil ? 'semua' : a.dataset.tampil;
    el.querySelectorAll('[data-tampil]').forEach((x) => x.classList.toggle('aktif', x.dataset.tampil === tampil && tampil !== 'semua'));
    gambar(el.querySelector('#cariTpl').value.trim());
  }));
};

async function lihatTemplate(el, id, masih) {
  const t = await Api.get('template/detail', { id });
  if (!masih()) return;
  const sekdes = App.jenis === 'sekdes' || App.jenis === 'pusat';
  el.innerHTML = `${kepala(t.nama_template, esc(t.jenis_surat), sekdes ? `
      <button class="tombol kedua" id="tplAktif">${ikon(t.aktif ? 'mataTutup' : 'mata')}${t.aktif ? 'Sembunyikan dari kios' : 'Tampilkan di kios'}</button>
      <button class="tombol bahaya" id="tplHapus">${ikon('hapus')}Hapus</button>
      <a class="tombol utama" href="#/editor/${t.id}">${ikon('ubah')}Ubah template</a>` : '', 'template')}
    <div class="kisi k12">
      <div class="kartu"><div class="kepala-kartu">${ubin('template', 'w-biru', true)}<h3>Informasi</h3><div class="kanan">${t.aktif ? lencana('Tampil di kios', 'w-hijau') : lencana('Disembunyikan', 'w-abu')}</div></div>
        ${barisInfo('Jenis surat', t.jenis_surat)}${barisInfo('Berlaku', t.bersama ? 'Semua pekon (template resmi)' : (t.desa || 'Pekon ini'))}${barisInfo('Kode klasifikasi', t.kode_klasifikasi || '-')}
        ${barisInfo('Pertanyaan di kios', t.isian && t.isian.length ? t.isian.map((f) => f.label).join(' · ') : 'Tidak ada')}${barisInfo('Dibuat / diubah', t.pembuat || 'Sekretaris desa')}${barisInfo('Terakhir diubah', tanggalJam(t.diperbarui))}${barisInfo('Sudah dipakai', t.dipakai + ' surat')}</div>
      <div class="kartu"><div class="kepala-kartu"><h3>Pratinjau dengan data contoh</h3></div><div id="kertas"></div></div>
    </div>`;
  pratinjau(el.querySelector('#kertas'), t.pratinjau);
  if (!sekdes) return;
  el.querySelector('#tplAktif').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    await Api.post('template/aktif', { id: t.id, aktif: !t.aktif }); App.tampil();
  }, t.aktif ? 'Template disembunyikan dari kios' : 'Template tampil di kios'));
  el.querySelector('#tplHapus').addEventListener('click', async () => {
    if (!await konfirmasi('Hapus template?', `"${t.nama_template}" akan dihapus dan tidak bisa dipilih lagi di kios. Surat yang sudah dicetak tetap tersimpan.`, 'Hapus', true)) return;
    await aksi(null, () => Api.post('template/hapus', { id: t.id }), 'Template dihapus');
    Rute.ke('template');
  });
}

const TAG_SURAT = [['{{kop_surat}}', 'Kop surat resmi'], ['{{blok_ttd}}', 'TTD Kepala Pekon'], ['{{blok_ttd_dua}}', 'TTD pemohon + Kepala'], ['{{umur}}', 'Umur'],
['{{jabatan_kepala}}', 'Jabatan kepala'], ['{{kecamatan}}', 'Kecamatan'], ['{{kabupaten}}', 'Kabupaten'], ['{{nama}}', 'Nama'], ['{{nik}}', 'NIK'], ['{{no_kk}}', 'No. KK'], ['{{tempat_lahir}}', 'Tempat lahir'], ['{{tanggal_lahir}}', 'Tgl lahir'],
['{{jenis_kelamin}}', 'Jenis kelamin'], ['{{agama}}', 'Agama'], ['{{pekerjaan}}', 'Pekerjaan'], ['{{status_perkawinan}}', 'Status kawin'], ['{{alamat}}', 'Alamat'],
['{{rt_rw}}', 'RT/RW'], ['{{kewarganegaraan}}', 'Kewarganegaraan'], ['{{nomor_surat}}', 'Nomor surat'], ['{{tanggal_surat}}', 'Tanggal surat'], ['{{nama_desa}}', 'Nama desa'], ['{{nama_kades}}', 'Nama kades']];
const JENIS_UMUM = ['Surat Keterangan Domisili', 'Surat Keterangan Tidak Mampu', 'Surat Keterangan Usaha', 'Surat Pengantar KTP dan KK', 'Surat Keterangan Kelahiran',
  'Surat Keterangan Kematian', 'Surat Pengantar SKCK', 'Surat Keterangan Belum Menikah', 'Surat Keterangan Penghasilan', 'Surat Keterangan Kehilangan', 'Surat Keterangan Pindah'];
/* Kode klasifikasi arsip (Permendagri 83/2022) yang umum dipakai surat pekon/desa */
const KODE_ARSIP = [['400.12.2.1', 'Identitas penduduk (domisili, pengantar KTP/KK)'], ['400.12.2.2', 'Pindah datang penduduk'],
  ['400.12.3.1', 'Kelahiran dan kematian'], ['400.12.3.2', 'Perkawinan (belum menikah)'], ['400.9', 'Sosial (tidak mampu, penghasilan)'],
  ['500.3', 'Koperasi dan UKM (keterangan usaha)'], ['300', 'Keamanan dan ketertiban (SKCK, kehilangan)']];
const JENIS_ISIAN = [['pilihan', 'Pilihan (tombol)'], ['teks', 'Teks'], ['tanggal', 'Tanggal'], ['angka', 'Angka']];

function templateAwal(jenis) {
  return `{{kop_surat}}
<p style="text-align:center;margin:4px 0 14px"><b><u>${esc((jenis || 'Surat Keterangan').toUpperCase())}</u></b><br>Nomor : {{nomor_surat}}</p>
<p style="text-align:justify;text-indent:40px">Yang bertanda tangan di bawah ini, {{jabatan_kepala}}, Kecamatan {{kecamatan}}, Kabupaten {{kabupaten}}, dengan ini menerangkan dengan sebenarnya bahwa:</p>
<table style="margin-left:40px"><tbody>
<tr><td style="width:185px">Nama</td><td>: <b>{{nama}}</b></td></tr><tr><td>NIK</td><td>: {{nik}}</td></tr>
<tr><td>Tempat, tanggal lahir</td><td>: {{tempat_lahir}}, {{tanggal_lahir}}</td></tr><tr><td>Jenis kelamin</td><td>: {{jenis_kelamin}}</td></tr>
<tr><td>Agama</td><td>: {{agama}}</td></tr><tr><td>Pekerjaan</td><td>: {{pekerjaan}}</td></tr><tr><td>Alamat</td><td>: {{alamat}} RT/RW {{rt_rw}}, {{nama_desa}}</td></tr>
</tbody></table>
<p style="text-align:justify;text-indent:40px">Orang tersebut di atas adalah benar penduduk {{nama_desa}}. Surat keterangan ini diberikan untuk keperluan <b>{{keperluan}}</b>.</p>
<p style="text-align:justify;text-indent:40px">Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>
{{blok_ttd}}`;
}

/** Bungkus isi template jadi A4 dengan data contoh (pratinjau lokal) */
function contohSurat(isi) {
  const contoh = {
    nama: 'BUDI SANTOSO', nik: '1801010101900001', no_kk: '1801010101900099', tempat_lahir: 'Kalianda', tanggal_lahir: '1 Januari 1990', jenis_kelamin: 'Laki-laki',
    agama: 'Islam', pekerjaan: 'Petani', status_perkawinan: 'Kawin', alamat: 'Dusun II', rt_rw: '002/001', kewarganegaraan: 'WNI', nomor_surat: '470/001/DS/XI/2026',
    tanggal_surat: tanggalPanjang().split(', ')[1], nama_desa: App.desa || 'Desa Contoh', nama_kades: 'Nama Kepala Desa'
  };
  const h = isi.replace(/\{\{(\w+)\}\}/g, (m, k) => (k in contoh ? esc(contoh[k]) : m)).replace(/src="uploads\//g, 'src="../uploads/');
  return `<!DOCTYPE html><html><head><meta charset="utf-8"><base href="${DASAR_WEB}panel/"><style>@page{size:A4;margin:0}body{margin:0;background:#fff}
  .paper{width:210mm;min-height:296mm;padding:20mm 22mm;box-sizing:border-box;font-family:'Times New Roman',serif;font-size:12pt;line-height:1.5}.paper img{max-width:100%;height:auto}.paper p{margin:0 0 6px}</style></head>
  <body><div class="paper">${h}</div></body></html>`;
}

Halaman.editor = async (el, r, masih) => {
  const id = +(r.bagian[1] || 0);
  const t = id ? await Api.get('template/detail', { id }) : { nama_template: '', jenis_surat: '', aktif: true, isi_template: '' };
  if (!masih()) return;
  el.innerHTML = `${kepala(id ? 'Ubah template' : 'Template baru', id ? 'Ubah isi surat yang dicetak warga di kios' : 'Buat surat yang bisa dicetak warga di kios', `
      <button class="tombol kedua" id="edAwal">${ikon('bintang')}Template awal</button>
      <button class="tombol kedua" id="edLihat">${ikon('mata')}Pratinjau</button>
      <button class="tombol utama" id="edSimpan" data-sibuk="Menyimpan…">${ikon('simpan')}Simpan</button>`, id ? `template/${id}` : 'template')}
    <div class="kisi" style="grid-template-columns:320px 1fr;align-items:start" id="kisiEditor">
      <div class="kartu">
        <label class="isian"><span>Nama template</span><input id="edNama" maxlength="150" value="${esc(t.nama_template)}"></label>
        <label class="isian"><span>Jenis surat</span><input id="edJenis" maxlength="100" list="daftarJenis" value="${esc(t.jenis_surat)}"></label>
        <datalist id="daftarJenis">${JENIS_UMUM.map((j) => `<option value="${esc(j)}">`).join('')}</datalist>
        <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:var(--latar);border-radius:14px;margin-bottom:16px">
          <div style="flex:1"><b>Tampilkan di kios</b></div>
          <label class="saklar"><input type="checkbox" id="edAktif" ${t.aktif ? 'checked' : ''}><span></span></label></div>
        <label class="isian"><span>Kode klasifikasi arsip (nomor surat)</span><input id="edKode" maxlength="30" list="daftarKode" value="${esc(t.kode_klasifikasi || '')}" placeholder="mis. 400.12.2.1"></label>
        <datalist id="daftarKode">${KODE_ARSIP.map(([k, l]) => `<option value="${k}">${esc(l)}</option>`).join('')}</datalist>
        ${t.bersama ? catatan(App.jenis === 'pusat' ? 'Template resmi <b>bersama semua pekon</b>. Perubahan berlaku untuk semua pekon.' : 'Template resmi bersama semua pekon. Perubahan yang Anda simpan menjadi <b>salinan khusus pekon Anda</b>.', 'info', 'w-biru') + '<div class="jarak"></div>' : ''}
        <b style="display:block;margin-bottom:8px">Sisipkan data otomatis</b>
        <div class="tag-sisip">${TAG_SURAT.map(([tag, l]) => `<button type="button" data-tag="${tag}">${l}</button>`).join('')}</div>
        <div class="jarak"></div>
        <b style="display:block;margin-bottom:4px">Pertanyaan untuk warga di kios</b>
        <p class="sub" style="margin:0 0 8px">Jawaban warga mengisi tag <code>{{kode}}</code> di surat. Pilihan = tombol besar, warga tidak perlu mengetik.</p>
        <div id="edIsian"></div>
        <button type="button" class="tombol kedua kecil" id="tambahIsian">${ikon('tambah')}Tambah pertanyaan</button>
      </div>
      <div class="kartu" style="padding:0">
        <div class="alat-editor">
          ${[['urung', 'undo'], ['ulang', 'redo'], '|', ['tebal', 'bold'], ['miring', 'italic'], ['garisBawah', 'underline'], '|', ['rataKiri', 'justifyLeft'], ['rataTengah', 'justifyCenter'], ['rataKanan', 'justifyRight'], ['rataPenuh', 'justifyFull'], ['daftar', 'insertUnorderedList'], ['minus', 'insertHorizontalRule'], '|']
      .map((a) => (a === '|' ? '<span class="pemisah"></span>' : `<button type="button" data-cmd="${a[1]}" title="${a[1]}">${ikon(a[0])}</button>`)).join('')}
          <select id="edUkuran" title="Ukuran huruf" style="border:1px solid var(--garis);border-radius:10px;padding:0 8px;height:38px">
            ${[['2', 'Kecil'], ['3', 'Normal'], ['4', 'Sedang'], ['5', 'Besar'], ['6', 'Judul']].map(([v, l]) => `<option value="${v}" ${v === '3' ? 'selected' : ''}>${l}</option>`).join('')}</select>
          <span class="pemisah"></span>
          <button type="button" id="edGambar" title="Sisipkan gambar / kop / logo">${ikon('gambar')}</button>
          <input type="file" id="edBerkas" accept="image/*" hidden>
        </div>
        <div class="lembar-editor"><div class="halaman" id="edIsi" contenteditable="true"></div></div>
      </div>
    </div>`;
  if (window.innerWidth < 1000) el.querySelector('#kisiEditor').style.gridTemplateColumns = '1fr';

  const ed = el.querySelector('#edIsi');
  ed.innerHTML = (t.isi_template || '').replace(/src="uploads\//g, 'src="../uploads/');
  let isian = (t.isian || []).map((f) => ({ ...f, pilihan: (f.pilihan || []).slice() }));
  const kodeDari = (label) => String(label || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 30) || 'isian';
  const gambarIsian = () => {
    const w = el.querySelector('#edIsian');
    w.innerHTML = !isian.length ? '<p class="sub" style="margin:0 0 8px">Belum ada pertanyaan. Surat langsung dipratinjau tanpa pertanyaan.</p>'
      : isian.map((f, i) => `<div class="kartu" style="padding:12px;margin-bottom:10px;box-shadow:none;border:1px solid var(--garis)" data-i="${i}">
        <label class="isian"><span>Pertanyaan</span><input data-k="label" maxlength="80" value="${esc(f.label)}"></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <label class="isian"><span>Tag</span><input data-k="kode" maxlength="30" value="${esc(f.kode)}"></label>
          <label class="isian"><span>Jenis</span><select data-k="jenis">${JENIS_ISIAN.map(([k, l]) => `<option value="${k}" ${k === f.jenis ? 'selected' : ''}>${l}</option>`).join('')}</select></label></div>
        ${f.jenis === 'pilihan' ? `<label class="isian"><span>Pilihan (satu per baris)</span><textarea data-k="pilihan" rows="4">${esc((f.pilihan || []).join('\n'))}</textarea></label>` : ''}
        <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;font-size:13px">
          <label><input type="checkbox" data-k="wajib" ${f.wajib !== false ? 'checked' : ''}> Wajib</label>
          ${f.jenis === 'pilihan' ? `<label><input type="checkbox" data-k="lainnya" ${f.lainnya ? 'checked' : ''}> Boleh "Lainnya"</label>` : ''}
          <button type="button" class="tombol hantu kecil" data-sisip="${i}">Sisipkan {{${esc(f.kode)}}}</button>
          <button type="button" class="tombol hantu kecil" data-hapus-isian="${i}" style="margin-left:auto">${ikon('hapus')}</button></div></div>`).join('');
    w.querySelectorAll('[data-i]').forEach((kotak) => {
      const i = +kotak.dataset.i;
      kotak.querySelectorAll('[data-k]').forEach((inp) => inp.addEventListener(inp.type === 'checkbox' || inp.tagName === 'SELECT' ? 'change' : 'input', () => {
        const k = inp.dataset.k;
        if (k === 'wajib' || k === 'lainnya') isian[i][k] = inp.checked;
        else if (k === 'pilihan') isian[i].pilihan = inp.value.split('\n').map((x) => x.trim()).filter(Boolean);
        else if (k === 'kode') isian[i].kode = kodeDari(inp.value);
        else isian[i][k] = inp.value;
        if (k === 'label' && !isian[i].kodeManual && !t.id) { isian[i].kode = kodeDari(inp.value); kotak.querySelector('[data-k="kode"]').value = isian[i].kode; }
        if (k === 'kode') isian[i].kodeManual = true;
        if (k === 'jenis') gambarIsian();
      }));
    });
    w.querySelectorAll('[data-sisip]').forEach((b) => b.addEventListener('mousedown', (e) => { e.preventDefault(); perintah('insertText', '{{' + isian[+b.dataset.sisip].kode + '}}'); }));
    w.querySelectorAll('[data-hapus-isian]').forEach((b) => b.addEventListener('click', () => { isian.splice(+b.dataset.hapusIsian, 1); gambarIsian(); }));
  };
  el.querySelector('#tambahIsian').addEventListener('click', () => {
    isian.push({ kode: 'keperluan', label: 'Surat ini untuk keperluan apa?', jenis: 'pilihan', pilihan: ['Melamar pekerjaan', 'Pendaftaran sekolah'], lainnya: true, wajib: true });
    gambarIsian();
  });
  const isianBersih = () => isian.map(({ kodeManual, ...f }) => f);
  try { document.execCommand('styleWithCSS', false, true); } catch { /* abaikan */ }
  let rentang = null;
  document.addEventListener('selectionchange', () => {
    const s = window.getSelection();
    if (s.rangeCount && ed.contains(s.anchorNode)) rentang = s.getRangeAt(0).cloneRange();
  });
  const pulih = () => { ed.focus(); if (rentang) { const s = window.getSelection(); s.removeAllRanges(); s.addRange(rentang); } };
  const perintah = (c, v = null) => { pulih(); document.execCommand(c, false, v); };

  el.querySelectorAll('[data-cmd]').forEach((b) => b.addEventListener('mousedown', (e) => { e.preventDefault(); perintah(b.dataset.cmd); }));
  el.querySelectorAll('[data-tag]').forEach((b) => b.addEventListener('mousedown', (e) => { e.preventDefault(); perintah('insertText', b.dataset.tag); }));
  el.querySelector('#edUkuran').addEventListener('change', (e) => perintah('fontSize', e.target.value));
  el.querySelector('#edGambar').addEventListener('mousedown', (e) => { e.preventDefault(); el.querySelector('#edBerkas').click(); });
  el.querySelector('#edBerkas').addEventListener('change', async (e) => {
    const f = e.target.files[0]; e.target.value = '';
    if (!f) return;
    const fd = new FormData(); fd.append('gambar', f);
    const h = await aksi(null, () => Api.unggah('template/gambar', fd), 'Gambar disisipkan');
    perintah('insertImage', '../' + h.url);
  });
  el.querySelector('#edAwal').addEventListener('click', async () => {
    if (ed.textContent.trim() && !await konfirmasi('Pakai template awal?', 'Isi editor akan diganti dengan contoh surat lengkap (kop, data warga, blok tanda tangan a.n. kepala desa).', 'Pakai')) return;
    ed.innerHTML = templateAwal(el.querySelector('#edJenis').value);
  });
  el.querySelector('#edLihat').addEventListener('click', async () => {
    const d = dialog({ judul: 'Pratinjau (data contoh)', ik: 'mata', lebar: true, isi: `<div id="pratEd">${memuat()}</div>` });
    try {
      const h = await Api.post('template/pratinjau', { isi_template: ed.innerHTML.replace(/src="\.\.\/uploads\//g, 'src="uploads/'), isian: isianBersih(), kode_klasifikasi: el.querySelector('#edKode').value.trim() });
      pratinjau(d.el.querySelector('#pratEd'), h.html);
    } catch (e) { pratinjau(d.el.querySelector('#pratEd'), contohSurat(ed.innerHTML)); }
  });
  gambarIsian();
  el.querySelector('#edSimpan').addEventListener('click', async (e) => {
    const nama = el.querySelector('#edNama').value.trim();
    const jenis = el.querySelector('#edJenis').value.trim();
    if (!nama || !jenis) { toast('Isi nama template dan jenis surat.'); return; }
    const isi = ed.innerHTML.replace(/src="\.\.\/uploads\//g, 'src="uploads/');
    const h = await aksi(e.currentTarget, () => Api.post('template/simpan', { id, nama_template: nama, jenis_surat: jenis, isi_template: isi, aktif: el.querySelector('#edAktif').checked ? '1' : '0',
      kode_klasifikasi: el.querySelector('#edKode').value.trim(), isian: isianBersih(), desa_id: App.desaFilter || '' }), 'Template tersimpan');
    Rute.ke('template/' + (id || h.id));
  });
};

/* =================================================================
   CETAK MANUAL (sekdes)
================================================================= */
Halaman.cetak = async (el, r, masih) => {
  let warga = null, tpl = null;
  const daftarTpl = (await Api.get('template')).item;
  if (!masih()) return;
  el.innerHTML = `${kepala('Cetak manual', 'Untuk warga yang tidak bisa memakai kios')}
    <div class="kisi k3" id="langkahCetak"></div><div class="jarak"></div><div id="isiCetak"></div>`;
  const langkah = () => {
    el.querySelector('#langkahCetak').innerHTML = [
      ['1', 'Pilih warga', warga ? warga.nama : 'Cari NIK atau nama', !!warga],
      ['2', 'Pilih surat', tpl ? tpl.jenis_surat : 'Template surat', !!tpl],
      ['3', 'Periksa & cetak', 'Nomor surat terbit saat dicetak', false],
    ].map(([n, j, k, ok]) => `<div class="kartu" style="display:flex;gap:14px;align-items:center;padding:16px">${ubin(ok ? 'cek' : 'surat', ok ? 'w-hijau' : 'w-biru', true)}<div><small class="sub">Langkah ${n}</small><b style="display:block">${esc(j)}</b><small class="sub">${esc(k)}</small></div></div>`).join('');
  };
  const isi = el.querySelector('#isiCetak');

  const pilihWarga = () => {
    langkah();
    isi.innerHTML = `<div class="kartu"><div class="kolom-cari" style="max-width:480px;margin-bottom:14px">${ikon('cari')}<input id="cariW" placeholder="Ketik NIK atau nama warga…"></div><div id="hasilW">${memuat()}</div></div>`;
    const muat = async (q) => {
      const d = await Api.get('penduduk', { q });
      if (!masih()) return;
      const h = isi.querySelector('#hasilW');
      h.innerHTML = !d.item.length ? kosong('Warga tidak ditemukan', '', 'warga') : `<div class="tabel-wadah"><table class="tabel"><tbody>${d.item.map((w, i) =>
        `<tr class="klik" data-i="${i}"><td><div class="sel-orang">${avatar(w.nama, 38, fotoWarga(w))}<div><b>${esc(w.nama)}</b><span class="redup">${esc(w.nik)}</span></div></div></td><td class="redup">${esc(w.alamat || '-')}</td><td class="kanan">${ikon('kanan')}</td></tr>`).join('')}</tbody></table></div>`;
      h.querySelectorAll('tr[data-i]').forEach((tr) => tr.addEventListener('click', () => { warga = d.item[+tr.dataset.i]; pilihTpl(); }));
    };
    isi.querySelector('#cariW').addEventListener('input', tundaKetik((e) => muat(e.target.value.trim())));
    isi.querySelector('#cariW').focus();
    muat('');
  };

  const pilihTpl = () => {
    langkah();
    isi.innerHTML = `<div class="kartu"><div class="kepala-kartu"><h3>Pilih jenis surat untuk ${esc(warga.nama)}</h3><button class="tombol hantu kanan" id="gantiW">${ikon('kiri')}Ganti warga</button></div>
      ${!daftarTpl.length ? kosong('Belum ada template', 'Buat template terlebih dahulu.', 'template') : `<div class="kisi k3">${daftarTpl.map((t, i) =>
      `<div class="kartu klik" data-i="${i}" style="box-shadow:var(--bayang-kecil)">${ubin('surat', 'w-biru', true)}<b style="display:block;margin-top:12px">${esc(t.jenis_surat)}</b><small class="sub">${esc(t.nama_template)}</small></div>`).join('')}</div>`}</div>`;
    isi.querySelector('#gantiW').addEventListener('click', () => { warga = null; pilihWarga(); });
    isi.querySelectorAll('[data-i]').forEach((k) => k.addEventListener('click', () => { tpl = daftarTpl[+k.dataset.i]; periksa(); }));
  };

  const periksa = async () => {
    langkah();
    const detail = tpl.jumlah_isian ? await Api.get('template/detail', { id: tpl.id }) : { isian: [] };
    if (!masih()) return;
    const isianDef = detail.isian || [];
    const jawab = {};
    const kolomIsian = isianDef.map((f) => `<label class="isian"><span>${esc(f.label)}${f.wajib ? '' : ' (opsional)'}</span>${f.jenis === 'pilihan'
      ? `<input list="ops_${f.kode}" data-isian="${f.kode}" placeholder="Pilih atau ketik"><datalist id="ops_${f.kode}">${f.pilihan.map((o) => `<option value="${esc(o)}">`).join('')}</datalist>`
      : `<input data-isian="${f.kode}" type="${f.jenis === 'tanggal' ? 'date' : 'text'}" ${f.jenis === 'angka' ? 'inputmode="numeric"' : ''}>`}</label>`).join('');
    isi.innerHTML = `<div class="kisi k12"><div class="kartu">${barisInfo('Warga', warga.nama)}${barisInfo('NIK', warga.nik)}${barisInfo('Surat', tpl.jenis_surat)}
      ${isianDef.length ? `<div class="jarak"></div><b style="display:block;margin-bottom:6px">Isian surat</b>${kolomIsian}<p class="sub" style="margin:0">Yang dikosongkan dicetak titik-titik untuk ditulis tangan.</p>` : ''}
      <div class="jarak"></div><button class="tombol utama penuh" id="cetakSekarang" data-sibuk="Mencetak…">${ikon('cetak')}Cetak & simpan</button>
      <div style="height:10px"></div><button class="tombol kedua penuh" id="gantiT">${ikon('kiri')}Ganti surat</button></div>
      <div class="kartu"><div class="kepala-kartu"><h3>Pratinjau</h3></div><div id="kertas">${memuat()}</div></div></div>`;
    isi.querySelector('#gantiT').addEventListener('click', () => { tpl = null; pilihTpl(); });
    const segarkan = async () => {
      const h = await Api.post('surat/pratinjau', { penduduk_id: warga.id, template_id: tpl.id, isian: jawab });
      if (!masih()) return;
      pratinjau(isi.querySelector('#kertas'), h.html);
    };
    isi.querySelectorAll('[data-isian]').forEach((inp) => inp.addEventListener('change', () => { jawab[inp.dataset.isian] = inp.value.trim(); segarkan(); }));
    await segarkan();
    isi.querySelector('#cetakSekarang').addEventListener('click', async (e) => {
      const c = await aksi(e.currentTarget, () => Api.post('surat/cetak', { penduduk_id: warga.id, template_id: tpl.id, isian: jawab }), 'Surat tersimpan & dikirim ke printer');
      cetakHtml(c.html);
      Rute.ke('surat/' + c.id);
    });
  };

  pilihWarga();
};

/* =================================================================
   PENDUDUK — daftar & detail (sekdes lihat saja, pusat kelola)
================================================================= */
Halaman.penduduk = async (el, r, masih) => {
  if (r.bagian[1]) return detailPenduduk(el, +r.bagian[1], masih);
  const pusat = App.jenis === 'pusat';
  const semuaDesa = pusat && !App.desaFilter;
  let q = r.q.q || '', filter = r.q.filter || '', hal = 1;
  el.innerHTML = `${kepala(pusat ? 'Data penduduk' : 'Data warga', pusat ? 'Sesuai KTP · bantuan · wajah · kartu' : App.jenis === 'kades' ? 'Lihat saja · dikelola admin kabupaten' : 'Hanya lihat · dikelola admin kabupaten',
    pusat ? `<a class="tombol utama" href="#/penduduk-form/0">${ikon('tambahOrang')}Tambah warga</a>` : '')}
    <div class="kartu">
      <div class="kolom-cari" style="max-width:420px;margin-bottom:14px">${ikon('cari')}<input id="cariP" placeholder="Cari NIK, nama, atau alamat…" value="${esc(q)}"></div>
      <div class="chip-baris" id="chipP">${[['', 'Semua warga'], ['bansos', 'Penerima bansos'], ...(pusat ? [['tanpa_wajah', 'Belum ada wajah'], ['tanpa_nfc', 'Belum ada kartu']] : [])]
      .map(([k, l]) => `<button class="chip ${k === filter ? 'aktif' : ''}" data-f="${k}">${l}</button>`).join('')}</div>
      <div id="isiP">${memuat()}</div>
    </div>`;
  const isi = el.querySelector('#isiP');
  const muat = async () => {
    isi.innerHTML = memuat();
    try {
      const d = await Api.get('penduduk', { q, filter, hal });
      if (!masih()) return;
      isi.innerHTML = (!d.item.length ? kosong('Warga tidak ditemukan', 'Data penduduk diinput oleh admin pusat sesuai KTP.', 'warga')
        : `<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Warga</th>${semuaDesa ? '<th>Desa</th>' : '<th>Jenis kelamin</th>'}<th>Alamat</th><th>Bantuan</th><th>Desil</th><th>Wajah</th><th>Kartu</th></tr></thead><tbody>
          ${d.item.map((w) => `<tr class="klik" onclick="Rute.ke('penduduk/${w.id}')">
            <td><div class="sel-orang">${avatar(w.nama, 38, fotoWarga(w))}<div><b>${esc(w.nama)}</b><span class="redup">${esc(w.nik)}</span></div></div></td>
            ${semuaDesa ? `<td>${esc(w.desa || '-')}</td>` : `<td>${esc(w.jenis_kelamin || '-')}</td>`}<td class="redup">${esc(w.alamat || '-')}</td>
            <td>${w.jenis_bantuan.length ? lencana(w.jenis_bantuan.map(labelBantuan).join(', '), 'w-hijau') : lencana('Non-penerima', 'w-abu')}</td>
            <td>${w.desil ? `<b>${w.desil}</b>` : '<span class="redup">-</span>'}</td>
            <td>${w.punya_wajah ? lencana('Ada', 'w-hijau', 'wajah') : lencana('Belum', 'w-abu', 'wajah')}</td>
            <td>${w.punya_nfc ? lencana('Ada', 'w-biru', 'nfc') : lencana('Belum', 'w-abu', 'nfc')}</td></tr>`).join('')}</tbody></table></div>`)
        + navHalaman(d, hal, null, 'warga');
      pasangNav(isi, (h) => { hal = h; muat(); });
    } catch (e) { isi.innerHTML = kosong('Gagal memuat', e.message, 'peringatan'); }
  };
  el.querySelector('#cariP').addEventListener('input', tundaKetik((e) => { q = e.target.value.trim(); hal = 1; muat(); }));
  el.querySelectorAll('#chipP .chip').forEach((c) => c.addEventListener('click', () => {
    filter = c.dataset.f; hal = 1;
    el.querySelectorAll('#chipP .chip').forEach((x) => x.classList.toggle('aktif', x === c));
    muat();
  }));
  await muat();
};

async function detailPenduduk(el, id, masih) {
  const w = await Api.get('penduduk/detail', { id });
  if (!masih()) return;
  const pusat = App.jenis === 'pusat';
  el.innerHTML = `${kepala(w.nama, `NIK ${esc(w.nik)}`, pusat ? `
      <button class="tombol kedua" id="pNfc">${ikon('nfc')}Kartu NFC</button>
      <button class="tombol bahaya" id="pHapus">${ikon('hapus')}Hapus</button>
      <a class="tombol utama" href="#/penduduk-form/${w.id}">${ikon('ubah')}Ubah data</a>` : '', 'penduduk')}
    <div class="ktp">
      ${pusat ? '<label class="ktp-ganti" title="Klik untuk mengganti pas foto">' : ''}<div class="ktp-foto" ${fotoWarga(w) ? `data-foto="${esc(fotoWarga(w))}"` : ''}>${esc(inisial(w.nama))}</div>
      ${pusat ? `<span class="pf-kamera">${ikon('gambar')}</span><input type="file" id="pasFoto" accept="image/jpeg,image/png,image/webp" hidden></label>` : ''}
      <div class="ktp-isi"><small>Profil warga · ${esc(w.desa || '')}</small><h3>${esc(w.nama)}</h3><div class="nik">${esc(w.nik)}</div>
        <div class="baris-ktp"><span>${esc([w.tempat_lahir, w.tanggal_lahir_teks].filter(Boolean).join(', ') || '-')}</span><span>${esc(w.jenis_kelamin || '-')}</span>
          <span>${esc(w.alamat || '-')}${w.rt ? ` RT ${esc(w.rt)}/${esc(w.rw || '-')}` : ''}</span></div>
        ${pusat ? `<div class="baris-ktp"><span>Klik foto untuk ${w.punya_foto ? 'mengganti' : 'memasang'} pas foto.</span></div>`
      : (w.punya_foto ? '' : '<div class="baris-ktp"><span>Foto warga diunggah oleh admin kabupaten.</span></div>')}
      </div></div>
    <div class="jarak"></div>
    <div class="kisi k21">
      <div>
        <div class="kartu"><div class="kepala-kartu">${ubin('orang', 'w-biru', true)}<h3>Data sesuai KTP</h3></div>
          <div class="kisi k2" style="gap:0 28px"><div>
            ${barisInfo('Desa', w.desa)}${barisInfo('NIK', w.nik)}${barisInfo('No. KK', w.no_kk)}${barisInfo('Tempat, tgl lahir', [w.tempat_lahir, w.tanggal_lahir_teks].filter(Boolean).join(', '))}
            ${barisInfo('Jenis kelamin', w.jenis_kelamin)}${barisInfo('Gol. darah', w.golongan_darah)}${barisInfo('Agama', w.agama)}</div><div>
            ${barisInfo('Status kawin', w.status_perkawinan)}${barisInfo('Pekerjaan', w.pekerjaan)}${barisInfo('Alamat', w.alamat)}
            ${barisInfo('RT / RW', [w.rt, w.rw].filter(Boolean).join(' / '))}${barisInfo('Kewarganegaraan', w.kewarganegaraan)}${barisInfo('Didaftarkan', tanggalJam(w.created_at))}</div></div></div>
        <div class="jarak"></div>
        <div class="kartu"><div class="kepala-kartu">${ubin('riwayat', 'w-ungu', true)}<h3>Riwayat surat</h3></div>${tabelSurat(w.riwayat_surat, 'Belum pernah mengurus surat', true)}</div>
      </div>
      <div>
        <div class="kartu"><div class="kepala-kartu">${ubin('bansos', 'w-hijau', true)}<h3>Bantuan sosial</h3><div class="kanan">${w.jenis_bantuan.length ? lencana('Penerima', 'w-hijau') : lencana('Bukan penerima', 'w-abu')}</div></div>
          ${w.jenis_bantuan.length ? w.jenis_bantuan.map((k) => { const j = JENIS_BANTUAN.find((x) => x[0] === k) || [k, k, '']; return `<div class="daftar-item">${ubin('bansos', 'w-hijau', true)}<div class="isi"><b>${esc(j[1])}</b><small>${esc(j[2])}</small></div></div>`; }).join('')
      : '<p class="sub">Belum terdaftar sebagai penerima program bantuan.</p>'}
          <div class="jarak"></div><b style="display:block;margin-bottom:10px">Desil kesejahteraan (DTSEN)</b>${skalaDesil(w.desil)}
          <p class="sub" style="margin:8px 0 0">${w.desil ? `Desil ${w.desil} · ${KET_DESIL[w.desil - 1]} · ${esc(w.kelompok_desil || '')}` : 'Belum terdata'}</p>
          ${barisInfo('Status ekonomi', w.status_ekonomi)}</div>
        <div class="jarak"></div>
        <div class="kartu"><div class="kepala-kartu">${ubin('perisai', 'w-ungu', true)}<h3>Identitas digital</h3></div>
          <div class="daftar-item"><div id="fotoWajah">${ubin('wajah', w.punya_wajah ? 'w-ungu' : 'w-abu')}</div><div class="isi"><b>Wajah ${w.punya_wajah ? 'terdaftar' : 'belum terdaftar'}</b>
            <small>${w.punya_wajah ? 'Diperbarui ' + esc(tanggalJam(w.wajah_diperbarui)) : 'Belum bisa memakai kios'}</small></div>${pusat && w.punya_wajah ? `<button class="tombol bahaya kecil" id="hapusWajah">${ikon('hapus')}</button>` : ''}</div>
          <div class="daftar-item">${ubin('nfc', w.punya_nfc ? 'w-sian' : 'w-abu')}<div class="isi"><b>Kartu NFC ${w.punya_nfc ? 'terdaftar' : 'belum terdaftar'}</b><small>${esc(w.uid_nfc || 'Tempel kartu di kios untuk mencari NIK')}</small></div></div>
          ${pusat && !w.punya_wajah ? '<div class="jarak"></div>' + catatan('Daftarkan wajah lewat aplikasi Pusat di HP.', 'hp', 'w-ungu') : ''}</div>
      </div>
    </div>`;
  if (!pusat) return;

  el.querySelector('#pasFoto').addEventListener('change', async (e) => {
    const f = e.target.files[0]; if (!f) return;
    await aksi(null, () => unggahFoto('penduduk/foto/simpan', w.id, f), 'Foto warga tersimpan');
    App.tampil();
  });
  if (w.punya_wajah) {
    el.querySelector('#hapusWajah').addEventListener('click', async () => {
      if (!await konfirmasi('Hapus data wajah?', `${w.nama} tidak akan bisa memakai kios sampai wajahnya didaftarkan lagi.`, 'Hapus', true)) return;
      await aksi(null, () => Api.post('penduduk/wajah/hapus', { id: w.id }), 'Data wajah dihapus');
      App.tampil();
    });
  }
  el.querySelector('#pHapus').addEventListener('click', async () => {
    if (!await konfirmasi('Hapus data warga?', `Data ${w.nama} (NIK ${w.nik}) beserta foto & data wajahnya akan dihapus permanen. Riwayat surat tetap tersimpan.`, 'Hapus', true)) return;
    await aksi(null, () => Api.post('penduduk/hapus', { id: w.id }), 'Data warga dihapus');
    Rute.ke('penduduk');
  });
  el.querySelector('#pNfc').addEventListener('click', () => dialogNfc(w));
}

/* =================================================================
   LAPORAN
================================================================= */
/* =================================================================
   DATA BANSOS — ringkasan (sumber: laporan) + daftar penerima
================================================================= */
Halaman.bansos = async (el, r, masih) => {
  const kini = new Date();
  const l = await Api.get('laporan', { bulan: kini.getMonth() + 1, tahun: kini.getFullYear() });
  if (!masih()) return;
  let q = r.q.q || '', program = r.q.program || '', hal = 1;
  const jml = Object.fromEntries(l.bantuan.map((b) => [b.label, b.jumlah]));
  const maks = Math.max(1, ...Object.values(jml));
  const persen = l.total_penduduk ? (l.penerima_bansos * 100 / l.total_penduduk).toFixed(1).replace('.', ',') : '0';
  const miskin = l.desil.filter((d) => /Desil [1-3]$/.test(d.label)).reduce((a, d) => a + d.jumlah, 0);

  el.innerHTML = `<section class="spanduk hijau"><div class="baris"><div><h1>Data bansos</h1><p>${esc(App.desa || '')} · data per ${tanggalPanjang().split(', ')[1] || ''}</p></div>
      <div class="aksi"><a class="tombol kedua" href="#/laporan">${ikon('grafik')}Laporan lengkap</a></div></div>
      <div class="kaca">
        <a href="#daftarPenerima" data-gulir><b>${angka(l.penerima_bansos)}</b><small>Penerima</small></a>
        <a href="#/laporan"><b>${persen}%</b><small>Cakupan warga</small></a>
        <a href="#/penduduk"><b>${angka(l.total_penduduk)}</b><small>Total warga</small></a>
      </div></section>
    <div class="kisi k21">
      <div class="kartu"><div class="kepala-kartu"><h3>Penerima per program</h3><span class="kanan sub">Klik untuk melihat penerima</span></div>
        <div class="program-bansos">${JENIS_BANTUAN.map(([k, lb, ket]) => `<button class="program ${k === program ? 'aktif' : ''}" data-p="${esc(k)}">
          ${ubin('bansos', 'w-hijau')}<span class="pb-isi"><span class="pb-atas"><b>${esc(lb)}</b><em>${angka(jml[k] || 0)}</em></span>
          <small>${esc(ket)}</small><span class="pb-jalur"><i style="width:${((jml[k] || 0) / maks * 100).toFixed(1)}%"></i></span></span></button>`).join('')}</div></div>
      <div class="kartu klik" onclick="Rute.ke('laporan')"><div class="kepala-kartu"><h3>Sebaran desil</h3><a class="kanan" href="#/laporan">Laporan</a></div>${Grafik.mendatar(l.desil, 'var(--kuning)', 10)}</div>
    </div>
    <div class="jarak"></div>
    <div class="kartu" id="daftarPenerima"><div class="kepala-kartu"><h3 id="judulPenerima">Daftar penerima</h3></div>
      <div class="kolom-cari" style="max-width:420px;margin-bottom:14px">${ikon('cari')}<input id="cariB" placeholder="Cari NIK atau nama penerima…" value="${esc(q)}"></div>
      <div class="chip-baris" id="chipB">${[['', 'Semua program'], ...JENIS_BANTUAN.map(([k, lb]) => [k, lb])].map(([k, lb]) => `<button class="chip ${k === program ? 'aktif' : ''}" data-p="${esc(k)}">${esc(lb)}</button>`).join('')}</div>
      <div id="isiB">${memuat()}</div></div>`;

  const isi = el.querySelector('#isiB');
  const muat = async () => {
    isi.innerHTML = memuat();
    el.querySelector('#judulPenerima').textContent = program ? `Penerima ${labelBantuan(program)}` : 'Daftar penerima';
    try {
      const d = await Api.get('penduduk', { q, filter: 'bansos', bantuan: program, hal });
      if (!masih()) return;
      isi.innerHTML = (!d.item.length ? kosong('Belum ada penerima', program ? `Tidak ada warga penerima ${labelBantuan(program)}.` : '', 'bansos')
        : `<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Penerima</th><th>Alamat</th><th>Program</th><th>Desil</th></tr></thead><tbody>
          ${d.item.map((w) => `<tr class="klik" onclick="Rute.ke('penduduk/${w.id}')">
            <td><div class="sel-orang">${avatar(w.nama, 38, fotoWarga(w))}<div><b>${esc(w.nama)}</b><span class="redup">${esc(w.nik)}</span></div></div></td>
            <td class="redup">${esc(w.alamat || '-')}</td>
            <td>${lencana(w.jenis_bantuan.map(labelBantuan).join(', ') || '-', 'w-hijau')}</td>
            <td>${w.desil ? `<b>${w.desil}</b>` : '<span class="redup">-</span>'}</td></tr>`).join('')}</tbody></table></div>`)
        + navHalaman(d, hal, null, 'penerima');
      pasangNav(isi, (h) => { hal = h; muat(); });
    } catch (e) { isi.innerHTML = kosong('Gagal memuat', e.message, 'peringatan'); }
  };
  const pilih = (p) => {
    program = p; hal = 1;
    el.querySelectorAll('[data-p]').forEach((x) => x.classList.toggle('aktif', x.dataset.p === p));
    muat();
  };
  el.querySelectorAll('.program').forEach((b) => b.addEventListener('click', () => {
    pilih(b.dataset.p === program ? '' : b.dataset.p);
    el.querySelector('#daftarPenerima').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }));
  el.querySelectorAll('#chipB .chip').forEach((c) => c.addEventListener('click', () => pilih(c.dataset.p)));
  el.querySelector('[data-gulir]').addEventListener('click', (e) => {
    e.preventDefault(); pilih('');
    el.querySelector('#daftarPenerima').scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  el.querySelector('#cariB').addEventListener('input', tundaKetik((e) => { q = e.target.value.trim(); hal = 1; muat(); }));
  await muat();
};

Halaman.laporan = async (el, r, masih) => {
  const kini = new Date();
  let bulan = +(r.q.bulan || kini.getMonth() + 1), tahun = +(r.q.tahun || kini.getFullYear());
  const l = await Api.get('laporan', { bulan, tahun });
  if (!masih()) return;
  const bisaMaju = tahun < kini.getFullYear() || (tahun === kini.getFullYear() && bulan < kini.getMonth() + 1);
  const ke = (b, t) => Rute.ke(`laporan?bulan=${b}&tahun=${t}`);
  const pemilihBulan = `<div class="pilih-bulan"><button class="tombol hantu" id="lapMundur" title="Bulan sebelumnya">${ikon('kiri')}</button>
      <b>${BULAN[bulan - 1]} ${tahun}</b><button class="tombol hantu" id="lapMaju" title="Bulan berikutnya" ${bisaMaju ? '' : 'disabled'}>${ikon('kanan')}</button></div>`;
  el.innerHTML = `${kepala('Laporan & statistik', 'Rekap layanan surat dan bansos',
    `<button class="tombol kedua" id="lapCetak" data-sibuk="Menyiapkan…">${ikon('cetak')}Cetak</button>`, '', pemilihBulan)}
    <div class="kisi baris-aksi">
      ${aksiBesar('unduh', `Laporan ${l.periode}`, 'Unduh sebagai berkas PDF, lalu buka atau bagikan.', 'Unduh PDF', '', "document.getElementById('lapPdf').click()")}
      ${statKartu('surat', 'w-biru', 'Total surat', angka(l.total_surat), esc(l.periode), 'surat')}
      ${statKartu('bansos', 'w-hijau', 'Penerima bansos', angka(l.penerima_bansos), `dari ${angka(l.total_penduduk)} warga`, 'bansos')}
    </div><button id="lapPdf" hidden data-sibuk="Menyiapkan PDF…"></button><div class="jarak"></div>
    <div class="kisi k2">
      <div class="kartu"><div class="kepala-kartu">${ubin('cekLingkar', 'w-biru', true)}<h3>Status surat</h3></div>${Grafik.donat(l.status.berhasil || 0, l.status.diproses || 0, l.status.ditolak || 0)}</div>
      <div class="kartu"><div class="kepala-kartu">${ubin('template', 'w-ungu', true)}<h3>Surat per jenis</h3></div>${Grafik.mendatar(l.jenis, 'var(--ungu)')}</div>
    </div><div class="jarak"></div>
    <div class="kisi k2">
      <div class="kartu"><div class="kepala-kartu">${ubin('kios', 'w-sian', true)}<h3>Kanal layanan</h3></div>${Grafik.mendatar(l.sumber, 'var(--sian)')}</div>
      <div class="kartu"><div class="kepala-kartu">${ubin('bansos', 'w-hijau', true)}<h3>Penerima per program</h3></div>${Grafik.mendatar(l.bantuan.map((b) => ({ ...b, label: labelBantuan(b.label) })), 'var(--hijau)')}</div>
    </div><div class="jarak"></div>
    <div class="kisi k2">
      <div class="kartu"><div class="kepala-kartu">${ubin('grafik', 'w-oranye', true)}<h3>Sebaran desil</h3></div>${Grafik.mendatar(l.desil, 'var(--oranye)', 10)}</div>
      <div class="kartu kartu-grafik"><div class="kepala-kartu">${ubin('grafik', 'w-biru', true)}<h3>Surat per hari</h3><span class="sub kanan">${l.periode}</span></div>
        ${Grafik.garis(l.harian.map((_, i) => (i % 5 === 0 || i === l.harian.length - 1 ? String(i + 1) : '')), [{ data: l.harian, w: '#1A5CF5' }], 240)}</div>
    </div>`;
  el.querySelector('#lapMundur').addEventListener('click', () => (bulan === 1 ? ke(12, tahun - 1) : ke(bulan - 1, tahun)));
  el.querySelector('#lapMaju').addEventListener('click', () => (bulan === 12 ? ke(1, tahun + 1) : ke(bulan + 1, tahun)));
  el.querySelector('#lapPdf').addEventListener('click', (e) => aksi(el.querySelector('.aksi-besar .tombol-pil'),
    () => Api.unduh('laporan/pdf', { bulan, tahun }, `Laporan_ADMISTRA_${BULAN[bulan - 1]}_${tahun}.pdf`), 'PDF laporan diunduh'));
  el.querySelector('#lapCetak').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    const h = await Api.get('laporan', { bulan, tahun, html: 1 });
    cetakHtml(h.html);
  }));
};

/* =================================================================
   PROFIL
================================================================= */
Halaman.profil = async (el) => {
  const p = App.pengguna;
  el.innerHTML = `${kepala('Profil', esc(p.peran))}
    <div class="kisi k2">
      <div class="kartu"><div class="kepala-kartu"><label class="pf-bulat" title="Ganti foto profil">${avatar(p.nama, 72, fotoAkun(p))}<span class="pf-kamera">${ikon('gambar')}</span>
          <input type="file" id="fotoSaya" accept="image/jpeg,image/png,image/webp" hidden></label><div><h3>${esc(p.nama)}</h3><div class="sub">${esc(p.jabatan || p.peran)} · @${esc(p.username)}</div>
          <div class="sub" style="margin-top:6px">Klik foto untuk ${p.punya_foto ? 'mengganti' : 'memasang'} foto profil</div></div></div>
        ${barisInfo('Peran', p.peran)}${barisInfo('Nama pengguna', p.username)}${barisInfo('Telepon', p.telepon)}
</div>
      <form class="kartu" id="formSandi"><div class="kepala-kartu">${ubin('kunci', 'w-biru', true)}<h3>Ganti kata sandi</h3></div>
        <label class="isian"><span>Kata sandi lama</span><input type="password" name="lama" required autocomplete="current-password"></label>
        <label class="isian"><span>Kata sandi baru (min. 6)</span><input type="password" name="baru" required minlength="6" autocomplete="new-password"></label>
        <label class="isian"><span>Ulangi kata sandi baru</span><input type="password" name="ulang" required autocomplete="new-password"></label>
        <button class="tombol utama" data-sibuk="Menyimpan…">${ikon('simpan')}Simpan kata sandi</button></form>
    </div>`;
  const segarkanFoto = (h) => {
    App.simpanPengguna(h);
    App.gambarAvatarAtas();
    App.tampil();
  };
  el.querySelector('#fotoSaya').addEventListener('change', async (e) => {
    const f = e.target.files[0]; if (!f) return;
    segarkanFoto(await aksi(null, () => unggahFoto('akun/foto/simpan', p.id, f), 'Foto profil diperbarui'));
  });
  el.querySelector('#formSandi').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = e.target;
    if (f.baru.value !== f.ulang.value) { toast('Ulangan kata sandi tidak sama.'); return; }
    await aksi(f.querySelector('button'), () => Api.post('akun/sandi', { lama: f.lama.value, baru: f.baru.value }), 'Kata sandi berhasil diganti');
    f.reset();
  });
};

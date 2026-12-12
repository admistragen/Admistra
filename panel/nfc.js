/* =================================================================
   ADMISTRA Panel — Pemindai NFC ESP32 + RC522 (khusus Admin Pusat)
   - Halaman "Pemindai NFC": status online, kunci, alamat SERVER_API,
     uji tanpa alat, riwayat tap (segar tiap 3 detik)
   - Dialog kartu warga: daftar lewat pemindai ESP32 (mode daftar 60 dtk)
     atau pembaca USB / ketik UID
================================================================= */

if (!IKON.salin) IKON.salin = '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>';

function salinTeks(teks) {
  const ok = () => toast('Disalin: ' + teks);
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(teks).then(ok, () => salinCadangan(teks, ok));
  } else salinCadangan(teks, ok);
}
function salinCadangan(teks, ok) {
  const t = document.createElement('textarea');
  t.value = teks; t.style.position = 'fixed'; t.style.opacity = '0';
  document.body.appendChild(t); t.select();
  try { document.execCommand('copy'); ok(); } catch (e) { toast('Salin manual: ' + teks); }
  t.remove();
}

const STATUS_TAP = {
  dikenali: ['Dikenali', 'w-hijau'],
  didaftarkan: ['Didaftarkan', 'w-biru'],
  tidak_dikenal: ['Tidak dikenal', 'w-kuning'],
  milik_lain: ['Milik warga lain', 'w-merah'],
};

Halaman.pemindai = async (el, r, masih) => {
  el.innerHTML = `${kepala('Pemindai NFC', 'ESP32 + RC522 yang mengirim tap kartu ke kios lewat WiFi', `
      <button class="tombol kedua" id="ujiTap">${ikon('nfc')}Uji tanpa alat</button>
      <button class="tombol utama" id="tambahAlat">${ikon('tambah')}Tambah pemindai</button>`, '',
      kotakKaca([['–', 'Pemindai online', '#kartuAlat'], ['–', 'Tap hari ini', '#kartuTap']], 'kacaNfc'))}
    <div id="isiNfc">${memuat()}</div>`;
  const isi = el.querySelector('#isiNfc');
  let data = null;
  let tunda = null;

  const gambar = () => {
    const d = data;
    const on = d.pemindai.filter((a) => a.online).length;
    const kaca = el.querySelectorAll('#kacaNfc b');
    const hariIni = new Date().toISOString().slice(0, 10);
    kaca[0].textContent = `${on}/${d.pemindai.length}`;
    kaca[1].textContent = d.tap.filter((t) => String(t.created_at).slice(0, 10) === hariIni).length;
    const api = d.server_api || `http://<IP-laptop>${d.jalur_api}`;
    isi.innerHTML = `
      <div class="kartu"><div class="kepala-kartu">${ubin('wifi', 'w-biru', true)}<h3>Isian firmware ESP32</h3></div>
        <div class="baris-info"><span>SERVER_API</span><b><code>${esc(api)}</code> <button class="tombol hantu kecil" data-salin="${esc(api)}" title="Salin">${ikon('salin')}</button></b></div>
        <div class="baris-info"><span>DEVICE_KEY</span><b>kunci pemindai di tabel bawah</b></div>
        <div class="jarak"></div>
        ${catatan(`${d.server_api ? '' : '<b>IP laptop belum terbaca</b> karena panel dibuka lewat <i>localhost</i>. Di Mac jalankan <code>ipconfig getifaddr en0</code> di Terminal, lalu ganti &lt;IP-laptop&gt;. '}
          Laptop dan ESP32 harus di WiFi <b>2,4 GHz yang sama</b>. Bila IP laptop berubah (ganti WiFi), ubah SERVER_API di firmware lalu upload ulang.`, 'lampu', 'w-kuning')}
      </div><div class="jarak"></div>

      <div class="kartu" id="kartuAlat"><div class="kepala-kartu">${ubin('nfc', 'w-sian', true)}<h3>Pemindai</h3></div>
        ${!d.pemindai.length ? kosong('Belum ada pemindai', 'Tambahkan pemindai, lalu salin kuncinya ke firmware.', 'nfc') : `<div class="tabel-wadah"><table class="tabel"><thead><tr>
          <th>Pemindai</th><th>Kunci (DEVICE_KEY)</th><th>Alamat IP</th><th>Info</th><th>Terakhir aktif</th><th>Status</th><th class="kanan">Kendali</th></tr></thead><tbody>
          ${d.pemindai.map((a, i) => `<tr><td><div class="sel-orang">${ubin('nfc', a.online ? 'w-sian' : 'w-abu', true)}<div><b>${esc(a.nama)}</b><span class="redup">${esc(a.lokasi || '-')}</span></div></div></td>
            <td style="white-space:nowrap"><code>${esc(a.kunci)}</code> <button class="tombol hantu kecil" data-salin="${esc(a.kunci)}" title="Salin">${ikon('salin')}</button></td>
            <td class="redup">${esc(a.ip || '-')}</td><td class="redup">${esc(a.info || '-')}</td>
            <td class="redup">${a.terakhir_aktif ? esc(waktuRelatif(a.terakhir_aktif)) : 'Belum pernah'}</td><td>${lencanaOnline(a.online)}</td>
            <td class="kanan" style="white-space:nowrap">
              <button class="tombol hantu kecil" data-ubah="${i}" title="Ubah nama/lokasi">${ikon('ubah')}</button>
              <button class="tombol hantu kecil" data-kunci="${i}" title="Buat kunci baru">${ikon('kunci')}</button>
              <button class="tombol hantu kecil" data-hapus="${i}" title="Hapus">${ikon('hapus')}</button></td></tr>`).join('')}</tbody></table></div>`}
      </div><div class="jarak"></div>

      <div class="kartu" id="kartuTap"><div class="kepala-kartu">${ubin('riwayat', 'w-ungu', true)}<h3>Riwayat tap terakhir</h3></div>
        ${!d.tap.length ? kosong('Belum ada tap', 'Tempelkan kartu ke pemindai. Tap akan muncul di sini dalam 3 detik.', 'nfc') : `<div class="tabel-wadah"><table class="tabel"><thead><tr>
          <th>Waktu</th><th>Pemindai</th><th>UID kartu</th><th>Hasil</th><th>Warga</th></tr></thead><tbody>
          ${d.tap.map((t) => { const s = STATUS_TAP[t.status] || [t.status, 'w-abu']; return `<tr>
            <td class="redup">${esc(tanggalJam(t.created_at))}</td><td class="redup">${esc(t.alat || 'Uji tanpa alat')}</td>
            <td><code>${esc(t.uid)}</code></td><td>${lencana(s[0], s[1])}</td>
            <td>${t.warga ? `<b>${esc(t.warga)}</b> <span class="redup">${esc(t.nik || '')}</span>` : '<span class="redup">—</span>'}</td></tr>`; }).join('')}</tbody></table></div>`}
      </div>`;

    isi.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', () => salinTeks(b.dataset.salin)));
    isi.querySelectorAll('[data-ubah]').forEach((b) => b.addEventListener('click', () => formAlat(d.pemindai[+b.dataset.ubah], muat)));
    isi.querySelectorAll('[data-kunci]').forEach((b) => b.addEventListener('click', async () => {
      const a = d.pemindai[+b.dataset.kunci];
      if (!await konfirmasi(`Buat kunci baru untuk ${a.nama}?`, 'Kunci lama langsung tidak berlaku. Ganti DEVICE_KEY di firmware lalu upload ulang.', 'Buat kunci baru', true)) return;
      await aksi(null, () => Api.post('nfc/alat/kunci', { id: a.id }), 'Kunci baru dibuat'); muat();
    }));
    isi.querySelectorAll('[data-hapus]').forEach((b) => b.addEventListener('click', async () => {
      const a = d.pemindai[+b.dataset.hapus];
      if (!await konfirmasi(`Hapus ${a.nama}?`, 'Pemindai ini tidak bisa lagi mengirim tap ke kios.', 'Hapus', true)) return;
      await aksi(null, () => Api.post('nfc/alat/hapus', { id: a.id }), 'Pemindai dihapus'); muat();
    }));
  };

  async function muat() {
    clearTimeout(tunda);
    if (!masih()) return;
    try {
      data = await Api.get('nfc/alat');
      if (!masih()) return;
      gambar();
    } catch (e) {
      if (!masih()) return;
      if (!data) { isi.innerHTML = `<div class="kartu">${kosong('Gagal memuat', e.message, 'peringatan')}</div>`; }
    }
    if (masih()) tunda = setTimeout(muat, 3000);
  }

  el.querySelector('#tambahAlat').addEventListener('click', () => formAlat(null, muat));
  el.querySelector('#ujiTap').addEventListener('click', () => dialogUjiTap(muat));
  muat();
};

function formAlat(a, selesai) {
  const d = dialog({
    judul: a ? 'Ubah pemindai' : 'Tambah pemindai', ik: 'nfc', warna: 'w-sian',
    isi: `<label class="isian"><span>Nama pemindai</span><input id="aNama" maxlength="100" value="${esc(a?.nama || '')}" placeholder="Pemindai Kios 2"></label>
      <label class="isian"><span>Lokasi</span><input id="aLokasi" maxlength="150" value="${esc(a?.lokasi || '')}" placeholder="Kios balai desa"></label>
      ${a ? '' : catatan('Kunci dibuat otomatis. Salin kunci ke <code>DEVICE_KEY</code> di firmware ESP32.', 'kunci', 'w-biru')}`,
    kaki: '<button class="tombol kedua" data-tutup>Batal</button><button class="tombol utama" data-simpan>Simpan</button>',
  });
  d.el.querySelector('[data-simpan]').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    await Api.post('nfc/alat/simpan', { id: a?.id || '', nama: d.el.querySelector('#aNama').value, lokasi: d.el.querySelector('#aLokasi').value });
    d.tutup(); selesai && selesai();
  }, a ? 'Pemindai diperbarui' : 'Pemindai ditambahkan'));
}

/** Tap tiruan: menguji alur kios tanpa ESP32 (kartu yang terdaftar langsung membuka kios) */
function dialogUjiTap(selesai) {
  const d = dialog({
    judul: 'Uji tanpa alat', ik: 'nfc', warna: 'w-sian',
    isi: `<p style="margin-top:0;color:var(--teks-2)">Ketik UID kartu yang sudah terdaftar (lihat di Data penduduk). Kios yang sedang terbuka akan menerima tap ini seperti dari ESP32.</p>
      <label class="isian"><span>UID kartu</span><input id="uidUji" maxlength="64" placeholder="mis. 04A21B9F"></label>`,
    kaki: '<button class="tombol kedua" data-tutup>Tutup</button><button class="tombol utama" data-kirim>Kirim tap</button>',
  });
  const inp = d.el.querySelector('#uidUji');
  inp.addEventListener('input', () => { inp.value = inp.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
  const kirim = (b) => aksi(b, async () => {
    const h = await Api.post('nfc/alat/uji', { uid: inp.value });
    toast(h.pesan);
    selesai && selesai();
  });
  d.el.querySelector('[data-kirim]').addEventListener('click', (e) => kirim(e.currentTarget));
  inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); kirim(d.el.querySelector('[data-kirim]')); } });
}

/** Pasang / lepas kartu NFC warga: lewat pemindai ESP32, pembaca USB, atau ketik UID
    (menggantikan dialogNfc di pusat.js) */
function dialogNfc(w) {
  let modeId = null;
  let tunda = null;
  let berhenti = false;
  const d = dialog({
    judul: 'Kartu NFC warga', ik: 'nfc', warna: 'w-sian',
    onTutup: () => {
      berhenti = true; clearTimeout(tunda);
      if (modeId) Api.post('nfc/daftar/batal', { id: modeId }).catch(() => {});
    },
    isi: `${w.uid_nfc ? catatan('Terpasang saat ini: <b>' + esc(w.uid_nfc) + '</b>', 'nfc', 'w-sian') + '<div class="jarak"></div>' : ''}
      <div class="kartu" style="padding:14px;margin:0">
        <b>Lewat pemindai ESP32</b>
        <p style="margin:.35em 0 .75em;color:var(--teks-2)">Klik tombol, lalu dalam 60 detik tempelkan kartu milik <b>${esc(w.nama)}</b> ke pemindai ESP32.</p>
        <button class="tombol utama" id="mulaiEsp">${ikon('nfc')}Daftarkan lewat pemindai ESP32</button>
        <div id="statusEsp" style="margin-top:.75em"></div>
      </div>
      <div class="jarak"></div>
      <label class="isian"><span>Atau: pembaca USB / ketik UID</span><input id="uidBaru" maxlength="64" placeholder="Klik di sini, tempel kartu ke pembaca USB / ketik UID lalu Enter"></label>`,
    kaki: `${w.uid_nfc ? '<button class="tombol bahaya" data-lepas>Lepas kartu</button>' : ''}<button class="tombol kedua" data-tutup>Tutup</button><button class="tombol utama" data-simpan>Simpan UID</button>`,
  });
  const inp = d.el.querySelector('#uidBaru');
  const statusEl = d.el.querySelector('#statusEsp');
  const tombolEsp = d.el.querySelector('#mulaiEsp');

  const simpan = (uid, b) => aksi(b, async () => {
    await Api.post('penduduk/nfc', { id: w.id, uid });
    d.tutup(); App.tampil();
  }, uid ? `Kartu terpasang ke ${w.nama}` : `Kartu dilepas dari ${w.nama}`);
  inp.addEventListener('input', () => { inp.value = inp.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
  inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); if (inp.value.length >= 4) simpan(inp.value, d.el.querySelector('[data-simpan]')); } });
  d.el.querySelector('[data-simpan]').addEventListener('click', (e) => { if (inp.value.length >= 4) simpan(inp.value, e.currentTarget); else toast('UID kartu minimal 4 karakter.'); });
  d.el.querySelector('[data-lepas]')?.addEventListener('click', (e) => simpan('', e.currentTarget));

  const tulis = (teks, w_ = 'w-biru', ik = 'nfc') => { statusEl.innerHTML = catatan(teks, ik, w_); };

  async function cek() {
    if (berhenti || !modeId) return;
    try {
      const s = await Api.get('nfc/daftar/status', { id: modeId });
      if (berhenti) return;
      if (s.keadaan === 'berhasil') {
        modeId = null;
        tulis(`<b>Berhasil.</b> Kartu <code>${esc(s.uid)}</code> terpasang ke ${esc(w.nama)}.`, 'w-hijau', 'cek');
        toast(`Kartu terpasang ke ${w.nama}`);
        setTimeout(() => { d.tutup(); App.tampil(); }, 1200);
        return;
      }
      if (s.keadaan === 'milik_lain') {
        modeId = null; tombolEsp.disabled = false;
        tulis(esc(s.pesan || 'Kartu milik warga lain.'), 'w-merah', 'peringatan');
        return;
      }
      if (s.keadaan === 'habis' || s.keadaan === 'batal') {
        modeId = null; tombolEsp.disabled = false;
        tulis('Waktu habis, belum ada kartu yang ditempel. Klik tombol lagi untuk mencoba.', 'w-kuning', 'jam');
        return;
      }
      tulis(`Tempelkan kartu ke pemindai ESP32 sekarang… <b>${s.sisa}</b> detik
        ${s.pemindai_online ? '' : '<br><b>Pemindai sedang offline.</b> Nyalakan ESP32 dan cek WiFi/IP di menu Pemindai NFC.'}`,
        s.pemindai_online ? 'w-biru' : 'w-kuning', 'nfc');
    } catch (e) {
      tulis(esc(e.message), 'w-merah', 'peringatan');
    }
    tunda = setTimeout(cek, 1000);
  }

  tombolEsp.addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    const h = await Api.post('nfc/daftar/mulai', { id: w.id });
    modeId = h.id;
    tombolEsp.disabled = true;
    cek();
  }));
}

/* =====================================================================
   ADMISTRA Panel Web — admin pusat (kendali data) & pemantauan perangkat
===================================================================== */
'use strict';

/* =================================================================
   Formulir penduduk (sesuai KTP) + bantuan + kartu NFC
================================================================= */
const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'];
const KAWIN = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];

function pilihan(nama, daftar, nilai) {
  return `<div class="chip-baris" data-pilihan="${nama}" style="margin:0">${daftar.map((d) =>
    `<button type="button" class="chip pilih ${d === nilai ? 'aktif' : ''}" data-v="${esc(d)}">${esc(d)}</button>`).join('')}<input type="hidden" name="${nama}" value="${esc(nilai || '')}"></div>`;
}

Halaman['penduduk-form'] = async (el, r, masih) => {
  const id = +(r.bagian[1] || 0);
  const w = id ? await Api.get('penduduk/detail', { id }) : { jenis_bantuan: [], kewarganegaraan: 'WNI', status_ekonomi: 'Mampu' };
  if (!masih()) return;
  el.innerHTML = `${kepala(id ? 'Ubah data warga' : 'Tambah warga', '', '', id ? `penduduk/${id}` : 'penduduk')}
  <form id="formP" autocomplete="off">
    <div class="kisi k21" style="align-items:start">
      <div>
        <div class="kartu"><div class="kepala-kartu">${ubin('orang', 'w-biru', true)}<h3>Identitas KTP</h3></div>
          ${pilihFotoHtml(w.nama, fotoWarga(w), 96, 'Pas foto warga (tampil di kios seperti KTP)')}
          ${pilihDesaHtml('pDesa', w.desa_id)}
          <div class="baris-isian">
            <label class="isian"><span>NIK (16 digit)</span><input name="nik" inputmode="numeric" maxlength="16" required value="${esc(w.nik || '')}"></label>
            <label class="isian"><span>Nomor KK (opsional)</span><input name="no_kk" inputmode="numeric" maxlength="16" value="${esc(w.no_kk || '')}"></label>
          </div>
          <label class="isian"><span>Nama lengkap</span><input name="nama" maxlength="150" required value="${esc(w.nama || '')}" style="text-transform:uppercase"></label>
          <div class="baris-isian">
            <label class="isian"><span>Tempat lahir</span><input name="tempat_lahir" maxlength="100" value="${esc(w.tempat_lahir || '')}"></label>
            <label class="isian"><span>Tanggal lahir</span><input name="tanggal_lahir" type="date" value="${esc(w.tanggal_lahir || '')}"></label>
          </div>
          <div class="isian"><span>Jenis kelamin</span>${pilihan('jenis_kelamin', ['Laki-laki', 'Perempuan'], w.jenis_kelamin)}</div>
          <div class="isian"><span>Golongan darah</span>${pilihan('golongan_darah', ['A', 'B', 'AB', 'O', '-'], w.golongan_darah)}</div>
          <div class="isian"><span>Agama</span>${pilihan('agama', AGAMA, w.agama)}</div>
          <div class="isian"><span>Status perkawinan</span>${pilihan('status_perkawinan', KAWIN, w.status_perkawinan)}</div>
          <div class="baris-isian">
            <label class="isian"><span>Pekerjaan</span><input name="pekerjaan" maxlength="100" value="${esc(w.pekerjaan || '')}"></label>
            <div class="isian"><span>Kewarganegaraan</span>${pilihan('kewarganegaraan', ['WNI', 'WNA'], w.kewarganegaraan || 'WNI')}</div>
          </div>
        </div>
        <div class="jarak"></div>
        <div class="kartu"><div class="kepala-kartu">${ubin('home', 'w-sian', true)}<h3>Alamat</h3></div>
          <label class="isian"><span>Alamat / dusun</span><textarea name="alamat">${esc(w.alamat || '')}</textarea></label>
          <div class="baris-isian">
            <label class="isian"><span>RT</span><input name="rt" inputmode="numeric" maxlength="3" value="${esc(w.rt || '')}"></label>
            <label class="isian"><span>RW</span><input name="rw" inputmode="numeric" maxlength="3" value="${esc(w.rw || '')}"></label>
          </div>
        </div>
      </div>
      <div>
        <div class="kartu"><div class="kepala-kartu">${ubin('bansos', 'w-hijau', true)}<h3>Bantuan sosial</h3></div>
          ${JENIS_BANTUAN.map(([k, l, ket]) => `<label class="pilih-kartu ${w.jenis_bantuan.includes(k) ? 'aktif' : ''}">${ubin('bansos', 'w-hijau', true)}
            <div class="isi"><b>${esc(l)}</b><small>${esc(ket)}</small></div><input type="checkbox" name="bantuan" value="${esc(k)}" ${w.jenis_bantuan.includes(k) ? 'checked' : ''}></label>`).join('')}
          <div class="jarak"></div>
          <div class="isian"><span>Desil kesejahteraan (DTSEN)</span>${pilihan('desil', ['Belum', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'], w.desil ? String(w.desil) : 'Belum')}</div>
          <div class="isian"><span>Status ekonomi</span>${pilihan('status_ekonomi', ['Mampu', 'Tidak Mampu'], w.status_ekonomi || 'Mampu')}</div>
        </div>
        <div class="jarak"></div>
        <div class="kartu"><div class="kepala-kartu">${ubin('nfc', 'w-sian', true)}<h3>Kartu NFC</h3></div>
          <label class="isian" style="margin:0"><span>UID kartu</span><input name="uid_nfc" maxlength="64" value="${esc(w.uid_nfc || '')}" placeholder="Klik lalu tempel kartu"></label>
        </div>
        <div class="jarak"></div>
        <button class="tombol utama penuh" data-sibuk="Menyimpan…">${ikon('simpan')}${id ? 'Simpan perubahan' : 'Simpan warga'}</button>
      </div>
    </div>
  </form>`;

  const f = el.querySelector('#formP');
  const fotoDipilih = pasangPilihFoto(f);
  f.querySelectorAll('[data-pilihan]').forEach((g) => g.querySelectorAll('.chip').forEach((c) => c.addEventListener('click', () => {
    g.querySelectorAll('.chip').forEach((x) => x.classList.toggle('aktif', x === c));
    g.querySelector('input').value = c.dataset.v;
    if (g.dataset.pilihan === 'desil' && +c.dataset.v && +c.dataset.v <= 4) {
      const ek = f.querySelector('[data-pilihan=status_ekonomi]');
      ek.querySelectorAll('.chip').forEach((x) => x.classList.toggle('aktif', x.dataset.v === 'Tidak Mampu'));
      ek.querySelector('input').value = 'Tidak Mampu';
    }
  })));
  f.querySelectorAll('input[name=bantuan]').forEach((c) => c.addEventListener('change', () => c.closest('.pilih-kartu').classList.toggle('aktif', c.checked)));
  ['nik', 'no_kk', 'rt', 'rw'].forEach((n) => f[n].addEventListener('input', () => { f[n].value = f[n].value.replace(/\D/g, ''); }));
  f.uid_nfc.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
  f.uid_nfc.addEventListener('input', () => { f.uid_nfc.value = f.uid_nfc.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });

  f.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (f.nik.value.length !== 16) { toast('NIK harus 16 digit.'); f.nik.focus(); return; }
    if (f.no_kk.value && f.no_kk.value.length !== 16) { toast('Nomor KK harus 16 digit.'); f.no_kk.focus(); return; }
    const isi = {
      id, nik: f.nik.value, no_kk: f.no_kk.value, nama: f.nama.value.trim().toUpperCase(), tempat_lahir: f.tempat_lahir.value.trim(),
      tanggal_lahir: f.tanggal_lahir.value, jenis_kelamin: f.jenis_kelamin.value, golongan_darah: f.golongan_darah.value, agama: f.agama.value,
      status_perkawinan: f.status_perkawinan.value, pekerjaan: f.pekerjaan.value.trim(), kewarganegaraan: f.kewarganegaraan.value,
      alamat: f.alamat.value.trim(), rt: f.rt.value, rw: f.rw.value,
      jenis_bantuan: [...f.querySelectorAll('input[name=bantuan]:checked')].map((c) => c.value),
      desil: f.desil.value === 'Belum' ? '' : f.desil.value, status_ekonomi: f.status_ekonomi.value, uid_nfc: f.uid_nfc.value,
      desa_id: f.desa_id.value,
    };
    if (!isi.desa_id) { toast('Pilih desa warga.'); f.desa_id.focus(); return; }
    const h = await aksi(f.querySelector('button.utama'), async () => {
      const r = await Api.post('penduduk/simpan', isi);
      if (fotoDipilih()) await unggahFoto('penduduk/foto/simpan', r.id, fotoDipilih());
      return r;
    }, id ? 'Data warga diperbarui' : 'Warga ditambahkan');
    Rute.ke('penduduk/' + h.id);
  });
};

/** Pasang / lepas kartu NFC (pembaca USB mode keyboard atau ketik manual) */
function dialogNfc(w) {
  const d = dialog({
    judul: 'Kartu NFC warga', ik: 'nfc', warna: 'w-sian',
    isi: `<p style="margin-top:0;color:var(--teks-2)">Klik kolom di bawah, lalu tempelkan kartu milik <b>${esc(w.nama)}</b> ke pembaca kartu USB. UID akan terisi dan tersimpan otomatis.</p>
      ${w.uid_nfc ? catatan('Terpasang saat ini: <b>' + esc(w.uid_nfc) + '</b>', 'nfc', 'w-sian') + '<div class="jarak"></div>' : ''}
      <label class="isian"><span>UID kartu</span><input id="uidBaru" maxlength="64" placeholder="Tempel kartu / ketik UID lalu Enter"></label>`,
    kaki: `${w.uid_nfc ? '<button class="tombol bahaya" data-lepas>Lepas kartu</button>' : ''}<button class="tombol kedua" data-tutup>Tutup</button><button class="tombol utama" data-simpan>Simpan</button>`,
  });
  const inp = d.el.querySelector('#uidBaru');
  const simpan = (uid, b) => aksi(b, async () => {
    await Api.post('penduduk/nfc', { id: w.id, uid });
    d.tutup(); App.tampil();
  }, uid ? `Kartu terpasang ke ${w.nama}` : `Kartu dilepas dari ${w.nama}`);
  inp.addEventListener('input', () => { inp.value = inp.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
  inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); if (inp.value.length >= 4) simpan(inp.value, d.el.querySelector('[data-simpan]')); } });
  d.el.querySelector('[data-simpan]').addEventListener('click', (e) => { if (inp.value.length >= 4) simpan(inp.value, e.currentTarget); else toast('UID kartu minimal 4 karakter.'); });
  d.el.querySelector('[data-lepas]')?.addEventListener('click', (e) => simpan('', e.currentTarget));
}

/* =================================================================
   Kios & akun — pantau (kades) / kendali (pusat)
================================================================= */
Halaman.perangkat = async (el, r, masih) => {
  const pusat = App.jenis === 'pusat';
  const semua = pusat && !App.desaFilter;
  el.innerHTML = `${kepala(pusat ? 'Kios & akun' : 'Kios & petugas', pusat ? 'Kios, akun sekdes & kades' : 'Status online kios dan sekdes', `
      ${pusat ? `<button class="tombol kedua" id="tambahKios">${ikon('tablet')}Tambah kios</button><button class="tombol utama" id="tambahAkun">${ikon('tambahOrang')}Tambah akun</button>` : ''}`, '',
      kotakKaca([['–', 'Kios online', '#kartuKios'], ['–', 'Petugas online', '#kartuAkun']], 'kacaPerangkat'))}
    <div id="isiPerangkat">${memuat()}</div>`;
  const isi = el.querySelector('#isiPerangkat');
  let data = null;

  const gambar = () => {
    const d = data;
    const kiosOn = d.kios.filter((k) => k.online && k.aktif).length;
    const akunOn = d.akun.filter((a) => a.online).length;
    const kaca = el.querySelectorAll('#kacaPerangkat b');
    kaca[0].textContent = `${kiosOn}/${d.kios.length}`;
    kaca[1].textContent = `${akunOn}/${d.akun.length}`;
    isi.innerHTML = `
      <div class="kartu" id="kartuKios"><div class="kepala-kartu">${ubin('tablet', 'w-sian', true)}<h3>Kios layanan mandiri</h3></div>
        ${!d.kios.length ? kosong('Belum ada kios', pusat ? 'Tambahkan kios lalu aktivasi di perangkat dengan kode & PIN.' : 'Kios ditambahkan oleh admin pusat.', 'tablet') : `<div class="tabel-wadah"><table class="tabel"><thead><tr>
          <th>Kios</th><th>${semua ? 'Desa' : 'Lokasi'}</th><th>Perangkat</th><th>Terakhir aktif</th><th class="kanan">Surat hari ini</th><th>Status</th>${pusat ? '<th class="kanan">Kendali</th>' : ''}</tr></thead><tbody>
          ${d.kios.map((k, i) => `<tr><td><div class="sel-orang">${ubin('tablet', k.online && k.aktif ? 'w-sian' : 'w-abu', true)}<div><b>${esc(k.kode)}</b><span class="redup">${esc(k.nama)}</span></div></div></td>
            <td class="redup">${esc((semua ? k.desa : k.lokasi) || '-')}</td><td class="redup">${k.teraktivasi ? esc(k.info || '-') : 'Belum diaktivasi'}</td><td class="redup">${k.last_seen ? esc(waktuRelatif(k.last_seen)) : '-'}</td>
            <td class="kanan"><b>${k.surat_hari_ini}</b></td><td>${lencanaOnline(k.online, k.aktif)}</td>
            ${pusat ? `<td class="kanan" style="white-space:nowrap"><label class="saklar" title="Kios aktif"><input type="checkbox" data-kios-aktif="${i}" ${k.aktif ? 'checked' : ''}><span></span></label>
              <button class="tombol hantu kecil" data-kios-ubah="${i}" title="Ubah / PIN">${ikon('ubah')}</button>
              <button class="tombol hantu kecil" data-kios-cabut="${i}" title="Cabut aktivasi">${ikon('putus')}</button>
              <button class="tombol hantu kecil" data-kios-hapus="${i}" title="Hapus">${ikon('hapus')}</button></td>` : ''}</tr>`).join('')}</tbody></table></div>`}
      </div><div class="jarak"></div>
      <div class="kartu" id="kartuAkun"><div class="kepala-kartu">${ubin('orang', 'w-hijau', true)}<h3>${pusat ? 'Akun petugas' : 'Sekretaris desa'}</h3></div>
        ${!d.akun.length ? kosong('Belum ada akun', '', 'orang') : `<div class="tabel-wadah"><table class="tabel"><thead><tr>
          <th>Petugas</th><th>Peran</th>${semua ? '<th>Desa</th>' : ''}<th>Perangkat terakhir</th><th>Terakhir aktif</th><th>Status</th>${pusat ? '<th class="kanan">Kendali</th>' : ''}</tr></thead><tbody>
          ${d.akun.map((a, i) => `<tr><td><div class="sel-orang">${avatar(a.nama, 38, fotoAkun(a))}<div><b>${esc(a.nama)}</b><span class="redup">@${esc(a.username)}</span></div></div></td>
            <td>${lencana(a.role === 'admin_pusat' ? 'Admin Kabupaten' : a.peran, a.role === 'admin_pusat' ? 'w-biru' : a.role === 'kades' ? 'w-ungu' : 'w-sian')}</td>${semua ? `<td class="redup">${esc(a.desa || '—')}</td>` : ''}
            <td class="redup">${esc(a.perangkat_info || '-')}</td><td class="redup">${a.last_seen ? esc(waktuRelatif(a.last_seen)) : 'Belum pernah masuk'}</td>
            <td>${lencanaOnline(a.online, a.aktif)}</td>
            ${pusat ? `<td class="kanan" style="white-space:nowrap">${a.id === App.pengguna.id ? '<span class="redup">Akun Anda</span>' : `<label class="saklar" title="Akun aktif"><input type="checkbox" data-akun-aktif="${i}" ${a.aktif ? 'checked' : ''}><span></span></label>
              <button class="tombol hantu kecil" data-akun-keluar="${i}" title="Paksa keluar">${ikon('keluar')}</button>`}
              <button class="tombol hantu kecil" data-akun-ubah="${i}" title="Ubah / sandi">${ikon('ubah')}</button></td>` : ''}</tr>`).join('')}</tbody></table></div>`}
      </div>`;
    if (!pusat) return;
    const k = (i) => d.kios[+i];
    const a = (i) => d.akun[+i];
    isi.querySelectorAll('[data-kios-aktif]').forEach((c) => c.addEventListener('change', () => aksi(null,
      () => Api.post('kios/aktif', { id: k(c.dataset.kiosAktif).id, aktif: c.checked }), c.checked ? 'Kios diaktifkan' : 'Kios dinonaktifkan — layar kios terkunci').then(muat, muat)));
    isi.querySelectorAll('[data-kios-ubah]').forEach((b) => b.addEventListener('click', () => formKios(k(b.dataset.kiosUbah), muat)));
    isi.querySelectorAll('[data-kios-cabut]').forEach((b) => b.addEventListener('click', async () => {
      const x = k(b.dataset.kiosCabut);
      if (!await konfirmasi(`Cabut aktivasi ${x.kode}?`, 'Perangkat kios harus memasukkan kode & PIN lagi untuk bisa dipakai.', 'Cabut', true)) return;
      await aksi(null, () => Api.post('kios/cabut', { id: x.id }), 'Aktivasi kios dicabut'); muat();
    }));
    isi.querySelectorAll('[data-kios-hapus]').forEach((b) => b.addEventListener('click', async () => {
      const x = k(b.dataset.kiosHapus);
      if (!await konfirmasi(`Hapus ${x.kode}?`, 'Kios dihapus permanen. Riwayat surat tetap tersimpan.', 'Hapus', true)) return;
      await aksi(null, () => Api.post('kios/hapus', { id: x.id }), 'Kios dihapus'); muat();
    }));
    isi.querySelectorAll('[data-akun-aktif]').forEach((c) => c.addEventListener('change', () => aksi(null,
      () => Api.post('akun/aktif', { id: a(c.dataset.akunAktif).id, aktif: c.checked }), c.checked ? 'Akun diaktifkan' : 'Akun dinonaktifkan & dikeluarkan dari semua perangkat').then(muat, muat)));
    isi.querySelectorAll('[data-akun-keluar]').forEach((b) => b.addEventListener('click', async () => {
      const x = a(b.dataset.akunKeluar);
      if (!await konfirmasi(`Keluarkan ${x.nama}?`, 'Semua sesi akun ini (HP & web) diakhiri. Pengguna perlu masuk lagi.', 'Keluarkan', true)) return;
      await aksi(null, () => Api.post('akun/keluarkan', { id: x.id }), 'Akun dikeluarkan'); muat();
    }));
    isi.querySelectorAll('[data-akun-ubah]').forEach((b) => b.addEventListener('click', () => formAkun(a(b.dataset.akunUbah), muat)));
  };

  const muat = async () => {
    try {
      data = await Api.get('perangkat');
      if (masih()) gambar();
    } catch (e) { if (masih() && !data) isi.innerHTML = kosong('Gagal memuat', e.message, 'peringatan'); }
  };
  if (pusat) {
    el.querySelector('#tambahKios').addEventListener('click', () => formKios(null, muat));
    el.querySelector('#tambahAkun').addEventListener('click', () => formAkun(null, muat));
  }
  await muat();
  const t = setInterval(() => { if (!masih()) { clearInterval(t); return; } if (!document.querySelector('.layar-gelap')) muat(); }, 15000);
};

function formKios(k, selesai) {
  const baru = !k;
  k = k || { id: 0, kode: '', nama: '', lokasi: '' };
  const d = dialog({
    judul: baru ? 'Tambah kios' : `Ubah ${k.kode}`, ik: 'tablet', warna: 'w-sian',
    isi: `${pilihDesaHtml('kDesa', k.desa_id)}<label class="isian"><span>Kode kios</span><input id="kKode" maxlength="30" value="${esc(k.kode)}" placeholder="KIOS-02"></label>
      <label class="isian"><span>Nama kios</span><input id="kNama" maxlength="100" value="${esc(k.nama)}" placeholder="Kios Balai Desa"></label>
      <label class="isian"><span>Lokasi</span><input id="kLokasi" maxlength="150" value="${esc(k.lokasi || '')}"></label>
      <label class="isian"><span>${baru ? 'PIN aktivasi (min. 6 angka)' : 'PIN baru (kosongkan bila tetap)'}</span><input id="kPin" type="password" inputmode="numeric" maxlength="12"></label>
`,
    kaki: `<button class="tombol kedua" data-tutup>Batal</button><button class="tombol utama" data-simpan>Simpan</button>`,
  });
  const $ = (s) => d.el.querySelector(s);
  $('#kKode').addEventListener('input', (e) => { e.target.value = e.target.value.toUpperCase(); });
  $('[data-simpan]').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    await Api.post('kios/simpan', { id: k.id, desa_id: $('#kDesa').value, kode: $('#kKode').value.trim(), nama: $('#kNama').value.trim(), lokasi: $('#kLokasi').value.trim(), pin: $('#kPin').value.replace(/\D/g, '') });
    d.tutup(); selesai();
  }, baru ? 'Kios ditambahkan' : 'Kios diperbarui'));
}

function formAkun(a, selesai) {
  const baru = !a;
  a = a || { id: 0, nama: '', username: '', role: 'sekdes', jabatan: '', telepon: '' };
  const role = a.role === 'admin' ? 'sekdes' : a.role;
  const d = dialog({
    judul: baru ? 'Tambah akun petugas' : 'Ubah akun', ik: 'tambahOrang',
    isi: `${pilihFotoHtml(a.nama, fotoAkun(a), 88, 'Foto petugas')}<div class="isian"><span>Peran</span>${pilihan('peran', ['Sekretaris Desa', 'Kepala Desa', 'Admin Pusat'], { sekdes: 'Sekretaris Desa', kades: 'Kepala Desa', admin_pusat: 'Admin Pusat' }[role])}</div>
      <div id="wadahDesaAkun" style="${role === 'admin_pusat' ? 'display:none' : ''}">${pilihDesaHtml('aDesa', a.desa_id)}</div>
      <label class="isian"><span>Nama lengkap</span><input id="aNama" maxlength="150" value="${esc(a.nama)}"></label>
      <div class="baris-isian"><label class="isian"><span>Nama pengguna</span><input id="aUser" maxlength="60" value="${esc(a.username)}"></label>
      <label class="isian"><span>Telepon (opsional)</span><input id="aTelp" maxlength="30" value="${esc(a.telepon || '')}"></label></div>
      <label class="isian"><span>Jabatan (opsional)</span><input id="aJabatan" maxlength="100" value="${esc(a.jabatan || '')}"></label>
      <label class="isian"><span>${baru ? 'Kata sandi (min. 6)' : 'Sandi baru (kosongkan bila tetap)'}</span><input id="aSandi" type="password" autocomplete="new-password"></label>
      ${baru ? '' : catatan('Mengganti sandi akan mengeluarkan akun ini dari semua perangkat.', 'info', 'w-kuning')}`,
    kaki: `<button class="tombol kedua" data-tutup>Batal</button><button class="tombol utama" data-simpan>Simpan</button>`,
  });
  const $ = (s) => d.el.querySelector(s);
  const fotoDipilih = pasangPilihFoto(d.el);
  const g = $('[data-pilihan=peran]');
  g.querySelectorAll('.chip').forEach((c) => c.addEventListener('click', () => {
    g.querySelectorAll('.chip').forEach((x) => x.classList.toggle('aktif', x === c));
    g.querySelector('input').value = c.dataset.v;
    $('#wadahDesaAkun').style.display = c.dataset.v === 'Admin Pusat' ? 'none' : '';
  }));
  $('#aUser').addEventListener('input', (e) => { e.target.value = e.target.value.toLowerCase().replace(/[^a-z0-9._]/g, ''); });
  $('[data-simpan]').addEventListener('click', (e) => aksi(e.currentTarget, async () => {
    const peran = { 'Sekretaris Desa': 'sekdes', 'Kepala Desa': 'kades', 'Admin Pusat': 'admin_pusat' }[g.querySelector('input').value] || 'sekdes';
    const h = await Api.post('akun/simpan', { id: a.id, desa_id: $('#aDesa').value, nama: $('#aNama').value.trim(), username: $('#aUser').value.trim(), role: peran, jabatan: $('#aJabatan').value.trim(), telepon: $('#aTelp').value.trim(), password: $('#aSandi').value });
    if (fotoDipilih()) {
      const f = await unggahFoto('akun/foto/simpan', h.id, fotoDipilih());
      if (h.id === App.pengguna.id) { App.simpanPengguna(f); App.gambarAvatarAtas(); }
    }
    d.tutup(); selesai();
  }, baru ? 'Akun dibuat' : 'Akun diperbarui'));
}

/* =================================================================
   Jejak audit
================================================================= */
function gayaAudit(aksi) {
  if (aksi.startsWith('gagal') || aksi === 'wajah_tidak_cocok') return ['peringatan', 'w-merah'];
  if (/hapus|nonaktif|cabut|paksa_keluar/.test(aksi)) return ['daya', 'w-merah'];
  if (aksi.includes('wajah')) return ['wajah', 'w-ungu'];
  if (aksi.includes('nfc')) return ['nfc', 'w-sian'];
  if (aksi.includes('penduduk')) return ['orang', 'w-biru'];
  if (aksi.includes('cetak')) return ['cetak', 'w-hijau'];
  if (/template|gambar/.test(aksi)) return ['template', 'w-ungu'];
  if (aksi === 'masuk' || aksi === 'keluar') return ['keluar', 'w-biru'];
  if (aksi.includes('kios')) return ['tablet', 'w-sian'];
  return ['ubah', 'w-abu'];
}

Halaman.audit = async (el, r, masih) => {
  let q = '', hal = 1;
  el.innerHTML = `${kepala('Jejak audit', 'Semua perubahan data tercatat')}
    <div class="kartu"><div class="kolom-cari" style="max-width:420px;margin-bottom:14px">${ikon('cari')}<input id="cariA" placeholder="Cari aksi, nama, atau keterangan…"></div><div id="isiA">${memuat()}</div></div>`;
  const isi = el.querySelector('#isiA');
  const muat = async () => {
    const d = await Api.get('audit', { q, hal });
    if (!masih()) return;
    isi.innerHTML = (!d.item.length ? kosong('Belum ada aktivitas', '', 'audit') : `<div class="tabel-wadah"><table class="tabel"><thead><tr><th>Aksi</th><th>Keterangan</th><th>Oleh</th><th>Desa</th><th>Waktu</th></tr></thead><tbody>
      ${d.item.map((a) => { const [ik, w] = gayaAudit(a.aksi); return `<tr><td><div class="sel-orang">${ubin(ik, w, true)}<b>${esc(a.aksi.replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase()))}</b></div></td>
        <td class="redup">${esc(a.keterangan || '-')}</td><td>${esc(a.aktor || 'Sistem')} ${a.aktor_tipe === 'kios' ? lencana('Kios', 'w-sian') : ''}</td><td class="redup">${esc(a.desa || '—')}</td><td class="redup" style="white-space:nowrap">${esc(tanggalJam(a.waktu))}</td></tr>`; }).join('')}
      </tbody></table></div>`) + navHalaman({ total: d.total, lagi: d.lagi }, hal, null, 'aktivitas');
    pasangNav(isi, (h) => { hal = h; muat(); });
  };
  el.querySelector('#cariA').addEventListener('input', tundaKetik((e) => { q = e.target.value.trim(); hal = 1; muat(); }));
  await muat();
};

/* =================================================================
   Pengaturan desa
================================================================= */
Halaman.pengaturan = async (el, r, masih) => {
  const p = await Api.get('pengaturan', { desa_id: '' });
  if (!masih()) return;
  const ambang = Math.min(0.98, Math.max(0.6, parseFloat(p.ambang_wajah) || 0.82));
  el.innerHTML = `${kepala('Pengaturan kabupaten', 'Berlaku untuk semua desa · identitas tiap desa diatur di menu Desa')}
    <form id="formAtur"><div class="kisi k2" style="align-items:start">
      <div class="kartu"><div class="kepala-kartu">${ubin('gedung', 'w-biru', true)}<h3>Kabupaten</h3></div>
        <label class="isian"><span>Nama kabupaten</span><input name="kabupaten" value="${esc(p.kabupaten)}"></label>
        ${barisInfo('Jumlah desa', angka(p.jumlah_desa))}
      </div>
      <div class="kartu"><div class="kepala-kartu">${ubin('gambar', 'w-kuning', true)}<h3>Lambang di kop surat</h3></div>
        <div style="display:flex;gap:16px;align-items:center">
          <div id="lambangKop" style="width:96px;height:116px;border:1px dashed var(--garis);border-radius:12px;display:grid;place-items:center;background:var(--latar);overflow:hidden">
            ${p.logo_kop ? `<img src="../${esc(p.logo_kop)}" alt="Lambang" style="max-width:88px;max-height:108px">` : '<small class="sub" style="text-align:center;padding:6px">Belum ada lambang</small>'}</div>
          <div style="flex:1"><p class="sub" style="margin-top:0">Lambang <b>${esc(p.kabupaten)}</b> dipakai di kop semua surat pekon/desa. Gunakan PNG berlatar transparan.</p>
            <input type="file" id="berkasLambang" accept="image/png,image/jpeg,image/webp" hidden>
            <button type="button" class="tombol kedua" id="unggahLambang">${ikon('naik')}Unggah lambang</button>
            ${p.logo_kop ? `<button type="button" class="tombol hantu" id="hapusLambang">${ikon('hapus')}Lepas</button>` : ''}</div>
        </div>
      </div>
      <div class="kartu"><div class="kepala-kartu">${ubin('wajah', 'w-ungu', true)}<h3>Verifikasi wajah kios</h3></div>
        <b style="font-size:26px" id="nilaiAmbang">${ambang.toFixed(2).replace('.', ',')}</b>
        <input type="range" name="ambang_wajah" min="0.6" max="0.98" step="0.01" value="${ambang}" style="width:100%;accent-color:var(--ungu)">
        <p class="sub" style="margin-bottom:0">Semakin tinggi semakin ketat.</p></div>
    </div><div class="jarak"></div>
    <button class="tombol utama" data-sibuk="Menyimpan…">${ikon('simpan')}Simpan pengaturan</button></form>`;
  const f = el.querySelector('#formAtur');
  const berkasL = el.querySelector('#berkasLambang');
  el.querySelector('#unggahLambang').addEventListener('click', () => berkasL.click());
  berkasL.addEventListener('change', async () => {
    const b = berkasL.files[0]; berkasL.value = '';
    if (!b) return;
    const fd = new FormData(); fd.append('gambar', b);
    await aksi(null, () => Api.unggah('kop/lambang', fd), 'Lambang kop tersimpan');
    App.tampil();
  });
  el.querySelector('#hapusLambang')?.addEventListener('click', async () => {
    await aksi(null, () => Api.post('kop/lambang', { hapus: '1' }), 'Lambang dilepas');
    App.tampil();
  });
  f.ambang_wajah.addEventListener('input', () => { el.querySelector('#nilaiAmbang').textContent = (+f.ambang_wajah.value).toFixed(2).replace('.', ','); });
  f.addEventListener('submit', async (e) => {
    e.preventDefault();
    await aksi(f.querySelector('button.utama'), () => Api.post('pengaturan/simpan', Object.fromEntries(new FormData(f))), 'Pengaturan tersimpan');
  });
};

/* =================================================================
   DESA — admin kabupaten mengelola desa
================================================================= */
function pilihDesaHtml(id, nilai, label = 'Desa') {
  const awal = nilai || App.desaFilter || (App.daftarDesa.length === 1 ? App.daftarDesa[0].id : '');
  return `<label class="isian"><span>${esc(label)}</span><select id="${id}" name="desa_id" required>
    <option value="">Pilih desa…</option>${App.daftarDesa.filter((d) => d.aktif || String(d.id) === String(awal))
      .map((d) => `<option value="${d.id}" ${String(d.id) === String(awal) ? 'selected' : ''}>${esc(d.nama)}</option>`).join('')}</select></label>`;
}

const slug = (t) => String(t || '').toLowerCase().replace(/^(desa|kelurahan)\s+/, '').replace(/[^a-z0-9]+/g, '');

Halaman.desa = async (el, r, masih) => {
  await App.muatDesa();
  if (!masih()) return;
  const daftar = App.daftarDesa;
  el.innerHTML = `${kepala('Desa', `Kabupaten · ${daftar.length} desa`, `<button class="tombol utama" id="tambahDesa">${ikon('tambah')}Tambah desa</button>`, '',
      kotakKaca([[angka(daftar.filter((d) => d.aktif).length), 'Desa aktif', '#', 'data-tampil-desa="aktif"'], [angka(daftar.reduce((a, d) => a + d.penduduk, 0)), 'Penduduk', 'penduduk'],
        [`${daftar.reduce((a, d) => a + d.kios_online, 0)}/${daftar.reduce((a, d) => a + d.kios_total, 0)}`, 'Kios online', 'perangkat']]))}
    ${daftar.length ? `<div class="chip-baris" id="chipDesa">${[['semua', 'Semua desa'], ['aktif', 'Desa aktif'], ['nonaktif', 'Nonaktif']].map(([k, l]) => `<button class="chip ${k === 'semua' ? 'aktif' : ''}" data-f="${k}">${l}</button>`).join('')}</div><div class="jarak"></div>` : ''}
    ${!daftar.length ? `<div class="kartu">${kosong('Belum ada desa', 'Tambahkan desa beserta akun kades, sekdes, dan kiosnya.', 'gedung')}</div>` : `<div class="kisi k3">
      ${daftar.map((d, i) => `<div class="kartu kartu-desa ${d.aktif ? '' : 'nonaktif'}">
        <div class="atas-desa"><div title="${esc(d.nama)}"><h3>${esc(d.nama)}</h3><small>${esc(d.kecamatan || 'Kecamatan belum diisi')}${d.kode ? ' · ' + esc(d.kode) : ''}</small></div>
          <label class="saklar-desa" title="${d.aktif ? 'Nonaktifkan desa' : 'Aktifkan desa'}"><span class="teks">${d.aktif ? 'Aktif' : 'Nonaktif'}</span><span class="saklar"><input type="checkbox" data-aktif="${i}" ${d.aktif ? 'checked' : ''}><span></span></span></label></div>
        <div class="angka-desa"><div><b>${angka(d.penduduk)}</b><small>Penduduk</small></div><div><b>${angka(d.surat_bulan)}</b><small>Surat bln ini</small></div><div><b>${d.kios_online}/${d.kios_total}</b><small>Kios online</small></div></div>
        <div class="petugas">
          <div class="daftar-item" style="padding:8px 0">${ubin('orang', 'w-ungu', true)}<div class="isi"><b>${d.kades ? esc(d.kades.nama) : 'Belum ada kades'}</b><small>${d.kades ? `<span class="titik-on ${d.kades.online ? 'on' : ''}"></span>@${esc(d.kades.username)} · Kepala desa` : 'Tambahkan di Kios & akun'}</small></div></div>
          <div class="daftar-item" style="padding:8px 0">${ubin('ubah', 'w-sian', true)}<div class="isi"><b>${d.sekdes ? esc(d.sekdes.nama) : 'Belum ada sekdes'}</b><small>${d.sekdes ? `<span class="titik-on ${d.sekdes.online ? 'on' : ''}"></span>@${esc(d.sekdes.username)} · Sekretaris desa` : 'Tambahkan di Kios & akun'}</small></div></div>
        </div>
        <div class="kaki-desa">
          <button class="tombol utama kecil" data-buka="${i}">${ikon('mata')}Buka</button>
          <button class="tombol kedua kecil" data-ubah="${i}">${ikon('ubah')}Ubah</button>
          <button class="tombol hantu kecil" data-hapus="${i}" title="Hapus">${ikon('hapus')}</button>
        </div></div>`).join('')}</div>`}`;

  el.querySelector('#tambahDesa').addEventListener('click', () => formDesa(null));
  /* Saring kartu desa: Semua / Aktif / Nonaktif (BarisChip di mobile) */
  const saringDesa = (f) => {
    el.querySelectorAll('#chipDesa .chip').forEach((x) => x.classList.toggle('aktif', x.dataset.f === f));
    el.querySelectorAll('.kartu-desa').forEach((k) => { k.hidden = f !== 'semua' && (f === 'aktif') === k.classList.contains('nonaktif'); });
  };
  el.querySelectorAll('#chipDesa .chip').forEach((c) => c.addEventListener('click', () => saringDesa(c.dataset.f)));
  const kacaAktif = el.querySelector('[data-tampil-desa]');
  if (kacaAktif) kacaAktif.addEventListener('click', (e) => { e.preventDefault(); saringDesa(el.querySelector('#chipDesa .chip.aktif')?.dataset.f === 'aktif' ? 'semua' : 'aktif'); });
  el.querySelectorAll('[data-buka]').forEach((b) => b.addEventListener('click', () => {
    const d = daftar[+b.dataset.buka];
    App.desaFilter = String(d.id);
    const sel = document.getElementById('pilihDesa'); if (sel) sel.value = String(d.id);
    Rute.ke('beranda');
  }));
  el.querySelectorAll('[data-ubah]').forEach((b) => b.addEventListener('click', () => formDesa(daftar[+b.dataset.ubah])));
  el.querySelectorAll('[data-aktif]').forEach((c) => c.addEventListener('change', async () => {
    const d = daftar[+c.dataset.aktif];
    if (!c.checked && !await konfirmasi(`Nonaktifkan ${d.nama}?`, 'Akun kades & sekdes desa ini dikeluarkan dan kiosnya dikunci sampai desa diaktifkan lagi.', 'Nonaktifkan', true)) { c.checked = true; return; }
    await aksi(null, () => Api.post('desa/aktif', { id: d.id, aktif: c.checked }), c.checked ? 'Desa diaktifkan' : 'Desa dinonaktifkan').catch(() => {});
    App.tampil();
  }));
  el.querySelectorAll('[data-hapus]').forEach((b) => b.addEventListener('click', async () => {
    const d = daftar[+b.dataset.hapus];
    if (!await konfirmasi(`Hapus ${d.nama}?`, 'Hanya bisa bila desa belum punya data penduduk & surat. Akun dan kios desa ini ikut terhapus.', 'Hapus', true)) return;
    await aksi(null, () => Api.post('desa/hapus', { id: d.id }), 'Desa dihapus').catch(() => {});
    if (App.desaFilter === String(d.id)) App.desaFilter = '';
    App.tampil();
  }));
};

/** Tambah desa baru (beserta akun kades, sekdes, kios) atau ubah data desa */
function formDesa(d) {
  const baru = !d;
  d = d || { id: 0, nama: '', kecamatan: 'Kecamatan Adiluwih', alamat_kantor: '', nama_kades: '', kode_surat: '470', telepon: '', kode: '', kode_pos: '35674', email: '' };
  const bagian = (kunci, ik, w, judul, isi) => `<div class="bagian-form" data-bagian="${kunci}"><div class="judul">${ubin(ik, w, true)}<b>${judul}</b>
    <label class="saklar"><input type="checkbox" data-sertakan="${kunci}" checked><span></span></label></div>${isi}</div>`;
  const dlg = dialog({
    judul: baru ? 'Tambah desa' : `Ubah ${d.nama}`, ik: 'gedung', lebar: baru,
    isi: `<form id="formDesa" autocomplete="off">
      <div class="bagian-form"><div class="judul">${ubin('gedung', 'w-biru', true)}<b>Data desa</b></div>
        <div class="baris-isian"><label class="isian"><span>Nama desa</span><input name="nama" required maxlength="120" value="${esc(d.nama)}" placeholder="Sukamaju"></label>
        <label class="isian"><span>Kecamatan</span><input name="kecamatan" maxlength="120" value="${esc(d.kecamatan || '')}"></label></div>
        <div class="baris-isian"><label class="isian"><span>Nama Kepala Pekon/Desa (dicetak di tanda tangan)</span><input name="nama_kades" maxlength="150" value="${esc(d.nama_kades || '')}"></label>
        <label class="isian"><span>Alamat kantor desa</span><input name="alamat_kantor" maxlength="200" value="${esc(d.alamat_kantor || '')}"></label></div>
        <div class="baris-isian tiga"><label class="isian"><span>Kode desa (opsional)</span><input name="kode" maxlength="20" value="${esc(d.kode || '')}"></label>
        <label class="isian"><span>Kode surat</span><input name="kode_surat" maxlength="20" value="${esc(d.kode_surat || '470')}"></label>
        <label class="isian"><span>Telepon (opsional)</span><input name="telepon" maxlength="30" value="${esc(d.telepon || '')}"></label></div>
        <div class="baris-isian"><label class="isian"><span>Kode pos (kop surat)</span><input name="kode_pos" maxlength="10" inputmode="numeric" value="${esc(d.kode_pos || '')}"></label>
        <label class="isian"><span>Email kantor (opsional)</span><input name="email" type="email" maxlength="120" value="${esc(d.email || '')}"></label></div>
        <p class="sub" style="margin:4px 0 0">Nama ditulis lengkap, mis. <b>Pekon Adiluwih</b>. Kode desa dipakai di nomor surat (400.12.2.1/001/<b>KODE</b>/XII/2026); kosong = PKN.</p>
      </div>
      ${baru ? `<div class="kisi k3" style="gap:14px;align-items:start">
        ${bagian('kades', 'orang', 'w-ungu', 'Akun kepala desa', `
          <label class="isian"><span>Nama</span><input name="kades_nama" maxlength="150"></label>
          <label class="isian"><span>Nama pengguna</span><input name="kades_user" maxlength="60"></label>
          <label class="isian"><span>Kata sandi (min. 6)</span><input name="kades_sandi" type="text" maxlength="60"></label>`)}
        ${bagian('sekdes', 'ubah', 'w-sian', 'Akun sekretaris desa', `
          <label class="isian"><span>Nama</span><input name="sekdes_nama" maxlength="150"></label>
          <label class="isian"><span>Nama pengguna</span><input name="sekdes_user" maxlength="60"></label>
          <label class="isian"><span>Kata sandi (min. 6)</span><input name="sekdes_sandi" type="text" maxlength="60"></label>`)}
        ${bagian('kios', 'tablet', 'w-hijau', 'Kios desa', `
          <label class="isian"><span>Kode kios</span><input name="kios_kode" maxlength="30"></label>
          <label class="isian"><span>Lokasi</span><input name="kios_lokasi" maxlength="150" value="Balai desa"></label>
          <label class="isian"><span>PIN aktivasi (min. 6 angka)</span><input name="kios_pin" inputmode="numeric" maxlength="12"></label>`)}
      </div>` : ''}
    </form>`,
    kaki: `<button class="tombol kedua" data-tutup>Batal</button><button class="tombol utama" data-simpan>${ikon('simpan')}${baru ? 'Simpan desa' : 'Simpan'}</button>`,
  });
  const f = dlg.el.querySelector('#formDesa');
  if (baru) {
    const acak = () => String(Math.floor(100000 + Math.random() * 900000));
    f.kades_sandi.value = 'kades' + acak().slice(0, 3);
    f.sekdes_sandi.value = 'sekdes' + acak().slice(0, 3);
    f.kios_pin.value = acak();
    const isiOtomatis = () => {
      const s = slug(f.nama.value);
      if (!f.kades_user.dataset.ubah) f.kades_user.value = s ? 'kades.' + s : '';
      if (!f.sekdes_user.dataset.ubah) f.sekdes_user.value = s ? 'sekdes.' + s : '';
      if (!f.kios_kode.dataset.ubah) f.kios_kode.value = s ? 'KIOS-' + s.toUpperCase().slice(0, 12) : '';
      if (!f.kades_nama.dataset.ubah && f.nama_kades.value) f.kades_nama.value = f.nama_kades.value;
    };
    f.nama.addEventListener('input', isiOtomatis);
    f.nama_kades.addEventListener('input', isiOtomatis);
    ['kades_user', 'sekdes_user', 'kios_kode', 'kades_nama'].forEach((n) => f[n].addEventListener('input', () => { f[n].dataset.ubah = '1'; }));
    f.querySelectorAll('[data-sertakan]').forEach((c) => c.addEventListener('change', () => c.closest('.bagian-form').classList.toggle('mati', !c.checked)));
  }
  dlg.el.querySelector('[data-simpan]').addEventListener('click', async (e) => {
    if (!f.nama.value.trim()) { toast('Isi nama desa.'); f.nama.focus(); return; }
    const isi = { id: d.id, nama: f.nama.value.trim(), kecamatan: f.kecamatan.value.trim(), nama_kades: f.nama_kades.value.trim(),
      alamat_kantor: f.alamat_kantor.value.trim(), kode: f.kode.value.trim(), kode_surat: f.kode_surat.value.trim(), telepon: f.telepon.value.trim(),
      kode_pos: f.kode_pos.value.trim(), email: f.email.value.trim() };
    const ikut = (k) => baru && f.querySelector(`[data-sertakan="${k}"]`).checked;
    if (ikut('kades')) isi.akun_kades = { nama: f.kades_nama.value.trim() || f.nama_kades.value.trim(), username: f.kades_user.value.trim(), password: f.kades_sandi.value };
    if (ikut('sekdes')) isi.akun_sekdes = { nama: f.sekdes_nama.value.trim(), username: f.sekdes_user.value.trim(), password: f.sekdes_sandi.value };
    if (ikut('kios')) isi.kios = { kode: f.kios_kode.value.trim(), lokasi: f.kios_lokasi.value.trim(), pin: f.kios_pin.value.replace(/\D/g, '') };
    try {
      const h = await aksi(e.currentTarget, () => Api.post('desa/simpan', isi), baru ? 'Desa ditambahkan' : 'Data desa diperbarui');
      dlg.tutup();
      if (baru && (isi.akun_kades || isi.akun_sekdes || isi.kios)) {
        dialog({
          judul: 'Desa siap dipakai', ik: 'cekLingkar', warna: 'w-hijau',
          isi: `<p style="margin-top:0;color:var(--teks-2)">Catat dan serahkan data masuk berikut ke petugas ${esc(isi.nama)}:</p>
            ${isi.akun_kades ? barisInfo('Kepala desa', `${isi.akun_kades.username} / ${isi.akun_kades.password}`) : ''}
            ${isi.akun_sekdes ? barisInfo('Sekretaris desa', `${isi.akun_sekdes.username} / ${isi.akun_sekdes.password}`) : ''}
            ${isi.kios ? barisInfo('Kios (kode / PIN)', `${isi.kios.kode} / ${isi.kios.pin}`) : ''}
            <div class="jarak"></div>${catatan('Data ini tidak ditampilkan lagi. Kata sandi bisa diganti di Kios & akun.', 'kunci', 'w-kuning')}`,
          kaki: '<button class="tombol utama" data-tutup>Selesai</button>',
        });
      }
      await App.muatDesa();
      App.tampil();
      return h;
    } catch { /* pesan sudah tampil */ }
  });
}

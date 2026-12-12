/* ADMISTRA — service worker sederhana agar web bisa dipasang sebagai aplikasi.
   Data (API) TIDAK disimpan; selalu diambil langsung dari server. */
const CACHE = 'admistra-v2';
const ASET = [
  './', 'assets/css/landing.css', 'assets/js/landing.js',
  'assets/img/logo-admistra-192.png', 'assets/img/logo-admistra.png', 'assets/img/favicon.png', 'assets/img/kios-admistra.webp',
  'panel/', 'panel/panel.css', 'panel/inti.js', 'panel/app.js', 'panel/halaman.js', 'panel/pusat.js', 'panel/nfc.js',
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(ASET)).catch(() => {}).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((n) => n !== CACHE).map((n) => caches.delete(n)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  const url = new URL(req.url);
  // Hanya GET dari situs sendiri; API, kios, unduhan & upload selalu lewat jaringan
  if (req.method !== 'GET' || url.origin !== location.origin) return;
  if (/\/(api|kios|unduh|uploads)\//.test(url.pathname)) return;

  // Jaringan dulu (agar selalu versi terbaru), cadangan dari cache saat offline
  e.respondWith(
    fetch(req).then((res) => {
      if (res.ok) { const salin = res.clone(); caches.open(CACHE).then((c) => c.put(req, salin)); }
      return res;
    }).catch(() => caches.match(req).then((r) => r || caches.match('./')))
  );
});

const CACHE_NAME = 'downloader-shell-v1';

const PRECACHE_URLS = [
    '/unduh/manifest.webmanifest',
    '/icons/downloader-192.png',
    '/icons/downloader-512.png',
    '/icons/apple-touch-icon.png',
];

const OFFLINE_PAGE = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
    + '<meta name="viewport" content="width=device-width, initial-scale=1">'
    + '<title>Tanpa koneksi</title></head>'
    + '<body style="font-family: sans-serif; padding: 24px; line-height: 1.5">'
    + '<h1 style="font-size: 20px">Tanpa koneksi</h1>'
    + '<p>Halaman unduh butuh internet untuk mengambil video. Sambungkan kembali lalu coba lagi.</p>'
    + '</body></html>';

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(function (cache) {
                return cache.addAll(PRECACHE_URLS);
            })
            .then(function () {
                return self.skipWaiting();
            })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) {
                return Promise.all(
                    keys
                        .filter(function (key) {
                            return key !== CACHE_NAME;
                        })
                        .map(function (key) {
                            return caches.delete(key);
                        })
                );
            })
            .then(function () {
                return self.clients.claim();
            })
    );
});

self.addEventListener('fetch', function (event) {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    let url;

    try {
        url = new URL(request.url);
    } catch (error) {
        return;
    }

    // Permintaan ke API/CDN pihak ketiga dibiarkan langsung ke jaringan.
    if (url.origin !== self.location.origin) {
        return;
    }

    // Halaman: selalu coba jaringan dulu; kalau offline tampilkan pemberitahuan.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(function () {
                return new Response(OFFLINE_PAGE, {
                    headers: { 'Content-Type': 'text/html; charset=utf-8' },
                });
            })
        );

        return;
    }

    // Aset statis: pakai cache kalau ada, kalau tidak ambil dari jaringan.
    if (PRECACHE_URLS.indexOf(url.pathname) !== -1) {
        event.respondWith(
            caches.match(request).then(function (cached) {
                return cached || fetch(request);
            })
        );
    }
});

/*
 * Service worker SisaGuna.
 * Aturan keamanan: HANYA aset statis publik yang disimpan (CSS, JS, font, ikon).
 * Halaman HTML, respons terautentikasi, token CSRF, foto privat, dan /api tidak pernah masuk cache.
 */
const VERSI = 'sisaguna-v1';
const CACHE_STATIS = `${VERSI}-statis`;
const HALAMAN_OFFLINE = '/offline.html';
const PRA_CACHE = [HALAMAN_OFFLINE, '/icons/icon-192.png', '/favicon.svg'];

// Hanya jalur ini yang boleh disimpan
const BOLEH_CACHE = [/^\/build\/assets\//, /^\/icons\//, /^\/brand\//, /^\/favicon\./];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_STATIS).then((cache) => cache.addAll(PRA_CACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((nama) => Promise.all(nama.filter((n) => !n.startsWith(VERSI)).map((n) => caches.delete(n))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Navigasi halaman: selalu ke jaringan. Offline: tampilkan halaman offline (bukan halaman tersimpan).
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(HALAMAN_OFFLINE)));
        return;
    }

    if (!BOLEH_CACHE.some((pola) => pola.test(url.pathname))) return;

    // Aset statis berhash: cache dulu, perbarui di latar belakang
    event.respondWith(
        caches.open(CACHE_STATIS).then(async (cache) => {
            const tersimpan = await cache.match(request);
            const dariJaringan = fetch(request)
                .then((respons) => {
                    if (respons.ok && respons.type === 'basic') cache.put(request, respons.clone());
                    return respons;
                })
                .catch(() => tersimpan);
            return tersimpan || dariJaringan;
        }),
    );
});

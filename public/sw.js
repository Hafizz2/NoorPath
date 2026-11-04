/*
 * Rihla service worker — makes the app open and work without a connection.
 *
 *  - Pages and API answers: network first (fresh when online), with the last
 *    copy kept on the phone as the fallback when offline or very slow.
 *  - App files (scripts, styles, icons, fonts, images): served from the phone,
 *    refreshed in the background.
 *  - Writes (POST) are never cached here; the page keeps an outbox and resends
 *    them when the connection is back (see partials/noor-app-script).
 *
 * Bump VERSION when the precached app shell changes.
 */
const VERSION = 'v2';
const STATIC_CACHE = 'rihla-static-' + VERSION;
const PAGES_CACHE = 'rihla-pages';   // also filled by noorDownloads (Download for offline)
const API_CACHE = 'rihla-api';

// The app may live in a subfolder (e.g. /YeneMenged/public/ on XAMPP).
const BASE = new URL(self.registration.scope).pathname;
const OFFLINE_URL = BASE + 'offline';
const PRECACHE = [
    OFFLINE_URL,
    BASE + 'vendor/alpine-3.14.9.min.js',
    BASE + 'manifest.webmanifest',
    BASE + 'images/icons/icon-192.png',
];

// Network waits this long before falling back to the copy on the phone.
const NETWORK_TIMEOUT_MS = 4000;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter((n) => n.startsWith('rihla-static-') && n !== STATIC_CACHE).map((n) => caches.delete(n)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    if (url.origin === 'https://fonts.googleapis.com' || url.origin === 'https://fonts.gstatic.com') {
        event.respondWith(staleWhileRevalidate(request, STATIC_CACHE));
        return;
    }
    if (url.origin !== self.location.origin || !url.pathname.startsWith(BASE)) return;

    const path = url.pathname.slice(BASE.length);

    // Admin panel, auth handshakes and Livewire are always live.
    if (/^(admin|livewire|filament|vendor\/livewire|sanctum|auth\/|login|register|logout|api\/v1\/auth\/)/.test(path)) return;

    if (path.startsWith('api/')) {
        event.respondWith(networkFirst(request, API_CACHE));
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(networkFirst(request, PAGES_CACHE).catch(async () => (await caches.match(OFFLINE_URL)) || Response.error()));
        return;
    }

    if (/^(build|vendor|images|storage)\//.test(path) || /\.(css|js|png|jpe?g|webp|svg|gif|woff2?|webmanifest)$/.test(path)) {
        event.respondWith(staleWhileRevalidate(request, STATIC_CACHE));
    }
});

/** Fresh from the network; the saved copy if offline, failing, or slower than NETWORK_TIMEOUT_MS. */
async function networkFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    const network = fetch(request).then((response) => {
        // Only keep real answers: not errors, and not redirects (e.g. to the login page).
        if (response.ok && !response.redirected && response.type === 'basic') {
            cache.put(request, response.clone());
        }
        return response;
    });
    network.catch(() => {}); // a failure is handled below; don't report it as unhandled

    const timeout = new Promise((resolve) => setTimeout(resolve, NETWORK_TIMEOUT_MS));
    try {
        const first = await Promise.race([network, timeout]);
        if (first) return first;
        // Slow network: answer from the phone if we can, and let the fetch finish in the background.
        const cached = await cache.match(request, { ignoreVary: true });
        return cached || await network;
    } catch (e) {
        const cached = await cache.match(request, { ignoreVary: true });
        if (cached) return cached;
        throw e;
    }
}

/** From the phone straight away, updated from the network for next time. */
async function staleWhileRevalidate(request, cacheName) {
    const cache = await caches.open(cacheName);
    // Any cache: pictures saved by "Download for offline" live in rihla-media.
    const cached = await caches.match(request, { ignoreVary: true });
    const network = fetch(request).then((response) => {
        if (response.ok || response.type === 'opaque') cache.put(request, response.clone());
        return response;
    }).catch(() => cached);
    return cached || network;
}

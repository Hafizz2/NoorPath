/*
 * Retired. Until November 2026 the Rihla app lived at the site root and its
 * service worker was this file. The app now lives at /app with its own worker
 * (/app/sw.js). Phones that still have the old worker download this version
 * on their next visit: it removes itself and leaves the saved lessons,
 * pictures and recordings in place for the new worker.
 *
 * Keep this file for a few months, until old installs have been seen again.
 */
self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        // Old copies of the app shell only; lesson caches are shared with /app/sw.js.
        const names = await caches.keys();
        await Promise.all(names.filter((n) => n === 'rihla-static-v5' || /^rihla-static-v[1-4]$/.test(n)).map((n) => caches.delete(n)));
        await self.registration.unregister();
        // Open tabs reload once, so they leave the old worker behind.
        const windows = await self.clients.matchAll({ type: 'window' });
        windows.forEach((w) => w.navigate(w.url).catch(() => {}));
    })());
});

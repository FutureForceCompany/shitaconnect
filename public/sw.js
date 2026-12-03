/*
 * ShitaConnect service worker.
 *
 * Deliberately conservative: this is a private network holding professional
 * data, so pages and API responses are NEVER cached. Only fingerprinted build
 * assets and icons are, which is enough to make the app installable, fast to
 * start, and to show a proper offline screen.
 */
const CACHE = 'shitaconnect-static-v2';
const PRECACHE = [
    '/offline.html',
    '/favicon.svg',
    '/icons/android-chrome-192x192.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Hashed build files and icons never change: cache first.
    if (
        url.pathname.startsWith('/build/assets/') ||
        url.pathname.startsWith('/icons/')
    ) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ??
                    fetch(request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches
                                .open(CACHE)
                                .then((cache) => cache.put(request, copy));
                        }

                        return response;
                    }),
            ),
        );

        return;
    }

    // Page navigations: always the network, offline screen as a fallback.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html')),
        );
    }
});

/*
 * TripMate service worker.
 * A small script the browser runs in the background. It lets the app:
 *  - be installed on the phone / computer,
 *  - load design files (CSS, JS, icons, fonts) quickly from a local cache,
 *  - keep every photo (/images/) after it was seen once, so it also works offline,
 *  - show driver cards that were opened before, even WITHOUT internet,
 *  - show the travel phrases page and the airport arrival guide in Arabic, Turkish and English
 *    WITHOUT internet (saved at install, refreshed every time they are opened online),
 *  - show a friendly "You are offline" page for everything else,
 *  - and NEVER touch /admin pages (private, always from the network).
 *
 * Change CACHE_VERSION whenever you change this file, so phones pick up the new version.
 * (Changing it also empties the cache: driver cards must be opened once again online.)
 */
const CACHE_VERSION = 'tripmate-v12';
const OFFLINE_URL = '/offline';
const FONT_HOSTS = ['fonts.googleapis.com', 'fonts.gstatic.com'];
const MAX_DRIVER_CARDS = 60; // keep the cache small
const PHRASE_PAGES = ['/phrases?lang=ar', '/phrases?lang=tr', '/phrases?lang=en'];
const GUIDE_PAGES = ['/airport/guide?lang=ar', '/airport/guide?lang=tr', '/airport/guide?lang=en'];
// Guides: the list and the three seeded guides, in 3 languages. Saved one by one, so a guide
// removed in the admin (404) does not break the install.
const TOPIC_GUIDES = ['/guides', '/guides/student', '/guides/business', '/guides/visitor'];
const TOPIC_GUIDE_PAGES = TOPIC_GUIDES.flatMap((path) => ['ar', 'tr', 'en'].map((lang) => path + '?lang=' + lang));
const LANGUAGES = ['ar', 'tr', 'en'];

// When installed: save the offline page, the icon, the small 3D effects file and the phrases (3 languages) in advance.
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION)
            .then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png', '/js/fx.js', ...PHRASE_PAGES, ...GUIDE_PAGES])
                .then(() => Promise.all(TOPIC_GUIDE_PAGES.map((page) => cache.add(page).catch(() => null)))))
            .then(() => self.skipWaiting())
    );
});

// When a new version activates: delete old caches.
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    // 1) Google Fonts (another website): cache first, so text looks right offline.
    if (FONT_HOSTS.includes(url.hostname)) {
        event.respondWith(cacheFirst(request));
        return;
    }

    if (url.origin !== self.location.origin) return;

    // Admin pages are private: never cached, never served offline. Let the browser handle them.
    if (url.pathname === '/admin' || url.pathname.startsWith('/admin/')) return;

    // 2) Driver cards: network first (fresh), cache fallback (offline).
    if (request.mode === 'navigate' && url.pathname.startsWith('/driver/')) {
        event.respondWith(driverCard(request));
        return;
    }

    // 3) Travel phrases: network first, then the saved copy (in the device language).
    if (request.mode === 'navigate' && url.pathname === '/phrases') {
        event.respondWith(savedPage(request, url, '/phrases'));
        return;
    }

    // 3b) Airport arrival guide: the same (useful right after landing, maybe without a SIM card).
    if (request.mode === 'navigate' && url.pathname === '/airport/guide') {
        event.respondWith(savedPage(request, url, '/airport/guide'));
        return;
    }

    // 3c) Guides (/guides and /guides/…): the same, so they can be read offline.
    if (request.mode === 'navigate' && (url.pathname === '/guides' || url.pathname.startsWith('/guides/'))) {
        event.respondWith(savedPage(request, url, url.pathname));
        return;
    }

    // 4) Other pages: always the internet; the offline page if it fails.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // 5) CSS, JS, icons and photos: serve from cache, download once if missing.
    //    Photos are NOT saved at install (too big): each one is saved after its first view.
    if (url.pathname.startsWith('/css/') || url.pathname.startsWith('/js/') || url.pathname.startsWith('/icons/')
        || url.pathname.startsWith('/images/')) {
        event.respondWith(cacheFirst(request));
    }
});

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) return cached;

    try {
        const response = await fetch(request);
        if (response.ok || response.type === 'opaque') {
            const cache = await caches.open(CACHE_VERSION);
            cache.put(request, response.clone());
        }
        return response;
    } catch (error) {
        // Offline and this exact version (?v=…) is not saved: use any saved version of the same file,
        // so an offline page never loses its design after app.css changed.
        const older = await caches.match(request, { ignoreSearch: true });
        if (older) return older;
        throw error;
    }
}

async function driverCard(request) {
    const cache = await caches.open(CACHE_VERSION);
    try {
        const response = await fetch(request);
        if (response.ok) {
            await cache.put(request, response.clone());
            trimDriverCards(cache);
        }
        return response;
    } catch (error) {
        const cached = await cache.match(request);
        if (!cached) return caches.match(OFFLINE_URL);

        // Mark the page so it shows "Saved for offline" (see .offline-note in app.css).
        const html = (await cached.text()).replace('<body', '<body data-from-cache="1"');
        return new Response(html, { headers: cached.headers });
    }
}

async function trimDriverCards(cache) {
    const keys = (await cache.keys()).filter((r) => new URL(r.url).pathname.startsWith('/driver/'));
    for (const old of keys.slice(0, Math.max(0, keys.length - MAX_DRIVER_CARDS))) {
        await cache.delete(old);
    }
}

/** Network first; offline: the saved copy of this page (/phrases, /airport/guide, /guides…) in the right language. */
async function savedPage(request, url, path) {
    const cache = await caches.open(CACHE_VERSION);
    try {
        const response = await fetch(request);
        // Keep the plain page (and ?lang=…), not every search result (?q=…).
        if (response.ok && !url.searchParams.has('q')) await cache.put(request, response.clone());
        return response;
    } catch (error) {
        // 1. the same address, if it was opened before;
        // 2. the copy in the language of the URL (?lang=) or of the device;
        // 3. Arabic (the app's default language).
        const asked = url.searchParams.get('lang') || (self.navigator.language || '').slice(0, 2);
        const lang = LANGUAGES.includes(asked) ? asked : 'ar';
        const cached = (await cache.match(request)) || (await cache.match(path + '?lang=' + lang)) || (await cache.match(path + '?lang=ar'));
        if (!cached) return caches.match(OFFLINE_URL);

        const html = (await cached.text()).replace('<body', '<body data-from-cache="1"');
        return new Response(html, { headers: cached.headers });
    }
}

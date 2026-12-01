/* Sanad store service worker: fast repeat visits + graceful offline. Bump VERSION to invalidate caches. */
const VERSION = 'sanad-v2';
const STATIC = `${VERSION}-static`;   // hashed JS/CSS + fonts: immutable
const PAGES = `${VERSION}-pages`;     // last good copy of public pages (offline fallback)
const IMAGES = `${VERSION}-images`;   // product / category images
const KEEP = [STATIC, PAGES, IMAGES];
const MAX_PAGES = 30;
const MAX_IMAGES = 120;

const PRECACHE = ['/offline', '/icons/icon-192.png', '/icons/icon-512.png'];

// Never cached / never touched: dynamic, private or write endpoints
const BYPASS = /^\/(admin|livewire|filament|cart|checkout|order|quick-order|shipping|up|sw\.js)(\/|$)/;
const CACHEABLE_PAGE = /^\/($|shop|offers|contact|about|p\/)/;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter((n) => !KEEP.includes(n)).map((n) => caches.delete(n)));
        if (self.registration.navigationPreload) await self.registration.navigationPreload.enable();
        await self.clients.claim();
    })());
});

async function trim(cacheName, max) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    if (keys.length > max) await Promise.all(keys.slice(0, keys.length - max).map((k) => cache.delete(k)));
}

async function cacheFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(request);
    if (hit) return hit;
    const res = await fetch(request);
    if (res.ok || res.type === 'opaque') cache.put(request, res.clone());
    return res;
}

async function staleWhileRevalidate(request, cacheName, max) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(request);
    const network = fetch(request).then((res) => {
        if (res.ok || res.type === 'opaque') { cache.put(request, res.clone()); if (max) trim(cacheName, max); }
        return res;
    }).catch(() => hit || Response.error());
    return hit || network;
}

async function navigate(event) {
    const url = new URL(event.request.url);
    try {
        const res = (await event.preloadResponse) || (await fetch(event.request));
        if (res.ok && CACHEABLE_PAGE.test(url.pathname) && !url.search.includes('q=')) {
            const cache = await caches.open(PAGES);
            cache.put(event.request, res.clone());
            trim(PAGES, MAX_PAGES);
        }
        return res;
    } catch (_) {
        const cache = await caches.open(PAGES);
        return (await cache.match(event.request)) || (await caches.match('/offline')) || Response.error();
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET' || request.headers.has('range')) return;

    const url = new URL(request.url);

    // Google Fonts: CSS revalidates, font files never change
    if (url.hostname === 'fonts.googleapis.com') return event.respondWith(staleWhileRevalidate(request, STATIC));
    if (url.hostname === 'fonts.gstatic.com') return event.respondWith(cacheFirst(request, STATIC));

    if (url.origin !== self.location.origin || BYPASS.test(url.pathname)) return;
    if (/\.(mp4|webm|md|txt|xml)$/.test(url.pathname) || url.pathname === '/manifest.webmanifest') return;

    if (request.mode === 'navigate') return event.respondWith(navigate(event));

    if (url.pathname.startsWith('/build/')) return event.respondWith(cacheFirst(request, STATIC));
    if (request.destination === 'image' || /^\/(seed|storage|icons|splash|screenshots)\//.test(url.pathname)) {
        return event.respondWith(staleWhileRevalidate(request, IMAGES, MAX_IMAGES));
    }
});

/* Eighteen Apparel ERP — Lightweight PWA Service Worker (Network-First, Safe for Dynamic PHP & CSRF) */
const CACHE_NAME = 'eighteen-pwa-static-v1';
const STATIC_ASSETS = [
  'assets/images/android-chrome-192x192.png',
  'assets/images/android-chrome-512x512.png',
  'assets/images/apple-touch-icon.png',
  'assets/images/site.webmanifest'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS))
      .catch(() => Promise.resolve())
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  // Never intercept non-GET, API, or dynamic PHP HTML navigations so CSRF tokens and live workflow state stay 100% fresh.
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  const isStaticIconOrManifest = /\/assets\/images\/(android-chrome-\d+x\d+\.png|apple-touch-icon\.png|site\.webmanifest)$/.test(url.pathname);
  if (!isStaticIconOrManifest) return;

  event.respondWith(
    caches.match(req).then((cached) => cached || fetch(req))
  );
});

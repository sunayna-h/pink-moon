/* PeriodTracker service worker.
   CSS/JS use network-first so code changes show up immediately when online
   (falling back to cache only when offline). Images/fonts stay cache-first
   for speed. Dynamic PHP pages are never cached. */
const CACHE = "pt-static-v10";
const ASSETS = ["assets/style.css", "assets/app.js", "assets/icon-192.png", "assets/icon-512.png"];

self.addEventListener("install", (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(ASSETS)).catch(() => {}));
  self.skipWaiting();
});

self.addEventListener("activate", (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))));
  self.clients.claim();
});

self.addEventListener("fetch", (e) => {
  if (e.request.method !== "GET") return;
  const url = new URL(e.request.url);
  const isCode  = /\.(css|js)$/.test(url.pathname);
  const isMedia = /\.(png|jpg|jpeg|svg|webp|woff2?)$/.test(url.pathname);

  if (isCode) {
    // network-first: always try to get the latest, cache it, fall back offline
    e.respondWith(
      fetch(e.request).then((res) => {
        const copy = res.clone();
        caches.open(CACHE).then((c) => c.put(e.request, copy));
        return res;
      }).catch(() => caches.match(e.request))
    );
  } else if (isMedia) {
    // cache-first: media rarely changes
    e.respondWith(
      caches.match(e.request).then((r) => r || fetch(e.request).then((res) => {
        const copy = res.clone();
        caches.open(CACHE).then((c) => c.put(e.request, copy));
        return res;
      }).catch(() => r))
    );
  }
});

const CACHE_NAME = 'flotify-v3';

// Solo se precachean los recursos estáticos de la PWA (nunca páginas con sesión/CSRF)
const PRECACHE = [
  '/images/flotify-144x144.png',
  '/images/flotify-192x192.webp',
  '/images/flotify-256x256.webp',
  '/images/flotify-512x512.png'
];

self.addEventListener('install', function (event) {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then(function (cache) {
      return cache.addAll(PRECACHE);
    })
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys()
      .then(function (keys) {
        // Borra cachés de versiones anteriores (flotify-v2, cache-v1, etc.)
        return Promise.all(
          keys.filter(function (k) { return k !== CACHE_NAME; })
              .map(function (k) { return caches.delete(k); })
        );
      })
      .then(function () { return self.clients.claim(); })
  );
});

// Red primero: siempre se sirve lo más nuevo; la caché es solo respaldo sin conexión.
self.addEventListener('fetch', function (event) {
  if (event.request.method !== 'GET') {
    return;
  }
  event.respondWith(
    fetch(event.request).catch(function () {
      return caches.match(event.request);
    })
  );
});

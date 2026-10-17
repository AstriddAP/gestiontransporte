const CACHE_NAME = 'flotify-v4';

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
        // Borra cachés de versiones anteriores (flotify-v2, flotify-v3, etc.)
        return Promise.all(
          keys.filter(function (k) { return k !== CACHE_NAME; })
              .map(function (k) { return caches.delete(k); })
        );
      })
      .then(function () { return self.clients.claim(); })
  );
});

// Red primero: siempre se sirve lo más nuevo; con respuesta de respaldo si falla la red
self.addEventListener('fetch', function (event) {
  if (event.request.method !== 'GET') {
    return;
  }
  event.respondWith(
    fetch(event.request)
      .then(function (response) {
        return response;
      })
      .catch(function () {
        return caches.match(event.request).then(function (cachedResponse) {
          if (cachedResponse) {
            return cachedResponse;
          }
          // Salvavidas: Nunca devolver undefined para evitar ERR_FAILED
          return new Response('Error de red o conexión inestable. Por favor, recarga la página.', {
            status: 503,
            statusText: 'Service Unavailable',
            headers: new Headers({ 'Content-Type': 'text/plain; charset=utf-8' })
          });
        });
      })
  );
});

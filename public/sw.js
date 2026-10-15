self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open('cache-v1').then(function(cache) {
      return cache.addAll([
        '/login',
        '/manifest.json',
        '/images/flotify-144x144.png',
        '/images/flotify-192x192.webp',
        '/images/flotify-256x256.webp',
        '/images/flotify-512x512.png'
      ]);
    })
  );
});

self.addEventListener('fetch', function(event) {
  event.respondWith(
    caches.match(event.request).then(function(response) {
      return response || fetch(event.request);
    })
  );
});

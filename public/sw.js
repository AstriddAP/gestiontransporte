const CACHE_NAME = 'flotify-v5';

// Recursos estáticos básicos de la PWA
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
        return Promise.all(
          keys.filter(function (k) { return k !== CACHE_NAME; })
              .map(function (k) { return caches.delete(k); })
        );
      })
      .then(function () { return self.clients.claim(); })
  );
});

// Función auxiliar para reintentar la petición una vez si hay un microcorte de red
function fetchWithRetry(request, delayMs) {
  return fetch(request).catch(function (error) {
    return new Promise(function (resolve) {
      setTimeout(resolve, delayMs);
    }).then(function () {
      return fetch(request);
    });
  });
}

// Pantalla de respaldo con diseño elegante y botón de reintento
const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Flotify - Conexión Inestable</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #0f172a;
      color: #f8fafc;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      text-align: center;
      box-sizing: border-box;
    }
    .card {
      background: #1e293b;
      padding: 32px 24px;
      border-radius: 16px;
      max-width: 380px;
      margin: 20px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.5);
      border: 1px solid #334155;
    }
    .icon {
      font-size: 48px;
      margin-bottom: 16px;
    }
    h1 {
      font-size: 20px;
      font-weight: 700;
      margin: 0 0 10px 0;
      color: #38bdf8;
    }
    p {
      font-size: 14px;
      color: #94a3b8;
      line-height: 1.5;
      margin: 0 0 24px 0;
    }
    button {
      background: #0284c7;
      color: white;
      border: none;
      padding: 12px 28px;
      font-size: 15px;
      font-weight: 600;
      border-radius: 10px;
      cursor: pointer;
      width: 100%;
      box-shadow: 0 4px 12px rgba(2, 132, 199, 0.4);
      transition: background 0.2s;
    }
    button:active {
      background: #0369a1;
      transform: scale(0.98);
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="icon">📶</div>
    <h1>Conexión inestable o microcorte</h1>
    <p>Hubo una pequeña interrupción en la señal de internet. Pulsa el botón abajo para volver a conectar.</p>
    <button onclick="window.location.reload()">Reintentar conexión</button>
  </div>
</body>
</html>`;

self.addEventListener('fetch', function (event) {
  if (event.request.method !== 'GET') {
    return;
  }

  event.respondWith(
    // Intenta ir a la red, y si falla por microcorte, espera 450ms y reintenta automáticamente
    fetchWithRetry(event.request, 450)
      .catch(function () {
        return caches.match(event.request).then(function (cachedResponse) {
          if (cachedResponse) {
            return cachedResponse;
          }

          // Si es navegación de página, devuelve una pantalla bonita con botón
          if (event.request.mode === 'navigate') {
            return new Response(OFFLINE_HTML, {
              status: 503,
              statusText: 'Service Unavailable',
              headers: new Headers({ 'Content-Type': 'text/html; charset=utf-8' })
            });
          }

          // Para otros recursos (imágenes, scripts), respuesta limpia
          return new Response('', { status: 503, statusText: 'Service Unavailable' });
        });
      })
  );
});

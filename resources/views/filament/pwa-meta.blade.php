<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#000000">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/flotify-192x192.png">
<script>
    // Se registra lo antes posible para no perder el evento del navegador
    window.__pwaBip = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        window.__pwaBip = e;
        console.log('[PWA] beforeinstallprompt DISPARADO: el navegador considera la app instalable');
    });
    window.addEventListener('appinstalled', function () {
        console.log('[PWA] appinstalled');
    });
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js')
                .then(function (reg) { console.log('[PWA] SW registrado, scope:', reg.scope); })
                .catch(function (err) { console.error('[PWA] ERROR registrando SW:', err); });
            setTimeout(function () {
                console.log('[PWA] 6s después de cargar -> beforeinstallprompt recibido:', !!window.__pwaBip,
                    '| modo standalone:', window.matchMedia('(display-mode: standalone)').matches);
                if (navigator.getInstalledRelatedApps) {
                    navigator.getInstalledRelatedApps().then(function (a) { console.log('[PWA] apps relacionadas ya instaladas:', a); });
                }
            }, 6000);
        });
    }
</script>

<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#06b6d4">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/icon-192.png">

<!-- Service Worker Registration -->
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(err => {
                console.log('SW registration note: ', err);
            });
        });
    }
</script>

<!-- Bundle exacto y verificado de pwa-install (idéntico al de Atenea V7) -->
<script src="/js/pwa-install.bundle.js"></script>

<pwa-install
    id="flotify-pwa-install"
    manifest-url="/manifest.json"
    name="Flotify Transporte"
    description="Flotify Transporte"
    install-description="Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo"
    icon="/images/icon-192.png">
</pwa-install>

<script>
    window.addEventListener('DOMContentLoaded', () => {
        const pwaEl = document.getElementById('flotify-pwa-install');
        if (pwaEl) {
            sessionStorage.removeItem('pwa-hide-install');
            if (!window.matchMedia('(display-mode: standalone)').matches) {
                setTimeout(() => {
                    if (typeof pwaEl.showDialog === 'function') {
                        pwaEl.showDialog(true);
                    }
                }, 300);
            }
        }
    });

    window.addEventListener('beforeinstallprompt', (e) => {
        console.log('[PWA] beforeinstallprompt recibido');
        const pwaEl = document.getElementById('flotify-pwa-install');
        if (pwaEl) {
            pwaEl.externalPromptEvent = e;
            if (typeof pwaEl.showDialog === 'function') {
                pwaEl.showDialog(true);
            }
        }
    });
</script>
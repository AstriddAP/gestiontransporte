<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#06b6d4">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/logo_blanco.png">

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

<!-- Componente oficial PWA Install -->
<script type="module" src="https://cdn.jsdelivr.net/npm/@khmyznikov/pwa-install/+esm"></script>

<pwa-install
    id="flotify-pwa-install"
    manifest-url="/manifest.json"
    name="Flotify Transporte"
    description="Flotify Transporte"
    install-description="Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo"
    icon="/images/logo_blanco.png">
</pwa-install>

<script>
    // Forzar apertura del componente tal como hace Atenea
    window.addEventListener('DOMContentLoaded', () => {
        const pwaEl = document.getElementById('flotify-pwa-install');
        if (pwaEl) {
            // Asegurar que no esté silenciado en session
            sessionStorage.removeItem('pwa-hide-install');
            // Forzar mostrar diálogo si no está en modo standalone
            if (!window.matchMedia('(display-mode: standalone)').matches) {
                setTimeout(() => {
                    if (typeof pwaEl.showDialog === 'function') {
                        pwaEl.showDialog(true);
                    }
                }, 600);
            }
        }
    });

    window.addEventListener('beforeinstallprompt', (e) => {
        const pwaEl = document.getElementById('flotify-pwa-install');
        if (pwaEl && typeof pwaEl.showDialog === 'function') {
            pwaEl.externalPromptEvent = e;
            pwaEl.showDialog(true);
        }
    });
</script>
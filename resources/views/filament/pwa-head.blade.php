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
<!-- Compatible 100% con Brave, Chrome, Edge, Safari iOS y Android sin bloqueos -->
<script type="module" src="https://cdn.jsdelivr.net/npm/@khmyznikov/pwa-install/+esm"></script>

<pwa-install
    id="flotify-pwa-install"
    manifest-url="/manifest.json"
    name="Flotify Transporte"
    description="Flotify Transporte"
    install-description="Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo"
    icon="/images/logo_blanco.png">
</pwa-install>
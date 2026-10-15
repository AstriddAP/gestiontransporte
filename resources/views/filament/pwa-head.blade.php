<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#000000">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/flotify-192x192.webp">

<!-- Service Worker Registration -->
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('/sw.js').catch(function(err) {
                console.log('SW registration note: ', err);
            });
        });
    }
</script>

<div id="pwa-install"></div>

<!-- React 18, Babel y bundle idéntico a Atenea -->
<script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
<script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
<script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
<script src="/js/pwa-install.bundle.js"></script>

<script type="text/babel">
    var descriptionMetadata = "Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo";
    var titleMetadata = "Flotify Transporte";
    var nombreEmpresa = "Flotify Transporte";
    var logoEmpresa = "/images/flotify-192x192.webp";
    
    // Limpiar sessionStorage como en Atenea
    window.sessionStorage.removeItem("pwa-hide-install");

    const domNode = document.getElementById("pwa-install");
    const root = ReactDOM.createRoot(domNode);
    root.render(
        <pwa-install
            manifest-url="/manifest.json"
            install-description={descriptionMetadata}
            name={nombreEmpresa}
            description={titleMetadata}
            icon={logoEmpresa}
        />
    );

    // Asegurar visibilidad y estado interactivo
    setTimeout(() => {
        const el = domNode.querySelector("pwa-install");
        if (el && typeof el.showDialog === 'function') {
            el.showDialog(true);
        }
    }, 400);
</script>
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

    window.sessionStorage.removeItem("pwa-hide-install");

    const domNode = document.getElementById("pwa-install");
    const root = ReactDOM.createRoot(domNode);
    // Sin showDialog() forzado: la tarjeta solo aparece cuando el navegador
    // realmente permite instalar (igual que en Atenea). Así el botón nunca miente.
    root.render(
        <pwa-install
            manifest-url="/manifest.json"
            install-description={descriptionMetadata}
            name={nombreEmpresa}
            description={titleMetadata}
            icon={logoEmpresa}
            externalPromptEvent={window.__pwaBip}
        />
    );
</script>
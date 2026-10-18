<script src="/js/pwa-install.bundle.js"></script>

<pwa-install
    id="pwa-install-element"
    manifest-url="/manifest.json"
    name="Flotify Transporte"
    description="Flotify Transporte"
    install-description="Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo"
    icon="/images/flotify-192x192.webp">
</pwa-install>

<script>
    window.sessionStorage.removeItem("pwa-hide-install");
    const pwaEl = document.getElementById("pwa-install-element");
    if (pwaEl && window.__pwaBip) {
        pwaEl.externalPromptEvent = window.__pwaBip;
    }
</script>
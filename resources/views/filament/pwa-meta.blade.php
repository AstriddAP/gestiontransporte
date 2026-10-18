<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#000000">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/flotify-192x192.png">
<script>
    // Se captura lo antes posible para no perder el evento del navegador
    window.__pwaBip = null;
    window.addEventListener('beforeinstallprompt', function(e) {
        window.__pwaBip = e;
        var pwaEl = document.getElementById("pwa-install-element");
        if (pwaEl) {
            pwaEl.externalPromptEvent = e;
        }
    });
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('/sw.js').catch(function() {});
        });
    }
</script>
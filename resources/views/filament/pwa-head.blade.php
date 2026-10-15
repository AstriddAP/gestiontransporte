<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#06b6d4">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/icon-192.png">

<!-- Service Worker Registration con logs completos -->
<script>
    console.log('[PWA-DEBUG] Inicializando pwa-head...');
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => {
                    console.log('[PWA-DEBUG] Service Worker REGISTRADO con éxito en scope:', reg.scope);
                    if (reg.installing) console.log('[PWA-DEBUG] SW estado: instalando');
                    else if (reg.waiting) console.log('[PWA-DEBUG] SW estado: en espera');
                    else if (reg.active) console.log('[PWA-DEBUG] SW estado: ACTIVO');
                    
                    reg.addEventListener('updatefound', () => {
                        console.log('[PWA-DEBUG] SW detectó nueva versión.');
                    });
                })
                .catch(err => {
                    console.error('[PWA-DEBUG] ERROR registrando Service Worker:', err);
                });
        });
    } else {
        console.warn('[PWA-DEBUG] El navegador NO soporta Service Worker');
    }
</script>

<!-- Componente oficial PWA Install (el mismo que usa Atenea V7) -->
<script type="module" src="https://cdn.jsdelivr.net/npm/@khmyznikov/pwa-install/+esm"></script>

<pwa-install
    id="flotify-pwa-install"
    manifest-url="/manifest.json"
    name="Flotify Transporte"
    description="Flotify Transporte"
    install-description="Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo"
    icon="/images/icon-192.png">
</pwa-install>

<script>
    // Diagnóstico exhaustivo
    window.addEventListener('DOMContentLoaded', () => {
        console.log('[PWA-DEBUG] DOMContentLoaded. Verificando entorno...');
        console.log('[PWA-DEBUG] Standalone matchMedia:', window.matchMedia('(display-mode: standalone)').matches);
        console.log('[PWA-DEBUG] navigator.standalone:', window.navigator.standalone);

        // Validar si el manifest es accesible y parseable
        fetch('/manifest.json')
            .then(res => res.json())
            .then(data => {
                console.log('[PWA-DEBUG] manifest.json cargado OK:', data);
            })
            .catch(err => {
                console.error('[PWA-DEBUG] ERROR cargando manifest.json:', err);
            });

        const pwaEl = document.getElementById('flotify-pwa-install');
        console.log('[PWA-DEBUG] Elemento <pwa-install> encontrado:', !!pwaEl);
        if (pwaEl) {
            sessionStorage.removeItem('pwa-hide-install');
            
            pwaEl.addEventListener('pwa-install-available', (e) => {
                console.log('[PWA-DEBUG] Evento recibido: pwa-install-available', e);
            });
            pwaEl.addEventListener('pwa-install-how-to', (e) => {
                console.log('[PWA-DEBUG] Evento recibido: pwa-install-how-to', e);
            });
            pwaEl.addEventListener('pwa-user-choice-result-event', (e) => {
                console.log('[PWA-DEBUG] Evento recibido: pwa-user-choice-result-event', e.detail);
            });

            setTimeout(() => {
                console.log('[PWA-DEBUG] Ejecutando showDialog(true) forzado...');
                if (typeof pwaEl.showDialog === 'function') {
                    pwaEl.showDialog(true);
                    console.log('[PWA-DEBUG] showDialog ejecutado con éxito.');
                } else {
                    console.warn('[PWA-DEBUG] showDialog aún no es función (esperando que cargue el módulo jsdelivr).');
                }
            }, 800);
        }
    });

    window.addEventListener('beforeinstallprompt', (e) => {
        console.log('[PWA-DEBUG] ¡¡¡EVENTO beforeinstallprompt DISPARADO POR EL NAVEGADOR!!!', e);
        const pwaEl = document.getElementById('flotify-pwa-install');
        if (pwaEl) {
            pwaEl.externalPromptEvent = e;
            if (typeof pwaEl.showDialog === 'function') {
                pwaEl.showDialog(true);
            }
        }
    });

    window.addEventListener('appinstalled', (e) => {
        console.log('[PWA-DEBUG] App instalada con éxito por el usuario.', e);
    });
</script>
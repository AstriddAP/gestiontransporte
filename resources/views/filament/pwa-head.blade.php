<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#06b6d4">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/logo_blanco.webp">

<!-- Banner emergente de Instalación PWA idéntico al solicitado -->
<div id="pwa-install-banner" class="fixed top-4 right-4 z-[9999] hidden max-w-sm w-full bg-slate-900 text-white rounded-xl shadow-2xl border border-cyan-500/30 p-4 transition-all duration-300">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <img src="/images/logo_blanco.webp" alt="Logo" class="w-10 h-10 object-contain rounded-lg bg-slate-800 p-1">
            <div>
                <h4 class="font-bold text-sm text-cyan-400">Flotify Transporte</h4>
                <p class="text-xs text-slate-300">Mejora tu experiencia. Instala nuestra app o crea un acceso directo en tu pantalla.</p>
            </div>
        </div>
        <button id="pwa-close-btn" class="text-slate-400 hover:text-white text-xs p-1" onclick="dismissPwaBanner()">✕</button>
    </div>
    <div class="mt-3 flex justify-end">
        <button id="pwa-install-btn" class="bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-semibold px-4 py-1.5 rounded-lg text-xs shadow-md uppercase tracking-wider transition-all">
            INSTALAR
        </button>
    </div>
</div>

<script>
    let deferredPrompt = null;

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(err => {
                console.log('SW registration failed: ', err);
            });
        });
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        // Mostrar el banner de instalación si no fue cerrado previamente
        if (!localStorage.getItem('pwa_banner_dismissed')) {
            const banner = document.getElementById('pwa-install-banner');
            if (banner) {
                banner.classList.remove('hidden');
            }
        }
    });

    document.getElementById('pwa-install-btn')?.addEventListener('click', async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            deferredPrompt = null;
            dismissPwaBanner();
        } else {
            // Instrucción amigable si el navegador no soporta el prompt automático directo (ej. iOS Safari)
            alert('Para instalar en iPhone: presiona el botón Compartir de Safari y selecciona "Agregar a pantalla de inicio".');
        }
    });

    function dismissPwaBanner() {
        const banner = document.getElementById('pwa-install-banner');
        if (banner) {
            banner.classList.add('hidden');
        }
        localStorage.setItem('pwa_banner_dismissed', 'true');
    }
</script>

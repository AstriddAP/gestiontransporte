<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#06b6d4">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/logo_blanco.webp">

<!-- Tarjeta PWA: Lado derecho superior con margen equilibrado en pantalla grande (desktop), e inferior en móvil -->
<div id="pwa-install-banner" class="fixed bottom-3 inset-x-3 md:bottom-auto md:top-8 md:right-8 md:inset-x-auto z-[9999] hidden max-w-sm w-full transition-all duration-300">
    <div class="bg-[#18181b]/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700/60 p-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="/images/logo_blanco.webp" alt="Flotify" class="w-10 h-10 object-contain rounded-xl bg-slate-900 border border-slate-700/50 p-1 flex-shrink-0">
                <div>
                    <h4 class="font-bold text-sm text-slate-100">Flotify Transporte</h4>
                    <p class="text-xs text-slate-400">gestiontransporte.com</p>
                </div>
            </div>
            <button id="pwa-close-btn" class="text-slate-400 hover:text-white p-1 text-sm leading-none" onclick="dismissPwaBanner()">✕</button>
        </div>
        <p class="text-xs text-slate-300 mt-2.5 leading-relaxed">
            Mejora tu experiencia. Instala nuestra app o crea un acceso directo en tu pantalla.
        </p>
        <div class="mt-3.5 flex justify-end">
            <button id="pwa-install-btn" class="bg-[#38bdf8] hover:bg-[#0284c7] text-slate-950 font-bold px-5 py-2 rounded-xl text-xs tracking-wider uppercase shadow-md transition-all">
                INSTALAR
            </button>
        </div>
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

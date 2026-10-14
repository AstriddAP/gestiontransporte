<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#06b6d4">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Flotify">
<link rel="apple-touch-icon" href="/images/logo_blanco.webp">

<!-- Tarjeta PWA: Lado derecho superior con margen garantizado mediante estilos directos -->
<style>
    .pwa-container-box {
        position: fixed !important;
        z-index: 99999 !important;
        max-width: 380px !important;
        width: calc(100% - 32px) !important;
        top: 28px !important;
        right: 28px !important;
        left: auto !important;
        bottom: auto !important;
    }

    @media (max-width: 640px) {
        .pwa-container-box {
            top: auto !important;
            bottom: 12px !important;
            left: 12px !important;
            right: 12px !important;
            width: auto !important;
            max-width: none !important;
        }
        .pwa-desktop-extra {
            display: none !important;
        }
        .pwa-close-btn-desktop {
            display: none !important;
        }
        .pwa-mobile-install-btn {
            display: block !important;
        }
    }
    @media (min-width: 641px) {
        .pwa-mobile-install-btn {
            display: none !important;
        }
    }
</style>
<div id="pwa-install-banner" class="pwa-container-box hidden transition-all duration-300">
    <div style="background-color: #18191c; border-radius: 14px; box-shadow: 0 20px 30px rgba(0, 0, 0, 0.7); padding: 14px 16px; color: white; border: 1px solid rgba(255, 255, 255, 0.08); font-family: inherit;">
        <!-- Fila Principal: LOGO | [FLOTIFY TRANSPORTE (CORREO/WEB)] | INSTALAR (en móvil) | X (en PC) -->
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1;">
                <img src="/images/logo_blanco.webp" alt="Flotify" style="width: 44px; height: 44px; object-fit: contain; border-radius: 10px; flex-shrink: 0;">
                <div style="min-width: 0;">
                    <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Flotify Transporte</h4>
                    <p style="margin: 2px 0 0 0; font-size: 12px; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">flotify.nexa-apps.dev</p>
                </div>
            </div>

            <!-- Botón INSTALAR en Móvil (en la misma fila, sin X) -->
            <button id="pwa-install-btn-mobile" class="pwa-mobile-install-btn" style="background-color: #93c5fd; color: #0f172a; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; padding: 9px 18px; cursor: pointer; letter-spacing: 0.5px; flex-shrink: 0;" onclick="handlePwaInstall()">
                INSTALAR
            </button>

            <!-- Botón X (solo se ve en Desktop) -->
            <button id="pwa-close-btn" class="pwa-close-btn-desktop" style="background: none; border: none; color: #94a3b8; font-size: 16px; cursor: pointer; padding: 2px; line-height: 1;" onclick="dismissPwaBanner()">✕</button>
        </div>

        <!-- Bloque extra (solo se ve en Desktop) -->
        <div class="pwa-desktop-extra">
            <!-- Subtítulo superior -->
            <div style="margin-top: 14px; font-size: 13px; color: #f1f5f9; font-weight: 500;">
                Flotify Transporte
            </div>

            <!-- Línea separadora sutil -->
            <div style="height: 1px; background-color: rgba(255, 255, 255, 0.08); margin: 10px 0;"></div>

            <!-- Texto descriptivo idéntico al de Atenea -->
            <p style="margin: 0; font-size: 13px; line-height: 1.45; color: #cbd5e1;">
                Flotify Transporte » Mejora tu experiencia con Flotify. Instala nuestra app o crea un acceso directo
            </p>

            <!-- Botón INSTALAR idéntico en Desktop -->
            <div style="margin-top: 16px; display: flex; justify-content: flex-end;">
                <button id="pwa-install-btn" style="background-color: #93c5fd; color: #0f172a; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; padding: 8px 24px; cursor: pointer; letter-spacing: 0.5px; transition: background-color 0.2s;" onclick="handlePwaInstall()">
                    INSTALAR
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let deferredPrompt = null;

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(err => {
                console.log('SW registration note: ', err);
            });
        });
    }

    function showBannerIfEligible() {
        // Si ya está abierta en modo app standalone instalada, no molestar
        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            return;
        }

        if (!localStorage.getItem('pwa_banner_dismissed')) {
            const banner = document.getElementById('pwa-install-banner');
            if (banner) {
                banner.classList.remove('hidden');
            }
        }
    }

    // 1. Escuchar evento nativo de instalación (Android Chrome, Edge, etc.)
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        showBannerIfEligible();
    });

    // 2. En dispositivos/navegadores donde beforeinstallprompt no dispara de inmediato (ej. iOS Safari, escritorio)
    window.addEventListener('DOMContentLoaded', () => {
        setTimeout(showBannerIfEligible, 600);
    });

    // Función global detonada directamente por el clic
    window.handlePwaInstall = async function() {
        console.log('[PWA] Click en INSTALAR detectado. deferredPrompt:', deferredPrompt);
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const choice = await deferredPrompt.userChoice;
            console.log('[PWA] Elección del usuario:', choice);
            deferredPrompt = null;
            dismissPwaBanner();
        } else {
            console.warn('[PWA] deferredPrompt es null. Mostrando indicación al usuario.');
            // Detectar iOS o Brave / Desktop
            const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            if (isIOS) {
                alert('Para instalar en iPhone/iPad:\n1. Toca el botón "Compartir" (ícono con flecha arriba)\n2. Selecciona "Agregar al inicio"');
            } else {
                // En Brave / Chrome de escritorio
                alert('Para instalar:\nEn la barra de direcciones de tu navegador (arriba a la derecha), haz clic en el ícono de instalación de aplicación o en los 3 puntos (⋮) > "Instalar Flotify".');
            }
        }
    };

    document.getElementById('pwa-install-btn')?.addEventListener('click', window.handlePwaInstall);
    document.getElementById('pwa-install-btn-mobile')?.addEventListener('click', window.handlePwaInstall);

    function dismissPwaBanner() {
        const banner = document.getElementById('pwa-install-banner');
        if (banner) {
            banner.classList.add('hidden');
        }
        localStorage.setItem('pwa_banner_dismissed', 'true');
    }
</script>
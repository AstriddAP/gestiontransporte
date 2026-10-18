@php
$status = $exception ? $exception->getStatusCode() : 500;

$errorData = [
400 => [
'badge' => 'Solicitud Inválida 400',
'title' => 'Petición Incorrecta',
'desc' => 'La solicitud enviada no pudo ser interpretada por el servidor.',
'theme' => 'sky',
'icon' => '
<circle cx="12" cy="12" r="10" />
<line x1="12" y1="8" x2="12" y2="12" />
<line x1="12" y1="16" x2="12.01" y2="16" />',
'action' => 'panel'
],
401 => [
'badge' => 'No Autorizado 401',
'title' => 'Inicio de Sesión Requerido',
'desc' => 'Debes identificarte con tu usuario y contraseña para acceder a este módulo.',
'theme' => 'sky',
'icon' => '
<circle cx="12" cy="7" r="4" />
<path d="M5 21v-2a7 7 0 0 1 14 0v2" />',
'action' => 'login'
],
403 => [
'badge' => 'Acceso Denegado 403',
'title' => 'Acceso Restringido',
'desc' => $exception?->getMessage() ?: 'No cuentas con los permisos necesarios para consultar esta información o ticket de balanza.',
'theme' => 'amber',
'icon' => '
<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
<rect x="9" y="11" width="6" height="5" rx="1" />
<path d="M10 11V9a2 2 0 0 1 4 0v2" />',
'action' => 'panel'
],
404 => [
'badge' => 'No Encontrado 404',
'title' => 'Página No Encontrada',
'desc' => 'La dirección o recurso que intentas abrir no existe o ha sido movido. Puedes volver al panel de Flotify.',
'theme' => 'sky',
'icon' => '
<circle cx="11" cy="11" r="8" />
<line x1="21" y1="21" x2="16.65" y2="16.65" />
<line x1="8" y1="11" x2="14" y2="11" />',
'action' => 'panel'
],
419 => [
'badge' => 'Sesión Expirada 419',
'title' => 'Token de Seguridad Vencido',
'desc' => 'Por seguridad, el token de tu sesión expiró por inactividad. Pulsa el botón para recargar la página.',
'theme' => 'sky',
'icon' => '
<circle cx="12" cy="12" r="10" />
<polyline points="12 6 12 12 16 14" />',
'action' => 'reload'
],
429 => [
'badge' => 'Límite Superado 429',
'title' => 'Demasiadas Solicitudes',
'desc' => 'Has realizado demasiados intentos en poco tiempo. Por seguridad, espera unos instantes antes de reintentar.',
'theme' => 'rose',
'icon' => '
<circle cx="12" cy="12" r="10" />
<line x1="12" y1="8" x2="12" y2="12" />
<line x1="12" y1="16" x2="12.01" y2="16" />',
'action' => 'reload'
],
500 => [
'badge' => 'Error del Sistema 500',
'title' => 'Inconveniente en el Servidor',
'desc' => 'Ocurrió un error inesperado al procesar la operación. El equipo técnico ha sido notificado.',
'theme' => 'red',
'icon' => '
<rect x="2" y="2" width="20" height="8" rx="2" />
<rect x="2" y="14" width="20" height="8" rx="2" />
<line x1="6" y1="6" x2="6.01" y2="6" />
<line x1="6" y1="18" x2="6.01" y2="18" />',
'action' => 'panel'
],
503 => [
'badge' => 'Mantenimiento 503',
'title' => 'Servicio en Mantenimiento',
'desc' => 'Estamos realizando mejoras en la plataforma de transporte. El servicio se reanudará en breves minutos.',
'theme' => 'sky',
'icon' => '
<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />',
'action' => 'reload'
],
];

$current = $errorData[$status] ?? [
'badge' => 'Estado ' . $status,
'title' => 'Error en la Solicitud',
'desc' => $exception?->getMessage() ?: 'No se pudo completar la operación solicitada.',
'theme' => 'sky',
'icon' => '
<circle cx="12" cy="12" r="10" />
<line x1="12" y1="8" x2="12" y2="12" />
<line x1="12" y1="16" x2="12.01" y2="16" />',
'action' => 'panel'
];
@endphp
<!DOCTYPE html>
<html lang="es" class="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $current['title'] }} - Flotify</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo_blanco.webp') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: #0b1329;
            color: #f1f5f9;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-image:
                radial-gradient(at 0% 0%, rgba(6, 182, 212, 0.12) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(14, 165, 233, 0.08) 0px, transparent 50%);
        }

        .container {
            max-width: 490px;
            width: 100%;
            text-align: center;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 28px;
            text-decoration: none;
            transition: transform 0.2s ease;
        }

        .brand:hover {
            transform: scale(1.02);
        }

        .brand img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .brand span {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.025em;
            color: #ffffff;
        }

        .card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(51, 65, 85, 0.6);
            border-radius: 24px;
            padding: 40px 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
        }

        .icon-badge {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px auto;
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(56, 189, 248, 0.25);
            box-shadow: 0 0 30px rgba(6, 182, 212, 0.15);
        }

        .icon-badge svg {
            width: 36px;
            height: 36px;
            stroke-width: 1.75;
        }

        .code-badge {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            padding: 4px 14px;
            border-radius: 9999px;
            margin-bottom: 14px;
        }

        /* Variaciones de tema basadas en clases CSS puras */
        .theme-sky .icon-badge {
            border-color: rgba(56, 189, 248, 0.3);
            box-shadow: 0 0 30px rgba(6, 182, 212, 0.2);
        }

        .theme-sky .icon-badge svg {
            stroke: #38bdf8;
        }

        .theme-sky .code-badge {
            color: #38bdf8;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.25);
        }

        .theme-amber .icon-badge {
            border-color: rgba(245, 158, 11, 0.3);
            box-shadow: 0 0 30px rgba(245, 158, 11, 0.2);
        }

        .theme-amber .icon-badge svg {
            stroke: #f59e0b;
        }

        .theme-amber .code-badge {
            color: #f59e0b;
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);
        }

        .theme-rose .icon-badge {
            border-color: rgba(244, 63, 94, 0.3);
            box-shadow: 0 0 30px rgba(244, 63, 94, 0.2);
        }

        .theme-rose .icon-badge svg {
            stroke: #f43f5e;
        }

        .theme-rose .code-badge {
            color: #f43f5e;
            background: rgba(244, 63, 94, 0.1);
            border: 1px solid rgba(244, 63, 94, 0.25);
        }

        .theme-red .icon-badge {
            border-color: rgba(239, 68, 68, 0.3);
            box-shadow: 0 0 30px rgba(239, 68, 68, 0.2);
        }

        .theme-red .icon-badge svg {
            stroke: #ef4444;
        }

        .theme-red .code-badge {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        h1 {
            font-size: 23px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 12px;
            letter-spacing: -0.02em;
        }

        p {
            font-size: 14.5px;
            line-height: 1.6;
            color: #94a3b8;
            margin-bottom: 32px;
        }

        .btn-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        @media (min-width: 480px) {
            .btn-group {
                flex-direction: row;
                justify-content: center;
            }
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
            font-family: inherit;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0284c7, #06b6d4);
            color: #ffffff;
            box-shadow: 0 4px 16px rgba(6, 182, 212, 0.25);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #0369a1, #0891b2);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(6, 182, 212, 0.35);
        }

        .btn-secondary {
            background: rgba(30, 41, 59, 0.6);
            color: #cbd5e1;
            border: 1px solid rgba(71, 85, 105, 0.4);
        }

        .btn-secondary:hover {
            background: rgba(51, 65, 85, 0.6);
            color: #ffffff;
        }

        .footer-note {
            margin-top: 24px;
            font-size: 13px;
            color: #64748b;
        }
    </style>
</head>

<body>
    <div class="container">
        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('images/logo_sinfondo.webp') }}" alt="Flotify Logo" />
            <span>Flotify</span>
        </a>

        <div class="card theme-{{ $current['theme'] }}">
            <div class="icon-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    {!! $current['icon'] !!}
                </svg>
            </div>

            <div class="code-badge">{{ $current['badge'] }}</div>
            <h1>{{ $current['title'] }}</h1>
            <p>{{ $current['desc'] }}</p>

            <div class="btn-group">
                @if ($current['action'] === 'reload')
                <button onclick="window.location.reload()" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67" />
                    </svg>
                    Recargar Página
                </button>
                @elseif ($current['action'] === 'login')
                <a href="{{ route('filament.admin.auth.login') }}" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                    </svg>
                    Iniciar Sesión
                </a>
                @else
                <a href="{{ url('/') }}" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                        <polyline points="9 22 9 12 15 12 15 22" />
                    </svg>
                    Ir al Panel
                </a>
                @endif

                <button onclick="window.history.back()" class="btn btn-secondary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    Regresar
                </button>
            </div>
        </div>

        <div class="footer-note">
            Flotify Transporte &bull;
        </div>
    </div>
</body>

</html>
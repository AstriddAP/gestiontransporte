<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->favicon(asset('images/logo_blanco.webp'))
            ->brandName('Flotify')
            ->brandLogo(fn() => view('filament.brand'))
            ->homeUrl(function () {
                $user = auth()->user();
                if ($user?->esConductor()) {
                    return \App\Filament\Resources\ConductorViajeResource::getUrl();
                }
                if ($user?->esSistemas()) {
                    return \App\Filament\Resources\UserResource::getUrl();
                }
                return url('/');
            })
            ->login(\App\Filament\Pages\Auth\CustomLogin::class)
            ->userMenuItems([
                'profile' => \Filament\Navigation\MenuItem::make()
                    ->label('Mi Perfil')
                    ->url(fn(): string => \App\Filament\Pages\Perfil::getUrl())
                    ->icon('heroicon-o-user-circle'),
                'manual' => \Filament\Navigation\MenuItem::make()
                    ->label('Manual de Usuario')
                    ->url(fn(): string => \App\Filament\Pages\ManualUsuario::getUrl())
                    ->icon('heroicon-o-book-open')
                    ->visible(fn(): bool => (auth()->user()?->esGerencia() || auth()->user()?->esSistemas()) ?? false),
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.topbar-user-greeting')
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn () => request()->routeIs('filament.admin.auth.login') ? view('filament.pwa-meta') : ''
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_START,
                fn () => request()->routeIs('filament.admin.auth.login') ? view('filament.pwa-head') : ''
            )
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                // Widgets descubiertos automáticamente
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

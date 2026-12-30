<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Acceso;
use App\Filament\Pages\Resumen;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->path('admin')
            ->login(Acceso::class)
            ->colors([
                'primary' => Color::hex('#B08D57'),
            ])
            ->brandName('iago')
            ->brandLogo(asset('tienda/img/logo.svg'))
            ->darkModeBrandLogo(asset('tienda/img/logo-claro.svg'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('tienda/img/icono.svg'))
            ->navigationGroups(['Ventas', 'Catálogo', 'Precios', 'Configuración'])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.app-head'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.app-menu'))
            ->navigationItems([
                NavigationItem::make('Ver la tienda')->url('/', shouldOpenInNewTab: true)->icon(Heroicon::OutlinedGlobeAlt)->group('Configuración')->sort(9),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Resumen::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

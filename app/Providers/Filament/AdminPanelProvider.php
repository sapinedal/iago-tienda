<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Acceso;
use App\Filament\Pages\Resumen;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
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
            ->profile()
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()])
            ->colors([
                'primary' => [50 => '#FBF6EC', 100 => '#F4EAD6', 200 => '#E8D5B0', 300 => '#DCC08A', 400 => '#D4B47C', 500 => '#B08D57', 600 => '#8A6A38', 700 => '#725629', 800 => '#5B4522', 900 => '#46361C', 950 => '#2B200F'],
                'gray' => [50 => '#FAF7F1', 100 => '#F3EEE5', 200 => '#E6DFD3', 300 => '#D2C8B8', 400 => '#A69C8C', 500 => '#746B5E', 600 => '#5A5247', 700 => '#453F36', 800 => '#2C2823', 900 => '#211E1A', 950 => '#171512'],
                'info' => Color::hex('#4B6B8A'),
                'success' => Color::hex('#3F7A54'),
                'danger' => Color::hex('#B3392F'),
            ])
            ->sidebarWidth('104px')
            ->collapsibleNavigationGroups(false)
            ->font('Jost')
            ->defaultThemeMode(ThemeMode::Light)
            ->brandName('iago')
            ->brandLogo(asset('tienda/img/logo.svg'))
            ->darkModeBrandLogo(asset('tienda/img/logo-claro.svg'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('tienda/img/icono.svg').'?v=2')
            ->navigationGroups(['Ventas', 'Catálogo', 'Precios', 'Configuración'])
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => view('filament.app-tema'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.app-head'))
            ->renderHook(PanelsRenderHook::BODY_START, fn () => view('carga', [
                'logo' => asset('tienda/img/logo.svg'), 'logoOscuro' => asset('tienda/img/logo-claro.svg'),
                'enlaces' => '.fi-sidebar a, .app-barra a, .app-mas a',
            ]))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.app-marca'))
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

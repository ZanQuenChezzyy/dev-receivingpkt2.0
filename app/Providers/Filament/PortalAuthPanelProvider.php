<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Login;
use App\Http\Middleware\SetLocale;
use App\Support\UnitBrandCatalog;
use Caresome\FilamentAuthDesigner\AuthDesignerPlugin;
use Caresome\FilamentAuthDesigner\Enums\MediaPosition;
use Caresome\FilamentAuthDesigner\View\AuthDesignerRenderHook;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PortalAuthPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')
            ->path('portal')
            ->spa()
            ->spaUrlExceptions(fn (): array => [
                url('/'),
                route('home'),
                url('/receiving'),
                url('/perencanaan-non-sp'),
                url('/perencanaan-sparepart'),
                url('/pergudangan-sparepart'),
                url('/executive'),
                url('/layanan-perencanaan/klarifikasi'),
            ])
            ->font('Plus Jakarta Sans')
            ->brandName(UnitBrandCatalog::brandText(UnitBrandCatalog::UNIT_PORTAL))
            ->brandLogo(fn (): string|HtmlString => UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PORTAL, dark: false))
            ->darkModeBrandLogo(fn (): string|HtmlString => UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PORTAL, dark: true))
            ->brandLogoHeight('2.25rem')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(Login::class)
            ->defaultThemeMode(ThemeMode::System)
            ->colors([
                'danger' => Color::hex('#CE6969'),
                'gray' => Color::Slate,
                'info' => Color::hex('#0054A6'),
                'primary' => Color::hex('#F47920'),
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->renderHook(
                'panels::simple-page.start',
                fn (): string => Blade::render('@include(\'filament.components.login-pattern\')')
            )
            ->renderHook(
                'panels::auth.login.form.after',
                fn (): string => Blade::render('<div class="mt-2"><x-filament::button tag="a" :href="route(\'home\')" color="gray" outlined icon="heroicon-o-home-modern" class="w-full">{{ __(\'Kembali ke Beranda\') }}</x-filament::button></div>')
            )
            ->plugins([
                AuthDesignerPlugin::make()
                    ->defaults(
                        fn ($config) => $config
                            ->media(asset('images/auth/background-auth-3.png'))
                            ->mediaPosition(MediaPosition::Left)
                            ->blur(2)
                            ->mediasize('70%')
                            ->renderHook(AuthDesignerRenderHook::MediaOverlay, fn () => view('auth.motivator-quotes'))
                    )
                    ->themeToggle(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                SetLocale::class,
                DispatchServingFilamentEvent::class,
            ]);
    }
}

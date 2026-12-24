<?php

namespace App\Providers\Filament;

use App\Filament\Executive\Pages\ExecutiveDashboard;
use App\Filament\Livewire\MegaMenuTopbar;
use App\Filament\Pages\EditProfile;
use App\Http\Middleware\EnsureNpkIsFilled;
use App\Http\Middleware\FilamentPortalAuthenticate;
use App\Http\Middleware\SetLocale;
use App\Livewire\InternalChat\ChatDrawer;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\UserImpersonationService;
use App\Support\UnitBrandCatalog;
use Devonab\FilamentEasyFooter\EasyFooterPlugin;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class ExecutivePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id(PortalAccessService::PANEL_EXECUTIVE)
            ->path('executive')
            ->spa()
            ->spaUrlExceptions(fn (): array => [
                url('/'),
                route('home'),
                url('/portal/login'),
                url('/receiving'),
                url('/perencanaan-non-sp'),
                url('/perencanaan-sparepart'),
                url('/pergudangan-sparepart'),
                route('filament.admin.impersonate.leave'),
            ])
            ->font('Plus Jakarta Sans')
            ->brandName(UnitBrandCatalog::brandText(UnitBrandCatalog::UNIT_PORTAL))
            ->brandLogo(fn (): string|HtmlString => UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PORTAL, dark: false))
            ->darkModeBrandLogo(fn (): string|HtmlString => UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PORTAL, dark: true))
            ->brandLogoHeight('2.25rem')
            ->topNavigation()
            ->topbarLivewireComponent(MegaMenuTopbar::class)
            ->navigation(false)
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->profile(EditProfile::class, isSimple: false)
            ->defaultThemeMode(ThemeMode::System)
            ->colors([
                'danger' => Color::hex('#CE6969'),
                'gray' => Color::Slate,
                'info' => Color::hex('#0054A6'),
                'primary' => Color::hex('#F47920'),
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->databaseNotifications()
            ->userMenu(position: UserMenuPosition::Topbar)
            ->userMenuItems([
                'leave_impersonation' => Action::make('leave_impersonation')
                    ->label(__('Kembali ke Akun Developer'))
                    ->icon(Heroicon::OutlinedArrowLeftStartOnRectangle)
                    ->color('warning')
                    ->visible(fn (): bool => UserImpersonationService::isImpersonating())
                    ->alpineClickHandler("document.getElementById('pkt-leave-impersonation-form')?.submit()")
                    ->sort(-10),
                'switch_receiving' => Action::make('switch_receiving')
                    ->label(__('Portal Receiving'))
                    ->url(fn (): string => url('/receiving'))
                    ->icon(Heroicon::OutlinedInboxArrowDown)
                    ->visible(fn (): bool => auth()->user() instanceof User
                        && app(PortalAccessService::class)->canAccessPanel(auth()->user(), PortalAccessService::PANEL_RECEIVING))
                    ->sort(2),
                'switch_planning_non_sp' => Action::make('switch_planning_non_sp')
                    ->label(__('Portal Perencanaan Non-SP & Jasa'))
                    ->url(fn (): string => url('/perencanaan-non-sp'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->visible(fn (): bool => auth()->user() instanceof User
                        && app(PortalAccessService::class)->canAccessPanel(auth()->user(), PortalAccessService::PANEL_PLANNING_NON_SP))
                    ->sort(3),
                'switch_planning_sparepart' => Action::make('switch_planning_sparepart')
                    ->label(__('Portal Perencanaan Sparepart'))
                    ->url(fn (): string => url('/perencanaan-sparepart'))
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->visible(fn (): bool => auth()->user() instanceof User
                        && app(PortalAccessService::class)->canAccessPanel(auth()->user(), PortalAccessService::PANEL_PLANNING_SPAREPART))
                    ->sort(4),
                'switch_warehouse_sparepart' => Action::make('switch_warehouse_sparepart')
                    ->label(__('Portal Pergudangan Sparepart'))
                    ->url(fn (): string => url('/pergudangan-sparepart'))
                    ->icon(Heroicon::OutlinedBuildingStorefront)
                    ->visible(fn (): bool => auth()->user() instanceof User
                        && app(PortalAccessService::class)->canAccessPanel(auth()->user(), PortalAccessService::PANEL_WAREHOUSE_SPAREPART))
                    ->sort(5),
                'home_frontend' => Action::make('home_frontend')
                    ->label(__('Halaman Depan (Beranda)'))
                    ->url(fn (): string => route('home'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->openUrlInNewTab()
                    ->sort(20),
            ])
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): string => view('filament.components.login-curtain')->render()
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): string => view('filament.components.portal-switcher')->render()
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn (): string => view('filament.components.topbar-actions')->render()
            )
            ->renderHook(
                'panels::body.end',
                fn (): string => view('filament.components.impersonation-banner')->render()
                    .(auth()->check() ? Blade::render('@persist(\'internal-chat-drawer\') @livewire($component) @endpersist', ['component' => ChatDrawer::class]) : '')
                    .view('filament.components.framer-motion-effects')->render()
            )
            ->pages([
                ExecutiveDashboard::class,
            ])
            ->plugins([
                EasyFooterPlugin::make()
                    ->withBorder()
                    ->withSentence('Executive Dashboard • Departemen PP&P PT Pupuk Kalimantan Timur.')
                    ->hiddenFromPages(['portal/login'])
                    ->hiddenFromPagesEnabled(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                SetLocale::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                FilamentPortalAuthenticate::class,
                EnsureNpkIsFilled::class,
            ]);
    }
}

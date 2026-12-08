<?php

namespace App\Providers\Filament;

use App\Filament\Livewire\LeftIconRail;
use App\Filament\Livewire\MegaMenuTopbar;
use App\Filament\Pages\EditProfile;
use App\Filament\Pages\Login;
use App\Filament\Pages\MemberProfile;
use App\Filament\PlanningNonSp\GlobalSearch\PlanningGlobalSearchProvider;
use App\Filament\PlanningNonSp\Pages\PlanningDashboard;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Http\Middleware\EnsureNpkIsFilled;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\UserImpersonationService;
use App\Support\UnitBrandCatalog;
use Caresome\FilamentAuthDesigner\AuthDesignerPlugin;
use Caresome\FilamentAuthDesigner\Enums\MediaPosition;
use Caresome\FilamentAuthDesigner\View\AuthDesignerRenderHook;
use Caresome\FilamentNeobrutalism\NeobrutalismeTheme;
use Devonab\FilamentEasyFooter\EasyFooterPlugin;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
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

class PlanningNonSpPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $themePlugin = $this->themePlugin();

        return $panel
            ->id(PortalAccessService::PANEL_PLANNING_NON_SP)
            ->path('perencanaan-non-sp')
            ->spa()
            ->spaUrlExceptions(fn (): array => [
                url('/'),
                route('home'),
                url('/receiving'),
                route('filament.admin.impersonate.leave'),
            ])
            ->font('Plus Jakarta Sans')
            ->brandName(UnitBrandCatalog::brandText(UnitBrandCatalog::UNIT_PERENCANAAN))
            ->brandLogo(fn (): string|HtmlString => UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PERENCANAAN, dark: false))
            ->darkModeBrandLogo(fn (): string|HtmlString => UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PERENCANAAN, dark: true))
            ->brandLogoHeight('2.25rem')
            ->topNavigation()
            ->topbarLivewireComponent(MegaMenuTopbar::class)
            ->globalSearch(PlanningGlobalSearchProvider::class)
            ->globalSearchDebounce('350ms')
            ->globalSearchKeyBindings(['mod+k'])
            ->globalSearchFieldKeyBindingSuffix()
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(Login::class)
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
                    ->label(__('Buka Portal Receiving'))
                    ->url(fn (): string => url('/receiving'))
                    ->icon(Heroicon::OutlinedInboxArrowDown)
                    ->visible(fn (): bool => auth()->user() instanceof User
                        && app(PortalAccessService::class)->canAccessPanel(auth()->user(), PortalAccessService::PANEL_RECEIVING))
                    ->sort(2),
                'member_directory' => Action::make('member_directory')
                    ->label(__('Daftar Pengguna'))
                    ->url(fn (): string => UserResource::getUrl('index'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->visible(fn (): bool => auth()->check())
                    ->sort(5),
                'customize_left_rail' => Action::make('customize_left_rail')
                    ->label(__('Atur Navigasi Kiri'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->alpineClickHandler('$dispatch(\'open-left-rail-settings\')')
                    ->sort(10),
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
                PanelsRenderHook::LAYOUT_START,
                fn (): string => Blade::render('@livewire($component)', ['component' => LeftIconRail::class])
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): string => view('filament.components.portal-switcher')->render()
            )
            ->renderHook(
                'panels::global-search.after',
                fn (): string => view('filament.components.topbar-actions')->render()
            )
            ->renderHook(
                'panels::sidebar.footer',
                fn (): string => Blade::render('@include(\'filament.components.sidebar-pattern\')')
            )
            ->renderHook(
                'panels::simple-page.start',
                fn (): string => Blade::render('@include(\'filament.components.login-pattern\')')
            )
            ->renderHook(
                'panels::auth.login.form.after',
                fn (): string => Blade::render('<div class="mt-2"><x-filament::button tag="a" :href="route(\'home\')" color="gray" outlined icon="heroicon-o-home-modern" class="w-full">{{ __(\'Kembali ke Beranda\') }}</x-filament::button></div>')
            )
            ->renderHook(
                'panels::body.end',
                fn (): string => view('filament.components.impersonation-banner')->render()
                    .view('filament.components.framer-motion-effects')->render()
            )
            ->discoverResources(in: app_path('Filament/PlanningNonSp/Resources'), for: 'App\\Filament\\PlanningNonSp\\Resources')
            ->resources([
                UserResource::class,
                RoleResource::class,
                PermissionResource::class,
            ])
            ->discoverClusters(in: app_path('Filament/Clusters/RolePermission'), for: 'App\\Filament\\Clusters\\RolePermission')
            ->discoverPages(in: app_path('Filament/PlanningNonSp/Pages'), for: 'App\\Filament\\PlanningNonSp\\Pages')
            ->discoverWidgets(in: app_path('Filament/PlanningNonSp/Widgets'), for: 'App\\Filament\\PlanningNonSp\\Widgets')
            ->pages([
                PlanningDashboard::class,
                MemberProfile::class,
            ])
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('Ringkasan')),
                NavigationGroup::make(fn (): string => __('Operasional')),
                NavigationGroup::make(fn (): string => __('Dokumen & Kontrol')),
                NavigationGroup::make(fn (): string => __('Data Master')),
                NavigationGroup::make(fn (): string => __('Kelola Pengguna')),
            ])
            ->when(
                $themePlugin,
                fn (Panel $panel): Panel => $panel->plugins([$themePlugin])
            )
            ->plugins([
                EasyFooterPlugin::make()
                    ->withBorder()
                    ->withSentence('Perencanaan Non-SP & Jasa • Departemen PP&P PKT.')
                    ->hiddenFromPages(['perencanaan-non-sp/login', 'perencanaan-non-sp/register', 'perencanaan-non-sp/forgot-password'])
                    ->hiddenFromPagesEnabled(),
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
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                SetLocale::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureNpkIsFilled::class,
            ]);
    }

    private function themePlugin(): ?object
    {
        return match (config('chezzy.active_theme')) {
            'neobrutalism' => NeobrutalismeTheme::make()
                ->customize([
                    'border-width' => '2px',
                    'shadow-offset-md' => '3px',
                    'radius-md' => '0.5rem',
                ]),

            default => null,
        };
    }
}

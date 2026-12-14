@php
    $navUnit = match (true) {
        request()->routeIs('home') => \App\Support\UnitBrandCatalog::UNIT_PORTAL,
        request()->routeIs('frontend.planning.*') => \App\Support\UnitBrandCatalog::UNIT_PERENCANAAN,
        request()->routeIs('frontend.mir-sparepart.*') => \App\Support\UnitBrandCatalog::UNIT_PERGUDANGAN,
        default => \App\Support\UnitBrandCatalog::UNIT_RECEIVING,
    };
    $navHasLogo = \App\Support\UnitBrandCatalog::hasLogoImage($navUnit);
    $navLightLogo = \App\Support\UnitBrandCatalog::logoAssetPath($navUnit, dark: false);
    $navDarkLogo = \App\Support\UnitBrandCatalog::logoAssetPath($navUnit, dark: true) ?? $navLightLogo;
    $navBrandText = \App\Support\UnitBrandCatalog::brandText($navUnit);

    $navUser = auth()->user();
    $navPortalService = app(\App\Services\PortalAccessService::class);
    $navPortals = $navUser instanceof \App\Models\User ? $navPortalService->accessiblePortals($navUser) : [];
    $navIsDeptUser = $navUser instanceof \App\Models\User && $navPortalService->isExternalDepartmentUser($navUser);
    $navDefaultUrl = $navUser instanceof \App\Models\User
        ? $navPortalService->resolvePostLoginUrl($navUser)
        : url('/portal/login');

    $isHome = request()->routeIs('home');
    $isMaterial = request()->routeIs('frontend.list-material*');
    $isVendor = request()->routeIs('frontend.vendor.tracking*');
    $isServiceMenuActive = request()->routeIs('frontend.mir.*') || request()->routeIs('frontend.mir-sparepart.*') || request()->routeIs('frontend.planning.*');
@endphp

<header
    x-data="{
        mobileMenuOpen: false,
        openMenu: null,
        closeTimer: null,
        openOnHover(key) {
            if (this.closeTimer) {
                clearTimeout(this.closeTimer);
                this.closeTimer = null;
            }
            this.openMenu = key;
        },
        scheduleClose() {
            if (this.closeTimer) {
                clearTimeout(this.closeTimer);
            }
            this.closeTimer = setTimeout(() => {
                this.openMenu = null;
                this.closeTimer = null;
            }, 150);
        },
        cancelClose() {
            if (this.closeTimer) {
                clearTimeout(this.closeTimer);
                this.closeTimer = null;
            }
        },
        toggleMenu(key) {
            this.cancelClose();
            this.openMenu = this.openMenu === key ? null : key;
        },
        closeMenu() {
            this.cancelClose();
            this.openMenu = null;
        }
    }"
    @keydown.escape.window="closeMenu(); mobileMenuOpen = false"
    @click.outside="closeMenu()"
    class="glass-nav fixed top-0 inset-x-0 z-50"
>
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 min-h-[4.5rem] flex items-center justify-between gap-3">
        <!-- Brand Mark (synchronized with Dashboard Topbar) -->
        <div class="flex items-center shrink-0">
            <a href="/" wire:navigate class="inline-flex items-center transition-opacity hover:opacity-85 active:scale-[0.98] duration-200">
                @if ($navHasLogo)
                    <img
                        src="{{ request()->cookie('theme') === 'dark' ? asset(ltrim((string) $navDarkLogo, '/')) : asset(ltrim((string) $navLightLogo, '/')) }}"
                        :src="isDark ? '{{ asset(ltrim((string) $navDarkLogo, '/')) }}' : '{{ asset(ltrim((string) $navLightLogo, '/')) }}'"
                        alt="{{ $navBrandText }}"
                        class="h-7 sm:h-8 w-auto shrink-0 object-contain"
                    />
                @else
                    {!! \App\Support\UnitBrandCatalog::renderBrandMark($navUnit, 'sm') !!}
                @endif
            </a>
        </div>

        <!-- Center Desktop Pill Navigation + Structured 2-Column Mega Menu (1:1 Dashboard MegaMenuTopbar) -->
        <div class="nav-desktop hidden lg:flex items-center justify-center gap-1 flex-1 min-w-0 px-2">
            <a
                href="/"
                wire:navigate
                @mouseenter="closeMenu()"
                @class([
                    'pkt-nav-pill',
                    'pkt-nav-pill-active' => $isHome,
                ])
            >
                <span>{{ __('Beranda') }}</span>
            </a>

            <!-- Structured Mega Menu: Unit & Layanan -->
            <div
                class="relative"
                @mouseenter="openOnHover('layanan')"
                @mouseleave="scheduleClose()"
            >
                <button
                    type="button"
                    @click="toggleMenu('layanan')"
                    :aria-expanded="openMenu === 'layanan' ? 'true' : 'false'"
                    @class([
                        'pkt-nav-pill',
                        'pkt-nav-pill-active' => $isServiceMenuActive,
                    ])
                    :class="{ 'pkt-nav-pill-open': openMenu === 'layanan' }"
                >
                    <span>{{ __('Unit & Layanan') }}</span>
                    <svg
                        class="w-3.5 h-3.5 transition-transform duration-200 opacity-75"
                        :class="openMenu === 'layanan' ? 'rotate-180' : ''"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2.2"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div
                    x-cloak
                    x-show="openMenu === 'layanan'"
                    @mouseenter="cancelClose()"
                    @mouseleave="scheduleClose()"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                    class="pkt-mega-panel pkt-mega-panel-wide"
                >
                    <div class="grid grid-cols-2 gap-5">
                        <!-- Column 1: Layanan Mandiri -->
                        <div class="space-y-2">
                            <div class="pkt-mega-col-header">
                                <span class="pkt-mega-col-dot bg-[#F47920]"></span>
                                <span>{{ __('Layanan Mandiri') }}</span>
                            </div>
                            <div class="grid grid-cols-1 gap-1">
                                <a href="{{ route('frontend.list-material') }}" wire:navigate @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Daftar PD & Non-Stock') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Katalog kedatangan material gudang') }}</span>
                                    </span>
                                </a>

                                <a href="{{ route('frontend.mir.create') }}" wire:navigate @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Pengambilan Barang (MIR)') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Formulir Material Issue Request Receiving') }}</span>
                                    </span>
                                </a>

                                <a href="{{ route('frontend.mir-sparepart.create') }}" wire:navigate @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('MIR Gudang Sparepart') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Pengambilan Rutin & TA per SLoc (3B01–3C02)') }}</span>
                                    </span>
                                </a>

                                <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Lacak PO Vendor') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Status DO, QC, GRS & penagihan') }}</span>
                                    </span>
                                    <span class="pkt-mega-item-badge">{{ __('Rekanan') }}</span>
                                </a>

                                <a href="{{ route('frontend.planning.clarifications') }}" @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Klarifikasi User Departemen') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Tanggapan surat klarifikasi Perencanaan') }}</span>
                                    </span>
                                </a>
                            </div>
                        </div>

                        <!-- Column 2: 3 Unit Departemen PP&P -->
                        <div class="space-y-2">
                            <div class="pkt-mega-col-header">
                                <span class="pkt-mega-col-dot bg-[#0054A6] dark:bg-[#83A2DB]"></span>
                                <span>{{ __('3 Unit Departemen PP&P') }}</span>
                            </div>
                            <div class="grid grid-cols-1 gap-1">
                                <a href="/#unit-ppp" @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Perencanaan PP&P') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Spareparts, Non-Spareparts & Jasa') }}</span>
                                    </span>
                                </a>

                                <a href="/#unit-ppp" @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Receiving PP&P') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Penerimaan, QC, GRS, Mitraku & SA') }}</span>
                                    </span>
                                </a>

                                <a href="/#unit-ppp" @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Pergudangan PP&P') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Penyimpanan, Reservasi & Good Issued') }}</span>
                                    </span>
                                </a>

                                <a href="/#alur-kerja-ppp" @click="closeMenu()" class="pkt-mega-item">
                                    <span class="pkt-mega-item-icon">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    </span>
                                    <span class="flex-1 min-w-0">
                                        <span class="block truncate">{{ __('Alur, Organisasi & SOP') }}</span>
                                        <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400 truncate">{{ __('Rantai bisnis, struktur jabatan & SOP') }}</span>
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <a
                href="{{ route('frontend.list-material') }}"
                wire:navigate
                @mouseenter="closeMenu()"
                @class([
                    'pkt-nav-pill',
                    'pkt-nav-pill-active' => $isMaterial,
                ])
            >
                <span>{{ __('Daftar Material') }}</span>
            </a>

            <a
                href="{{ route('frontend.vendor.tracking') }}"
                wire:navigate
                @mouseenter="closeMenu()"
                @class([
                    'pkt-nav-pill',
                    'pkt-nav-pill-active' => $isVendor,
                ])
            >
                <span>{{ __('Lacak PO Vendor') }}</span>
            </a>

            @auth
                <a
                    href="/#alur-proses"
                    @mouseenter="closeMenu()"
                    class="pkt-nav-pill"
                >
                    <span>{{ __('Alur Proses') }}</span>
                </a>
            @endauth
        </div>

        <!-- Right Controls: Language, Theme, Single Primary Action -->
        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <!-- Language Switcher: Segmented Pill Switch (Desktop & Tablet, h-9 synchronized with Topbar utilities) -->
            <div
                x-data="{ current: '{{ app()->getLocale() }}', pressing: false }"
                @mousedown="pressing = true"
                @mouseup="pressing = false"
                @mouseleave="pressing = false"
                wire:key="nav-lang-switcher-desktop-{{ app()->getLocale() }}"
                class="nav-lang-switcher grid-cols-2 relative h-9 p-[3px] rounded-full bg-white/90 dark:bg-[#151B24] border border-black/[0.07] dark:border-white/[0.1] shadow-[0_2px_8px_-3px_rgba(16,20,26,0.08)] dark:shadow-[0_2px_10px_-3px_rgba(0,0,0,0.45)] shrink-0 select-none overflow-hidden w-[82px] transition-transform duration-150 ease-out items-center"
                :class="pressing ? 'scale-[0.97]' : 'scale-100'"
            >
                <div
                    class="segmented-spring-pill-round absolute inset-y-[3px] left-[3px] w-[calc(50%-3px)] rounded-full pointer-events-none z-0 bg-[#10141A] dark:bg-white/[0.14] shadow-xs transition-transform duration-300 ease-[cubic-bezier(0.34,1.4,0.64,1)]"
                    style="transform: translateX({{ app()->getLocale() === 'en' ? '100%' : '0%' }});"
                    :style="`transform: translateX(${current === 'en' ? '100%' : '0%'});`"
                ></div>

                <a
                    href="{{ route('locale.switch', 'id') }}"
                    @click.prevent="current = 'id'; window.location.assign($el.href + ($el.href.includes('?') ? '&' : '?') + 'redirect=' + encodeURIComponent(window.location.pathname + window.location.search + window.location.hash))"
                    title="Bahasa Indonesia"
                    :class="{
                        'text-white font-bold': current === 'id',
                        'text-slate-600 dark:text-slate-400 font-semibold hover:text-[#10141A] dark:hover:text-white': current !== 'id'
                    }"
                    class="relative z-10 h-full inline-flex items-center justify-center rounded-full text-xs transition-colors duration-200 select-none focus:outline-none {{ app()->getLocale() === 'id' ? 'text-white font-bold' : 'text-slate-600 dark:text-slate-400 font-semibold' }}"
                >
                    ID
                </a>
                <a
                    href="{{ route('locale.switch', 'en') }}"
                    @click.prevent="current = 'en'; window.location.assign($el.href + ($el.href.includes('?') ? '&' : '?') + 'redirect=' + encodeURIComponent(window.location.pathname + window.location.search + window.location.hash))"
                    title="English"
                    :class="{
                        'text-white font-bold': current === 'en',
                        'text-slate-600 dark:text-slate-400 font-semibold hover:text-[#10141A] dark:hover:text-white': current !== 'en'
                    }"
                    class="relative z-10 h-full inline-flex items-center justify-center rounded-full text-xs transition-colors duration-200 select-none focus:outline-none {{ app()->getLocale() === 'en' ? 'text-white font-bold' : 'text-slate-600 dark:text-slate-400 font-semibold' }}"
                >
                    EN
                </a>
            </div>

            <!-- Theme Toggler: Minimalist Circular Utility Button (Matches Dashboard .pkt-topbar-end buttons) -->
            <button
                @click="isDark = !isDark"
                type="button"
                role="switch"
                :aria-checked="isDark.toString()"
                :title="isDark ? '{{ __('Ganti ke Mode Terang') }}' : '{{ __('Ganti ke Mode Gelap') }}'"
                :aria-label="isDark ? '{{ __('Ganti ke Mode Terang') }}' : '{{ __('Ganti ke Mode Gelap') }}'"
                class="nav-theme-switch pkt-theme-btn group relative w-9 h-9 rounded-full items-center justify-center shrink-0 bg-white/90 hover:bg-white dark:bg-[#151B24] dark:hover:bg-[#1D2532] border border-black/[0.07] dark:border-white/[0.1] hover:border-[#F47920]/45 dark:hover:border-[#F47920]/45 shadow-[0_2px_8px_-3px_rgba(16,20,26,0.08)] dark:shadow-[0_2px_10px_-3px_rgba(0,0,0,0.45)] text-[#10141A] dark:text-slate-200 hover:text-[#F47920] dark:hover:text-[#FDBA74] active:scale-[0.94] transition-all duration-200 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F47920]/60"
            >
                <span class="relative w-[17px] h-[17px] flex items-center justify-center" aria-hidden="true">
                    <!-- Sun Icon (Light Mode Active) -->
                    <svg
                        class="absolute inset-0 w-[17px] h-[17px] spring-theme-icon"
                        :class="isDark ? 'opacity-0 rotate-90 scale-50' : 'opacity-100 rotate-0 scale-100'"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                    </svg>
                    <!-- Crescent Moon Icon (Dark Mode Active) -->
                    <svg
                        class="absolute inset-0 w-[17px] h-[17px] spring-theme-icon"
                        :class="isDark ? 'opacity-100 rotate-0 scale-100' : 'opacity-0 -rotate-90 scale-50'"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                </span>
            </button>

            <!-- Unified Portal Entry CTA -->
            @if (count($navPortals) > 1)
                <div x-data="{ portalOpen: false }" @click.outside="portalOpen = false" class="relative shrink-0">
                    <button
                        type="button"
                        @click="portalOpen = !portalOpen"
                        class="uiverse-cta-btn h-9 px-4 text-xs sm:text-[13px] rounded-full shrink-0 cursor-pointer"
                    >
                        <span>{{ __('Pilih Portal') }}</span>
                        <svg :class="{ 'rotate-180': portalOpen }" class="w-3.5 h-3.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div
                        x-cloak
                        x-show="portalOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        class="absolute right-0 mt-2.5 w-64 rounded-2xl bg-white dark:bg-[#151B24] border border-black/[0.07] dark:border-white/[0.09] shadow-2xl p-2 z-[120]"
                    >
                        @foreach ($navPortals as $p)
                            <a href="{{ $p['url'] }}" class="flex flex-col px-3 py-2.5 rounded-xl hover:bg-[#F4F6F9] dark:hover:bg-white/[0.06] transition-colors">
                                <span class="text-xs font-bold text-[#10141A] dark:text-white">{{ $p['label'] }}</span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $p['description'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a
                    href="{{ $navDefaultUrl }}"
                    class="uiverse-cta-btn h-9 px-4 text-xs sm:text-[13px] rounded-full shrink-0"
                >
                    <span>{{ auth()->check() ? ($navIsDeptUser ? __('Klarifikasi Bagian') : __('Dashboard')) : __('Login') }}</span>
                    <svg class="uiverse-arrow w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                    </svg>
                </a>
            @endif

            <!-- Mobile Drawer Toggle -->
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                aria-label="{{ __('Buka Menu Navigasi') }}"
                class="nav-mobile-btn lg:!hidden w-9 h-9 rounded-full items-center justify-center shrink-0 bg-white dark:bg-[#151B24] border border-black/[0.07] dark:border-white/[0.09] text-[#10141A] dark:text-white active:scale-95 transition-all"
            >
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
            </button>
        </div>
    </nav>

    <!-- Mobile Sheet Backdrop -->
    <div
        x-cloak
        x-show="mobileMenuOpen"
        x-transition.opacity.duration.250ms
        class="lg:hidden fixed inset-0 z-40 bg-black/45 backdrop-blur-xs"
        @click="mobileMenuOpen = false"
    ></div>

    <!-- Mobile Navigation Sheet -->
    <div
        x-cloak
        x-show="mobileMenuOpen"
        x-transition:enter="transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition-transform duration-200 ease-[cubic-bezier(0.4,0,0.6,1)]"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="lg:hidden fixed top-0 right-0 z-50 w-[86%] sm:w-80 h-screen bg-white dark:bg-[#151B24] border-l border-black/[0.07] dark:border-white/[0.09] shadow-2xl overflow-y-auto flex flex-col"
    >
        <div class="px-5 py-4 flex items-center justify-between sticky top-0 bg-white/95 dark:bg-[#151B24]/95 backdrop-blur-md border-b border-black/[0.06] dark:border-white/[0.08] z-10">
            @if ($navHasLogo)
                <img
                    src="{{ request()->cookie('theme') === 'dark' ? asset(ltrim((string) $navDarkLogo, '/')) : asset(ltrim((string) $navLightLogo, '/')) }}"
                    :src="isDark ? '{{ asset(ltrim((string) $navDarkLogo, '/')) }}' : '{{ asset(ltrim((string) $navLightLogo, '/')) }}'"
                    alt="{{ $navBrandText }}"
                    class="h-6 w-auto object-contain"
                />
            @else
                {!! \App\Support\UnitBrandCatalog::renderBrandMark($navUnit, 'xs') !!}
            @endif
            <button
                type="button"
                @click="mobileMenuOpen = false"
                aria-label="{{ __('Tutup Menu') }}"
                class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-500 hover:text-[#10141A] dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/[0.08] transition-colors"
            >
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div class="px-4 py-5 flex flex-col gap-4">
            <!-- Mobile Preferences (Language & Theme) -->
            <div class="grid grid-cols-1 gap-2">
                <div class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07]">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Bahasa') }}</span>
                    <div
                        x-data="{ current: '{{ app()->getLocale() }}' }"
                        wire:key="nav-lang-switcher-mobile-{{ app()->getLocale() }}"
                        class="grid grid-cols-2 relative p-[3px] rounded-full bg-slate-200/80 dark:bg-slate-900/80 border border-black/[0.06] dark:border-white/[0.08] w-20 items-center"
                    >
                        <div
                            class="segmented-spring-pill-round absolute inset-y-[3px] left-[3px] w-[calc(50%-3px)] rounded-full pointer-events-none z-0 bg-[#10141A] dark:bg-white/[0.16] transition-transform duration-300"
                            style="transform: translateX({{ app()->getLocale() === 'en' ? '100%' : '0%' }});"
                            :style="`transform: translateX(${current === 'en' ? '100%' : '0%'});`"
                        ></div>
                        <a
                            href="{{ route('locale.switch', 'id') }}"
                            @click.prevent="current = 'id'; window.location.assign($el.href + ($el.href.includes('?') ? '&' : '?') + 'redirect=' + encodeURIComponent(window.location.pathname + window.location.search + window.location.hash))"
                            class="relative z-10 px-2 py-1 rounded-full text-xs text-center font-bold {{ app()->getLocale() === 'id' ? 'text-white' : 'text-slate-600 dark:text-slate-400' }}"
                        >ID</a>
                        <a
                            href="{{ route('locale.switch', 'en') }}"
                            @click.prevent="current = 'en'; window.location.assign($el.href + ($el.href.includes('?') ? '&' : '?') + 'redirect=' + encodeURIComponent(window.location.pathname + window.location.search + window.location.hash))"
                            class="relative z-10 px-2 py-1 rounded-full text-xs text-center font-bold {{ app()->getLocale() === 'en' ? 'text-white' : 'text-slate-600 dark:text-slate-400' }}"
                        >EN</a>
                    </div>
                </div>

                <div class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07]">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Tema Tampilan') }}</span>
                    <div class="inline-flex p-[3px] rounded-full bg-white dark:bg-[#151B24] border border-black/[0.07] dark:border-white/[0.1] gap-0.5">
                        <button type="button" @click="isDark = false" :class="!isDark ? 'bg-[#10141A] text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400'" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                            <span>{{ __('Terang') }}</span>
                        </button>
                        <button type="button" @click="isDark = true" :class="isDark ? 'bg-white/[0.14] text-white' : 'text-slate-500 dark:text-slate-400'" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                            <span>{{ __('Gelap') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Group 1: Layanan Mandiri -->
            <div class="space-y-1.5">
                <span class="px-2 text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500">{{ __('Layanan Mandiri') }}</span>
                <a href="{{ route('frontend.list-material') }}" wire:navigate @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></span>
                    <span class="flex-1 truncate">{{ __('Daftar PD & Non-Stock') }}</span>
                </a>
                <a href="{{ route('frontend.mir.create') }}" wire:navigate @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></span>
                    <span class="flex-1 truncate">{{ __('Pengambilan Barang (MIR)') }}</span>
                </a>
                <a href="{{ route('frontend.mir-sparepart.create') }}" wire:navigate @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg></span>
                    <span class="flex-1 truncate">{{ __('MIR Gudang Sparepart') }}</span>
                </a>
                <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></span>
                    <span class="flex-1 truncate">{{ __('Lacak PO Vendor') }}</span>
                    <span class="pkt-mega-item-badge">{{ __('Rekanan') }}</span>
                </a>
                <a href="{{ route('frontend.planning.clarifications') }}" @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></span>
                    <span class="flex-1 truncate">{{ __('Klarifikasi User Departemen') }}</span>
                </a>
            </div>

            <!-- Group 2: Departemen PP&P -->
            <div class="space-y-1.5">
                <span class="px-2 text-[11px] font-bold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500">{{ __('Departemen PP&P') }}</span>
                <a href="/#unit-ppp" @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg></span>
                    <span class="flex-1 truncate">{{ __('3 Unit Departemen PP&P') }}</span>
                </a>
                <a href="/#alur-kerja-ppp" @click="mobileMenuOpen = false" class="pkt-mega-item">
                    <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></span>
                    <span class="flex-1 truncate">{{ __('Alur, Organisasi & SOP') }}</span>
                </a>
                @auth
                    <a href="/#alur-proses" @click="mobileMenuOpen = false" class="pkt-mega-item">
                        <span class="pkt-mega-item-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
                        <span class="flex-1 truncate">{{ __('Alur Proses Receiving') }}</span>
                    </a>
                @endauth
            </div>
        </div>

        <div class="mt-auto p-4 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2">
            @if (count($navPortals) > 1)
                @foreach ($navPortals as $p)
                    <a href="{{ $p['url'] }}" class="apple-btn-primary w-full py-3 text-xs font-bold rounded-2xl flex items-center justify-center gap-2">
                        <span>{{ $p['label'] }}</span>
                    </a>
                @endforeach
            @else
                <a href="{{ $navDefaultUrl }}" class="apple-btn-primary w-full py-3 text-sm font-bold rounded-2xl flex items-center justify-center gap-2">
                    <span>{{ auth()->check() ? ($navIsDeptUser ? __('Klarifikasi Bagian') : __('Buka Dashboard')) : __('Login') }}</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                    </svg>
                </a>
            @endif
        </div>
    </div>
</header>

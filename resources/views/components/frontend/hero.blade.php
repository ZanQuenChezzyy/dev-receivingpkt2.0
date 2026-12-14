@php
    $aiSettingActive = false;
    $totalItemsCount = 0;
    $grsCount = 0;
    $pendingQcCount = 0;
    $planningActivePrCount = 0;
    $planningMaterialCount = 0;
    $warehouseTransmittalCount = 0;

    try {
        $setting = \App\Models\Setting::where('key', 'ai_system_active')->first();
        $aiSettingActive = $setting ? $setting->value === '1' : false;
    } catch (\Throwable $e) {
        $aiSettingActive = false;
    }

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('delivery_order_receipt_details')) {
            $totalItemsCount = \App\Models\DeliveryOrderReceiptDetail::count();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('delivery_order_receipts')) {
            $grsCount = \App\Models\DeliveryOrderReceipt::where('status', 'GRS')->count();
            $pendingQcCount = \App\Models\DeliveryOrderReceipt::whereNotIn('status', ['GRS', 'RDTV'])
                ->whereNotNull('post_103')
                ->count();
        }
    } catch (\Throwable $e) {
        $totalItemsCount = 0;
        $grsCount = 0;
        $pendingQcCount = 0;
    }

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('planning_purchase_requisitions')) {
            $planningActivePrCount = \App\Models\PlanningPurchaseRequisition::where('current_stage', '<', 8)->count();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('planning_materials')) {
            $planningMaterialCount = \App\Models\PlanningMaterial::count();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('warehouse_transmittals')) {
            $warehouseTransmittalCount = \App\Models\WarehouseTransmittal::count();
        }
    } catch (\Throwable $e) {
        $planningActivePrCount = 0;
        $planningMaterialCount = 0;
        $warehouseTransmittalCount = 0;
    }

    $heroUser = auth()->user();
    $heroPortalService = app(\App\Services\PortalAccessService::class);
    $heroPrimaryUrl = $heroUser instanceof \App\Models\User
        ? $heroPortalService->resolvePostLoginUrl($heroUser)
        : url('/portal/login');
@endphp

<section data-scene-chapter="0" data-scene-title="{{ __('Beranda') }}" class="relative z-10 pb-6 sm:pb-8">
    <!-- Intro Sinematik Drone View Kompleks PKT (Setinggi layar saat mode 3D aktif; tersembunyi otomatis pada Mode Ringan) -->
    <div class="immersive-hero-stage max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Kartu Judul Ramping di Tepi Kiri agar 65-70% Tengah & Kanan Terbuka untuk Drone View Pabrik PKT -->
        <div class="max-w-lg flex flex-col items-start gap-4 pt-2 sm:pt-6">
            <div data-depth="0.16" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#0D1B38]/75 backdrop-blur-md border border-white/20 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-[#F47920]"></span>
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/95">
                    {{ __('Kompartemen Manajemen Logistik • PT Pupuk Kalimantan Timur') }}
                </span>
            </div>

            <div data-depth="0.26" class="space-y-2.5 p-5 sm:p-6 rounded-3xl bg-[#0D1B38]/72 backdrop-blur-md border border-white/18 shadow-2xl">
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.2em] text-[#FDBA74]">
                    {{ __('Perencanaan · Penerimaan · Pergudangan') }}
                </p>
                <p class="text-3xl sm:text-4xl lg:text-[2.9rem] font-extrabold tracking-[-0.03em] leading-[1.06] text-white">
                    {{ __('Pusat Layanan') }}
                    <span class="block text-[#93C5FD]">{{ __('Departemen PP&P') }}</span>
                </p>
                <p class="text-xs sm:text-sm text-slate-200/90 leading-relaxed pt-1">
                    {{ __('Alur logistik material dan jasa terpadu dari perencanaan kebutuhan, penerimaan dan pengujian mutu, hingga penyimpanan serta distribusi gudang.') }}
                </p>

                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                    <a
                        href="{{ $heroPrimaryUrl }}"
                        class="uiverse-cta-btn immersive-magnetic px-5 py-2.5 text-xs sm:text-sm rounded-full"
                    >
                        <span>{{ __('Masuk Dashboard') }}</span>
                        <svg class="uiverse-arrow w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>

                    <button
                        type="button"
                        data-immersive-skip
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full text-xs sm:text-sm font-semibold text-white bg-white/12 hover:bg-white/22 backdrop-blur-md border border-white/25 transition-colors cursor-pointer"
                    >
                        <span>{{ __('Lewati Animasi') }}</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Bar Kaca Horizontal Ramping di Bawah Layar: Ringkasan KPI Live + 4 Pintasan Layanan Mandiri -->
        <div class="mt-auto pt-8 flex flex-col gap-3">
            <div class="rounded-2xl bg-[#0D1B38]/76 backdrop-blur-md border border-white/16 p-3.5 sm:p-4 shadow-xl flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
                <!-- Live KPI Ringkas -->
                <div class="flex flex-wrap items-center gap-4 sm:gap-5 px-1">
                    <div class="flex items-center gap-2">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                        </span>
                        <div class="leading-tight">
                            <span class="block text-sm sm:text-base font-extrabold text-white tabular-nums">{{ number_format($totalItemsCount, 0, ',', '.') }}</span>
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-300">{{ __('Total Item DO') }}</span>
                        </div>
                    </div>
                    <div class="h-7 w-px bg-white/15 hidden sm:block"></div>
                    <div class="leading-tight">
                        <span class="block text-sm sm:text-base font-extrabold text-[#FDBA74] tabular-nums">{{ number_format($grsCount, 0, ',', '.') }}</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-300">{{ __('DO Sudah GRS') }}</span>
                    </div>
                    <div class="h-7 w-px bg-white/15 hidden sm:block"></div>
                    <div class="leading-tight">
                        <span class="block text-sm sm:text-base font-extrabold text-[#93C5FD] tabular-nums">{{ number_format($pendingQcCount, 0, ',', '.') }}</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-300">{{ __('Proses / QC') }}</span>
                    </div>
                </div>

                <!-- 4 Pintasan Layanan Mandiri -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('frontend.list-material') }}" wire:navigate class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold text-white bg-white/10 hover:bg-[#F47920] border border-white/15 transition-colors">
                        <span>{{ __('Daftar PD & Non-Stock') }}</span>
                    </a>
                    <a href="{{ route('frontend.mir.create') }}" wire:navigate class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold text-white bg-white/10 hover:bg-[#F47920] border border-white/15 transition-colors">
                        <span>{{ __('Pengambilan Barang (MIR)') }}</span>
                    </a>
                    <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold text-white bg-white/10 hover:bg-[#F47920] border border-white/15 transition-colors">
                        <span>{{ __('Lacak PO Vendor') }}</span>
                    </a>
                    <a href="{{ route('frontend.planning.clarifications') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold text-white bg-white/10 hover:bg-[#F47920] border border-white/15 transition-colors">
                        <span>{{ __('Klarifikasi User Departemen') }}</span>
                    </a>
                </div>
            </div>

            <div class="flex justify-center">
                <a href="#unit-ppp" class="immersive-scroll-cue group text-white/80 hover:text-[#FDBA74] transition-colors">
                    <span class="immersive-scroll-mouse" aria-hidden="true">
                        <span class="immersive-scroll-wheel"></span>
                    </span>
                    <span class="text-[10px] font-bold uppercase tracking-[0.18em]">
                        {{ __('Gulir untuk menjelajahi 3 gedung unit PP&P') }}
                    </span>
                </a>
            </div>
        </div>
    </div>

    <div id="hero-bento-main" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 sm:pt-28 html-immersive-offset">
        <!-- 12-Column Asymmetric Bento Hero (Synchronized 1:1 with Dashboard Row 1 Widgets) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

            <!-- Left Bento Card (8 Cols): Main Identity, Primary Actions & Self-Service Shortcuts -->
            <div x-reveal="{ delay: 0 }" x-tilt="{ max: 4 }" class="lg:col-span-8 pkt-bento-card relative overflow-hidden p-6 sm:p-8 flex flex-col justify-between gap-6">
                <!-- Subtle PKT Corporate Ambient Glow & Top-Right Pattern Watermark (mirrors DashboardWelcomeBentoWidget) -->
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.075),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.085),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.20),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.16),transparent_50%)]"></div>
                <div class="pointer-events-none absolute -top-10 -right-10 w-56 h-56 select-none overflow-hidden">
                    <img
                        src="{{ asset('images/pattern/pkt-pattern-dark.png') }}"
                        alt=""
                        aria-hidden="true"
                        class="w-full h-full object-contain dark:hidden opacity-[0.06]"
                    />
                    <img
                        src="{{ asset('images/pattern/pkt-pattern-white.png') }}"
                        alt=""
                        aria-hidden="true"
                        class="w-full h-full object-contain hidden dark:block opacity-[0.05]"
                    />
                </div>

                <!-- Main Copy & Primary CTA -->
                <div class="relative z-10 flex flex-col items-start gap-4">
                    <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                        {{ __('Kompartemen Manajemen Logistik • PT Pupuk Kalimantan Timur') }}
                    </span>

                    <h1 class="text-3xl sm:text-4xl xl:text-[2.75rem] font-extrabold tracking-[-0.03em] leading-[1.12] text-[#10141A] dark:text-white max-w-2xl">
                        {{ __('Pusat Layanan') }}
                        <span class="block sm:inline text-[#0054A6] dark:text-[#93C5FD]">{{ __('Departemen PP&P') }}</span>
                    </h1>

                    <p class="text-sm sm:text-[15px] text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl">
                        {{ __('Portal operasional terpadu untuk tiga unit kerja — Perencanaan, Penerimaan (Receiving), dan Pergudangan — beserta layanan Identifikasi & Standarisasi Material (ISM) dan Vendor Management.') }}
                    </p>

                    <!-- Clean Action Row (1 Primary Tinted Action + 1 Calm Secondary Action) -->
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a
                            href="{{ $heroPrimaryUrl }}"
                            class="uiverse-cta-btn immersive-magnetic px-6 py-3 text-sm rounded-full"
                        >
                            <span>{{ __('Masuk Dashboard') }}</span>
                            <svg class="uiverse-arrow w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>

                        <a
                            href="{{ route('frontend.list-material') }}"
                            wire:navigate
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full text-sm font-semibold text-[#10141A] dark:text-white bg-slate-100/90 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.11] border border-black/[0.06] dark:border-white/[0.09] transition-colors"
                        >
                            <span>{{ __('Daftar PD & Non-Stock') }}</span>
                        </a>
                    </div>
                </div>

                <!-- Anchored Bottom Strip: 4 Self-Service Shortcuts (Exact Dashboard Pintasan Cepat Pattern) -->
                <div class="relative z-10 pt-5 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                            {{ __('Akses Cepat Layanan Mandiri') }}
                        </span>
                        <a href="#unit-ppp" class="text-[11px] font-semibold text-[#0054A6] dark:text-[#83A2DB] hover:text-[#F47920] transition-colors whitespace-nowrap shrink-0">
                            {{ __('Lihat 3 Unit Kerja') }} &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <a href="{{ route('frontend.list-material') }}" wire:navigate class="pkt-bento-tile pkt-bento-tile-interactive group flex items-center gap-3 p-3">
                            <span class="w-9 h-9 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            </span>
                            <div class="min-w-0 flex-1 leading-tight">
                                <span class="block text-[13px] font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] transition-colors">{{ __('Material PD & Non-Stock') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('Cek kedatangan & lokasi gudang') }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>

                        <a href="{{ route('frontend.mir.create') }}" wire:navigate class="pkt-bento-tile pkt-bento-tile-interactive group flex items-center gap-3 p-3">
                            <span class="w-9 h-9 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            </span>
                            <div class="min-w-0 flex-1 leading-tight">
                                <span class="block text-[13px] font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] transition-colors">{{ __('Pengambilan Barang (MIR)') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('Pengajuan Material Issue Request') }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>

                        <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate class="pkt-bento-tile pkt-bento-tile-interactive group flex items-center gap-3 p-3">
                            <span class="w-9 h-9 rounded-xl bg-emerald-500/12 dark:bg-emerald-400/15 text-emerald-700 dark:text-emerald-300 group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div class="min-w-0 flex-1 leading-tight">
                                <span class="block text-[13px] font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] transition-colors">{{ __('Lacak PO Vendor') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('Status DO, QC, GRS & penagihan rekanan') }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>

                        <a href="{{ route('frontend.planning.clarifications') }}" class="pkt-bento-tile pkt-bento-tile-interactive group flex items-center gap-3 p-3">
                            <span class="w-9 h-9 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </span>
                            <div class="min-w-0 flex-1 leading-tight">
                                <span class="block text-[13px] font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] transition-colors">{{ __('Klarifikasi User Departemen') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('Tanggapan surat klarifikasi Perencanaan') }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Bento Card (4 Cols): Live Operational Snapshot (Mirrors DashboardCalendarClockWidget) -->
            <div x-reveal="{ delay: 90 }" x-tilt="{ max: 5 }" class="lg:col-span-4 pkt-bento-card relative overflow-hidden p-5 sm:p-6 flex flex-col justify-between gap-4">
                <!-- Signature Top PKT Gradient Strip -->
                <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#0054A6] via-[#0B67C2] to-[#F47920]"></div>

                <!-- Header & Live Receiving KPIs -->
                <div class="flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            {{ __('Ringkasan Sistem') }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD]">
                            SAP
                        </span>
                    </div>

                    <div
                        class="grid grid-cols-3 gap-2"
                        x-data="{
                            count1: {{ $totalItemsCount }},
                            count2: {{ $grsCount }},
                            count3: {{ $pendingQcCount }},
                            init() {
                                const targets = [{{ $totalItemsCount }}, {{ $grsCount }}, {{ $pendingQcCount }}];
                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                    return;
                                }
                                let start = null;
                                const duration = 900;
                                const step = (ts) => {
                                    if (!start) start = ts;
                                    const p = Math.min((ts - start) / duration, 1);
                                    const ease = 1 - Math.pow(1 - p, 3);
                                    this.count1 = Math.round(ease * targets[0]);
                                    this.count2 = Math.round(ease * targets[1]);
                                    this.count3 = Math.round(ease * targets[2]);
                                    if (p < 1) requestAnimationFrame(step);
                                };
                                requestAnimationFrame(step);
                            }
                        }"
                    >
                        <div class="pkt-bento-tile p-3 flex flex-col justify-between gap-1.5">
                            <span class="text-lg sm:text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums leading-none" x-text="count1.toLocaleString('id-ID')">{{ number_format($totalItemsCount, 0, ',', '.') }}</span>
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-tight">{{ __('Total Item DO') }}</span>
                        </div>
                        <div class="rounded-2xl p-3 bg-[#F47920]/[0.08] dark:bg-[#F47920]/[0.14] border border-[#F47920]/20 flex flex-col justify-between gap-1.5">
                            <span class="text-lg sm:text-xl font-extrabold tracking-tight text-[#F47920] dark:text-orange-300 tabular-nums leading-none" x-text="count2.toLocaleString('id-ID')">{{ number_format($grsCount, 0, ',', '.') }}</span>
                            <span class="text-[11px] font-semibold text-[#C95B0C] dark:text-orange-300 leading-tight">{{ __('DO Sudah GRS') }}</span>
                        </div>
                        <div class="pkt-bento-tile p-3 flex flex-col justify-between gap-1.5">
                            <span class="text-lg sm:text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums leading-none" x-text="count3.toLocaleString('id-ID')">{{ number_format($pendingQcCount, 0, ',', '.') }}</span>
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-tight">{{ __('Proses / QC') }}</span>
                        </div>
                    </div>
                </div>

                <!-- 3-Unit Operational Rows (Mirrors Dashboard Activity Rows) -->
                <div class="pt-3.5 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                        {{ __('Cakupan 3 Unit PP&P') }}
                    </span>

                    <a href="#unit-ppp" class="pkt-bento-tile pkt-bento-tile-interactive px-3 py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white truncate">{{ __('Perencanaan') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('MR/SR, HPS/OE, PR & Klarifikasi') }}</span>
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums shrink-0">
                            {{ number_format($planningActivePrCount, 0, ',', '.') }} PR
                        </span>
                    </a>

                    <a href="#unit-ppp" class="pkt-bento-tile pkt-bento-tile-interactive px-3 py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white truncate">{{ __('Unit Receiving') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('Penerimaan, QC, GRS, Mitraku & SA') }}</span>
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-[#F47920] dark:text-orange-300 tabular-nums shrink-0">
                            {{ number_format($grsCount, 0, ',', '.') }} GRS
                        </span>
                    </a>

                    <a href="#unit-ppp" class="pkt-bento-tile pkt-bento-tile-interactive px-3 py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-emerald-500/12 dark:bg-emerald-400/15 text-emerald-700 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white truncate">{{ __('Pergudangan') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ __('Storage, Reservasi & Good Issued') }}</span>
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300 tabular-nums shrink-0">
                            {{ number_format($warehouseTransmittalCount, 0, ',', '.') }} TR
                        </span>
                    </a>
                </div>

                <!-- Compact SAP MTART Strip -->
                <div class="pt-3.5 border-t border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">{{ __('MTART SAP') }}</span>
                    <div class="flex items-center gap-1.5 flex-wrap justify-end">
                        @foreach ([['ZSP', 'Sparepart'], ['ZRM', 'Raw Material'], ['ZPM', 'Packaging'], ['ZSM', 'Support'], ['ZFP', 'Finish Product']] as [$code, $label])
                            <a
                                href="#tipe-material"
                                title="{{ $label }}"
                                class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/[0.06] text-slate-700 dark:text-slate-200 hover:bg-[#0054A6]/12 hover:text-[#0054A6] dark:hover:text-[#93C5FD] transition-colors"
                            >{{ $code }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Notification Modal (Teleported to body so it is never trapped under later sections) -->
    <div x-data="{
            open: false,
            currentStatus: '{{ $aiSettingActive ? 'active' : 'maintenance' }}',
            init() {
                if (localStorage.getItem('aiModalStatusSeen') !== this.currentStatus) {
                    this.open = true;
                }
            },
            closeModal() {
                this.open = false;
                localStorage.setItem('aiModalStatusSeen', this.currentStatus);
            }
         }">
        <template x-teleport="body">
            <div x-show="open" x-cloak class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4" x-transition.opacity>
                <div @click.away="closeModal()" class="bg-white dark:bg-[#151B24] rounded-3xl p-5 sm:p-7 max-w-lg w-full mx-auto shadow-2xl relative border border-black/[0.08] dark:border-white/[0.1] max-h-[88vh] overflow-y-auto" x-transition.scale.origin.bottom>
                    <button type="button" @click="closeModal()" aria-label="{{ __('Tutup') }}" class="absolute top-4 right-4 w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/[0.08] transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>

                    <div class="flex items-center gap-3.5 mb-5 pr-8">
                        @if($aiSettingActive)
                            <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#10141A] dark:text-white">{{ __('Asisten ALEX Aktif') }}</h3>
                                <p class="text-slate-500 dark:text-slate-400 text-xs">{{ __('Layanan asisten ALEX sudah dapat digunakan') }}</p>
                            </div>
                        @else
                            <div class="w-11 h-11 rounded-2xl bg-amber-500/12 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#10141A] dark:text-white">{{ __('Asisten ALEX Sedang Maintenance') }}</h3>
                                <p class="text-slate-500 dark:text-slate-400 text-xs">{{ __('Sedang dalam masa pemeliharaan sistem') }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="text-slate-600 dark:text-slate-300 mb-6 leading-relaxed">
                        @if($aiSettingActive)
                            <p class="text-xs sm:text-sm">{{ __('Layanan ALEX Asisten Receiving PT Pupuk Kalimantan Timur aktif untuk membantu pengecekan status PO/DO dan informasi pengambilan barang di gudang.') }}</p>

                            <div class="mt-4 p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-black/[0.06] dark:border-white/[0.08] flex flex-col items-center text-center">
                                <h4 class="text-sm font-bold text-[#10141A] dark:text-white mb-1">{{ __('Panduan Penggunaan Sistem') }}</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 max-w-sm leading-relaxed">
                                    {{ __('Ikuti panduan 4 langkah untuk mengetahui cara melacak status PO, surat jalan DO, dan informasi material.') }}
                                </p>

                                <button type="button" @click="closeModal(); startAiTour()" class="uiverse-cta-btn px-5 py-2.5 text-xs sm:text-sm rounded-full cursor-pointer">
                                    <span>{{ __('Mulai Panduan ALEX (4 Langkah)') }}</span>
                                    <svg class="uiverse-arrow w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </button>
                            </div>
                        @else
                            <p class="text-xs sm:text-sm">{{ __('Layanan asisten ALEX saat ini sedang dalam pemeliharaan. Anda tetap dapat memeriksa status kedatangan barang melalui menu Daftar Material (PD & Non-Stock) atau mengajukan Pengambilan Barang (MIR).') }}</p>
                        @endif
                    </div>

                    <button type="button" @click="closeModal()" class="w-full py-2.5 px-4 bg-[#10141A] hover:bg-slate-800 dark:bg-white/[0.1] dark:hover:bg-white/[0.16] text-white text-sm font-semibold rounded-2xl transition-colors cursor-pointer">
                        {{ __('Mengerti') }}
                    </button>
                </div>
            </div>
        </template>
    </div>
</section>

<!-- Shepherd.js for Interactive Tour -->
<link rel="stylesheet" href="https://unpkg.com/shepherd.js@11.0.1/dist/css/shepherd.css"/>
<script src="https://unpkg.com/shepherd.js@11.0.1/dist/js/shepherd.min.js"></script>
<style>
    @keyframes shepherdPop {
        0% { opacity: 0; transform: scale(0.92) translateY(12px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }

    @keyframes shepherdAiGlow {
        0%, 100% { box-shadow: 0 0 0 4px rgba(244, 121, 32, 0.45), 0 0 25px rgba(244, 121, 32, 0.25) !important; }
        50% { box-shadow: 0 0 0 6px rgba(244, 121, 32, 0.75), 0 0 40px rgba(244, 121, 32, 0.45) !important; }
    }

    .shepherd-theme,
    .shepherd-element {
        background: #ffffff !important;
        border-radius: 1.5rem !important;
        border: 1px solid rgba(16, 20, 26, 0.08) !important;
        box-shadow: 0 25px 50px -12px rgba(16, 20, 26, 0.22) !important;
        font-family: inherit !important;
        color: #334155 !important;
        max-width: 370px !important;
        z-index: 2147483647 !important;
        overflow: hidden !important;
        animation: shepherdPop 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
    }

    .dark .shepherd-theme,
    .dark .shepherd-element {
        background: #151B24 !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        color: #f8fafc !important;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.75) !important;
    }

    .shepherd-theme .shepherd-arrow:before,
    .shepherd-element .shepherd-arrow:before {
        background: #ffffff !important;
        border: 1px solid rgba(16, 20, 26, 0.08) !important;
    }

    .dark .shepherd-theme .shepherd-arrow:before,
    .dark .shepherd-element .shepherd-arrow:before {
        background: #151B24 !important;
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    .shepherd-theme .shepherd-header,
    .shepherd-element .shepherd-header {
        background: transparent !important;
        border-bottom: none !important;
        padding: 1.25rem 1.25rem 0.5rem !important;
        display: flex !important;
        align-items: flex-start !important;
        justify-content: space-between !important;
    }

    .shepherd-theme .shepherd-title,
    .shepherd-element .shepherd-title {
        font-size: 1rem !important;
        font-weight: 800 !important;
        color: #10141A !important;
        width: 100% !important;
        margin: 0 !important;
        line-height: 1.3 !important;
    }

    .dark .shepherd-theme .shepherd-title,
    .dark .shepherd-element .shepherd-title {
        color: #f8fafc !important;
    }

    .shepherd-theme .shepherd-cancel-icon,
    .shepherd-element .shepherd-cancel-icon {
        color: #94a3b8 !important;
        font-size: 1.4rem !important;
        padding: 0.25rem !important;
        line-height: 1 !important;
    }

    .shepherd-theme .shepherd-text,
    .shepherd-element .shepherd-text {
        padding: 0.5rem 1.25rem 0.75rem !important;
        font-size: 0.875rem !important;
        line-height: 1.6 !important;
        color: #475569 !important;
    }

    .dark .shepherd-theme .shepherd-text,
    .dark .shepherd-element .shepherd-text {
        color: #cbd5e1 !important;
    }

    .shepherd-theme .shepherd-footer,
    .shepherd-element .shepherd-footer {
        padding: 0.75rem 1.25rem 1.25rem !important;
        background: transparent !important;
        border-top: 1px solid rgba(226, 232, 240, 0.6) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 0.5rem !important;
    }

    .dark .shepherd-theme .shepherd-footer,
    .dark .shepherd-element .shepherd-footer {
        border-top-color: rgba(255, 255, 255, 0.08) !important;
    }

    .shepherd-button {
        border-radius: 9999px !important;
        font-weight: 700 !important;
        font-size: 0.8125rem !important;
        padding: 0.5rem 1.1rem !important;
        cursor: pointer !important;
    }

    .shepherd-button-primary {
        background: #F47920 !important;
        color: #ffffff !important;
        border: none !important;
    }

    .shepherd-button-secondary {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #e2e8f0 !important;
    }

    .dark .shepherd-button-secondary {
        background-color: #1e293b !important;
        color: #cbd5e1 !important;
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    .shepherd-target.shepherd-enabled {
        animation: shepherdAiGlow 2s infinite ease-in-out !important;
        border-radius: 1rem !important;
        z-index: 10000 !important;
        position: relative;
    }
</style>
<script>
    function startAiTour() {
        if (typeof Shepherd === 'undefined') return;

        const tour = new Shepherd.Tour({
            useModalOverlay: true,
            defaultStepOptions: {
                classes: 'shepherd-element shepherd-theme',
                scrollTo: { behavior: 'smooth', block: 'center' },
                cancelIcon: { enabled: true }
            }
        });

        const aiSteps = [
            {
                id: 'step-1',
                num: 1,
                icon: '💬',
                title: @js(__('Buka Layanan Asisten ALEX')),
                text: @js(__('Klik tombol di pojok kanan bawah untuk membuka jendela percakapan asisten ALEX.')),
                attachTo: { element: '#tour-chatbot-button', on: 'left' }
            },
            {
                id: 'step-2',
                num: 2,
                icon: '💡',
                title: @js(__('Pilihan Pertanyaan')),
                text: @js(__('Pilih salah satu saran pertanyaan untuk memeriksa status PO, stok barang, atau panduan pengambilan.')),
                attachTo: { element: '#tour-chatbot-suggestions', on: 'top' }
            },
            {
                id: 'step-3',
                num: 3,
                icon: '🔍',
                title: @js(__('Pencarian Manual')),
                text: @js(__('Ketikkan nomor Purchase Order (PO), nomor Surat Jalan (DO), Stock Number, atau nomor MIR di sini lalu tekan Enter.')),
                attachTo: { element: '#tour-chatbot-input', on: 'top' }
            },
            {
                id: 'step-4',
                num: 4,
                icon: '📄',
                title: @js(__('Pengecekan Status Dokumen')),
                text: @js(__('ALEX akan memeriksa data di sistem Receiving dan menampilkan status dokumen Anda di sini.')),
                attachTo: { element: '#tour-chatbot-window', on: 'left' }
            }
        ];

        const totalSteps = aiSteps.length;
        const stepLabel = @js(__('Langkah'));
        const fromLabel = @js(__('dari'));

        const makeHeaderHtml = (step) => {
            const percent = Math.round((step.num / totalSteps) * 100);
            return `
                <div class="flex items-center justify-between w-full mb-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-100 dark:bg-orange-500/20 text-[#F47920] text-[11px] font-bold uppercase tracking-wider">
                        ${stepLabel} ${step.num} ${fromLabel} ${totalSteps}
                    </span>
                    <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500">${percent}%</span>
                </div>
                <div class="flex items-center gap-2 text-[#10141A] dark:text-white font-extrabold text-sm sm:text-base mt-1">
                    <span>${step.icon}</span>
                    <span>${step.title}</span>
                </div>
            `;
        };

        const makeTextHtml = (step) => {
            const percent = Math.round((step.num / totalSteps) * 100);
            return `
                <div class="w-full h-1 bg-slate-100 dark:bg-slate-800 rounded-full mb-3 overflow-hidden">
                    <div class="h-full bg-[#F47920] rounded-full transition-all duration-300" style="width: ${percent}%"></div>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed m-0">${step.text}</p>
            `;
        };

        tour.addStep({
            id: aiSteps[0].id,
            title: makeHeaderHtml(aiSteps[0]),
            text: makeTextHtml(aiSteps[0]),
            attachTo: aiSteps[0].attachTo,
            buttons: [
                {
                    text: @js(__('Buka Chat & Lanjut →')),
                    classes: 'shepherd-button-primary',
                    action: function() {
                        const chatBtn = document.querySelector('#tour-chatbot-button button');
                        const chatWindow = document.querySelector('#tour-chatbot-window');
                        if (chatBtn && chatWindow && chatWindow.style.display === 'none') {
                            chatBtn.click();
                            let attempts = 0;
                            const checkExist = setInterval(() => {
                                attempts++;
                                if (chatWindow.style.display !== 'none') {
                                    clearInterval(checkExist);
                                    setTimeout(() => tour.next(), 450);
                                } else if (attempts > 50) {
                                    clearInterval(checkExist);
                                    tour.next();
                                }
                            }, 100);
                        } else {
                            tour.next();
                        }
                    }
                }
            ]
        });

        tour.addStep({
            id: aiSteps[1].id,
            title: makeHeaderHtml(aiSteps[1]),
            text: makeTextHtml(aiSteps[1]),
            attachTo: aiSteps[1].attachTo,
            buttons: [
                {
                    text: @js(__('← Kembali')),
                    classes: 'shepherd-button-secondary',
                    action: function() {
                        const chatBtn = document.querySelector('#tour-chatbot-button button');
                        const chatWindow = document.querySelector('#tour-chatbot-window');
                        if (chatBtn && chatWindow && chatWindow.style.display !== 'none') {
                            chatBtn.click();
                            let attempts = 0;
                            const checkExist = setInterval(() => {
                                attempts++;
                                if (chatWindow.style.display === 'none') {
                                    clearInterval(checkExist);
                                    setTimeout(() => tour.back(), 450);
                                } else if (attempts > 50) {
                                    clearInterval(checkExist);
                                    tour.back();
                                }
                            }, 100);
                        } else {
                            tour.back();
                        }
                    }
                },
                { text: @js(__('Lanjut →')), classes: 'shepherd-button-primary', action: tour.next }
            ]
        });

        tour.addStep({
            id: aiSteps[2].id,
            title: makeHeaderHtml(aiSteps[2]),
            text: makeTextHtml(aiSteps[2]),
            attachTo: aiSteps[2].attachTo,
            buttons: [
                { text: @js(__('← Kembali')), classes: 'shepherd-button-secondary', action: tour.back },
                { text: @js(__('Lanjut →')), classes: 'shepherd-button-primary', action: tour.next }
            ]
        });

        tour.addStep({
            id: aiSteps[3].id,
            title: makeHeaderHtml(aiSteps[3]),
            text: makeTextHtml(aiSteps[3]),
            attachTo: aiSteps[3].attachTo,
            buttons: [
                { text: @js(__('← Kembali')), classes: 'shepherd-button-secondary', action: tour.back },
                { text: @js(__('Selesai')), classes: 'shepherd-button-primary !bg-emerald-600 hover:!bg-emerald-700', action: tour.complete }
            ]
        });

        setTimeout(() => tour.start(), 300);
    }
    window.startAiTour = startAiTour;

    (function checkAutoStartAiTour() {
        const params = new URLSearchParams(window.location.search);
        if (params.get('tour') === 'ai') {
            params.delete('tour');
            const cleanUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
            window.history.replaceState({}, '', cleanUrl);
            setTimeout(() => startAiTour(), 400);
        }
    })();
</script>

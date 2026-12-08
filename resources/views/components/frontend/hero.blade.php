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
@endphp

<!-- Background Texture -->
    <div class="absolute inset-0 z-0 bg-[radial-gradient(#1e293b_1px,transparent_1px)] bg-size-[24px_24px] opacity-15 dark:opacity-10"></div>


    <!-- Animated Glassmorphism Blobs -->
    <div class="absolute top-0 right-0 z-0 w-full h-full overflow-hidden pointer-events-none">
        <!-- Top Right Navy Glow -->
        <div class="absolute -top-[10%] -right-[5%] w-[50%] h-[60%] rounded-full bg-gradient-to-bl from-[#0A4F86]/35 via-[#0A4F86]/10 to-transparent blur-[130px] animate-pulse" style="animation-duration: 4s;"></div>
        <!-- Bottom Left Orange Glow -->
        <div class="absolute -bottom-[10%] -left-[10%] w-[40%] h-[50%] rounded-full bg-gradient-to-tr from-[#F47920]/25 via-[#F47920]/5 to-transparent blur-[130px] animate-pulse" style="animation-duration: 5s; animation-delay: 2s;"></div>
        <!-- Center Subtle Blue -->
        <div class="absolute top-[30%] left-[30%] w-[30%] h-[40%] rounded-full bg-[#0A4F86]/15 blur-[160px]"></div>
    </div>
<section class="relative z-10 flex items-center justify-center min-h-[85vh] pt-28 pb-12">
        <div class="container mx-auto px-5 md:px-12 lg:px-24 flex flex-col-reverse lg:flex-row items-center gap-12 lg:gap-14">

            <!-- Left Column: Text & CTA -->
            <div class="w-full lg:w-5/12 flex flex-col items-start text-left mt-6 lg:mt-0">
                <!-- Apple-Style Pill Status Badge -->
                <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-black/[0.04] dark:bg-white/[0.06] border border-black/[0.06] dark:border-white/[0.08] backdrop-blur-xl text-xs font-semibold text-slate-800 dark:text-slate-200 mb-6 sm:mb-7 shadow-xs">
                    <span class="relative flex w-2 h-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F47920] opacity-75"></span>
                        <span class="relative inline-flex rounded-full w-2 h-2 bg-[#F47920]"></span>
                    </span>
                    <span class="tracking-tight">{{ __('Kompartemen Manajemen Logistik • PT Pupuk Kalimantan Timur') }}</span>
                </div>

                <h1 class="text-4xl sm:text-5xl md:text-6xl font-extrabold leading-[1.08] text-slate-900 dark:text-white mb-5 tracking-[-0.035em]">
                    {{ __('Pusat Layanan') }} <br class="hidden sm:block">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#0054A6] via-[#0A66C2] to-[#F47920] dark:from-[#60A5FA] dark:via-[#F47920] dark:to-[#ff9b52] relative inline-block">
                        {{ __('Departemen PP&P') }}
                    </span>
                </h1>

                <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 mb-6 max-w-lg leading-relaxed font-normal">
                    {{ __('Layanan terpadu tiga unit kerja — Perencanaan, Penerimaan (Receiving), dan Pergudangan — beserta Identifikasi & Standarisasi Material (ISM) dan Vendor Management.') }}
                </p>

                <!-- 3 Unit Kerja Departemen PP&P Quick Pills -->
                <div class="flex flex-wrap items-center gap-2 mb-7">
                    <a href="#unit-ppp" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#0054A6]/10 text-[#0054A6] dark:text-sky-300 border border-[#0054A6]/20 hover:bg-[#0054A6]/20 transition-all duration-200 active:scale-95">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0054A6] dark:bg-sky-400"></span>
                        <span>01. {{ __('Perencanaan') }}</span>
                    </a>
                    <a href="#unit-ppp" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#F47920]/10 text-[#F47920] dark:text-orange-300 border border-[#F47920]/25 hover:bg-[#F47920]/20 transition-all duration-200 active:scale-95">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                        <span>02. {{ __('Unit Receiving') }}</span>
                    </a>
                    <a href="#unit-ppp" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/20 transition-all duration-200 active:scale-95">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>03. {{ __('Pergudangan') }}</span>
                    </a>
                </div>

                <!-- Uiverse-Enhanced Primary & Secondary Actions -->
                @php
                    $heroUser = auth()->user();
                    $heroPortalService = app(\App\Services\PortalAccessService::class);
                    $heroPrimaryUrl = $heroUser instanceof \App\Models\User
                        ? $heroPortalService->resolvePostLoginUrl($heroUser)
                        : url('/portal/login');
                @endphp
                <div class="flex flex-col sm:flex-row items-center gap-3.5 w-full sm:w-auto">
                    <a href="{{ $heroPrimaryUrl }}"
                        class="uiverse-cta-btn w-full sm:w-auto px-8 py-3.5 text-sm sm:text-base rounded-full">
                        <span>{{ __('Masuk Dashboard') }}</span>
                        <svg class="uiverse-arrow w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                    </a>
                    <a href="{{ route('frontend.list-material') }}" wire:navigate 
                       class="uiverse-outline-btn w-full sm:w-auto px-7 py-3.5 text-sm sm:text-base text-slate-800 dark:text-slate-100 rounded-full">
                        <span>{{ __('Daftar PD & Non-Stock') }}</span>
                    </a>
                </div>

                <!-- Material Types Tiles (Uiverse Interactive Spotlight Cards) -->
                <div class="mt-8 sm:mt-10 w-full max-w-lg">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-3">
                        {{ __('Tipe Material SAP (MTART)') }}
                    </p>
                    <div class="grid grid-cols-5 gap-2 sm:gap-2.5">
                        <!-- ZSP -->
                        <div class="glass-panel uiverse-card p-2.5 sm:p-3 text-center rounded-2xl overflow-hidden">
                            <span class="text-xs sm:text-sm font-extrabold text-[#F47920] block tracking-tight">ZSP</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-500 dark:text-slate-400 font-medium block truncate">{{ __('Sparepart') }}</span>
                        </div>
                        <!-- ZRM -->
                        <div class="glass-panel uiverse-card p-2.5 sm:p-3 text-center rounded-2xl overflow-hidden">
                            <span class="text-xs sm:text-sm font-extrabold text-emerald-600 dark:text-emerald-400 block tracking-tight">ZRM</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-500 dark:text-slate-400 font-medium block truncate">{{ __('Raw Mat.') }}</span>
                        </div>
                        <!-- ZPM -->
                        <div class="glass-panel uiverse-card p-2.5 sm:p-3 text-center rounded-2xl overflow-hidden">
                            <span class="text-xs sm:text-sm font-extrabold text-purple-600 dark:text-purple-400 block tracking-tight">ZPM</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-500 dark:text-slate-400 font-medium block truncate">{{ __('Packaging') }}</span>
                        </div>
                        <!-- ZSM -->
                        <div class="glass-panel uiverse-card p-2.5 sm:p-3 text-center rounded-2xl overflow-hidden">
                            <span class="text-xs sm:text-sm font-extrabold text-[#0A4F86] dark:text-sky-400 block tracking-tight">ZSM</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-500 dark:text-slate-400 font-medium block truncate">{{ __('Support') }}</span>
                        </div>
                        <!-- ZFP -->
                        <div class="glass-panel uiverse-card p-2.5 sm:p-3 text-center rounded-2xl overflow-hidden">
                            <span class="text-xs sm:text-sm font-extrabold text-amber-600 dark:text-amber-400 block tracking-tight">ZFP</span>
                            <span class="text-[9px] sm:text-[10px] text-slate-500 dark:text-slate-400 font-medium block truncate">{{ __('Finish Prod.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Dashboard Illustration -->
            <div class="w-full lg:w-7/12 relative mt-4 md:mt-0">
                <div class="relative w-full max-w-full sm:max-w-2xl xl:max-w-3xl mx-auto px-2 sm:px-0">
                    
                    <!-- Dark Glass Dashboard Frame -->
                    <div class="relative glass-panel sm:rounded-[2rem] overflow-hidden flex flex-col transform perspective-1000 rotate-y-[-5deg] rotate-x-[2deg] transition-transform hover:rotate-y-0 hover:rotate-x-0 duration-700">
                        <!-- Header Bar -->
                        <div class="h-10 sm:h-14 bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10 flex items-center px-4 sm:px-6 gap-2">
                            <div class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-red-500/80"></div>
                            <div class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-amber-500/80"></div>
                            <div class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-green-500/80"></div>
                            <div class="hidden sm:flex ml-4 px-4 py-1.5 rounded-lg bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 items-center gap-3 w-56">
                                <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                <div class="w-full h-1.5 bg-white/10 rounded-full"></div>
                            </div>
                        </div>

                        <!-- Dashboard Content -->
                        <div class="p-4 sm:p-6 lg:p-7 flex-1 flex flex-col gap-3.5 sm:gap-5 bg-linear-to-b from-transparent to-black/20">
                            <!-- Top Stats (Data Aktual Sistem with Spring Rolling Counters) -->
                            <div class="grid grid-cols-3 gap-2.5 sm:gap-3.5 md:gap-4"
                                 x-data="{
                                     count1: 0,
                                     count2: 0,
                                     count3: 0,
                                     target1: {{ $totalItemsCount }},
                                     target2: {{ $grsCount }},
                                     target3: {{ $pendingQcCount }},
                                     duration: 1200,
                                     init() {
                                         let startTime = null;
                                         const step = (timestamp) => {
                                             if (!startTime) startTime = timestamp;
                                             const progress = Math.min((timestamp - startTime) / this.duration, 1);
                                             const ease = 1 - Math.pow(1 - progress, 3);
                                             this.count1 = Math.floor(ease * this.target1);
                                             this.count2 = Math.floor(ease * this.target2);
                                             this.count3 = Math.floor(ease * this.target3);
                                             if (progress < 1) {
                                                 window.requestAnimationFrame(step);
                                             } else {
                                                 this.count1 = this.target1;
                                                 this.count2 = this.target2;
                                                 this.count3 = this.target3;
                                             }
                                         };
                                         window.requestAnimationFrame(step);
                                     }
                                 }">
                                <div class="h-24 sm:h-28 md:h-30 lg:h-32 rounded-2xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-3 sm:p-3.5 lg:p-4 xl:p-4.5 flex flex-col justify-between relative overflow-hidden isolate transition-all duration-300 hover:-translate-y-1 hover:shadow-lg [transform:translateZ(0)]">
                                    <!-- Smooth circular radial glow (zero square blur artifacts) -->
                                    <div class="absolute inset-0 rounded-2xl bg-[radial-gradient(circle_at_top_right,rgba(10,79,134,0.35)_0%,transparent_65%)] pointer-events-none"></div>
                                    <div class="relative z-10">
                                        <div class="text-base xs:text-lg sm:text-xl md:text-2xl lg:text-2xl xl:text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight leading-tight tabular-nums truncate" x-text="count1.toLocaleString()">{{ number_format($totalItemsCount) }}</div>
                                        <div class="w-7 sm:w-10 lg:w-12 h-1 sm:h-1.5 mt-1.5 sm:mt-2 rounded-full bg-[#0A4F86]"></div>
                                    </div>
                                    <p class="relative z-10 text-[10px] sm:text-xs lg:text-xs xl:text-sm text-slate-500 dark:text-slate-400 font-medium truncate leading-tight mt-1 sm:mt-0">{{ __('Total Item DO') }}</p>
                                </div>
                                <div class="h-24 sm:h-28 md:h-30 lg:h-32 rounded-2xl bg-[#F47920]/10 border border-[#F47920]/30 p-3 sm:p-3.5 lg:p-4 xl:p-4.5 flex flex-col justify-between relative overflow-hidden isolate shadow-[inset_0_0_20px_rgba(244,121,32,0.1)] transition-all duration-300 hover:-translate-y-1 hover:shadow-lg [transform:translateZ(0)]">
                                    <!-- Smooth circular radial glow (zero square blur artifacts) -->
                                    <div class="absolute inset-0 rounded-2xl bg-[radial-gradient(circle_at_top_right,rgba(244,121,32,0.35)_0%,transparent_65%)] pointer-events-none"></div>
                                    <div class="relative z-10">
                                        <div class="text-base xs:text-lg sm:text-xl md:text-2xl lg:text-2xl xl:text-3xl font-extrabold text-[#F47920] tracking-tight leading-tight tabular-nums truncate" x-text="count2.toLocaleString()">{{ number_format($grsCount) }}</div>
                                        <div class="w-7 sm:w-10 lg:w-12 h-1 sm:h-1.5 mt-1.5 sm:mt-2 rounded-full bg-[#F47920]"></div>
                                    </div>
                                    <p class="relative z-10 text-[10px] sm:text-xs lg:text-xs xl:text-sm text-[#F47920] font-medium truncate leading-tight mt-1 sm:mt-0">{{ __('DO Sudah GRS') }}</p>
                                </div>
                                <div class="h-24 sm:h-28 md:h-30 lg:h-32 rounded-2xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-3 sm:p-3.5 lg:p-4 xl:p-4.5 flex flex-col justify-between relative overflow-hidden isolate shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg [transform:translateZ(0)]">
                                    <!-- Smooth circular radial glow (zero square blur artifacts) -->
                                    <div class="absolute inset-0 rounded-2xl bg-[radial-gradient(circle_at_top_right,rgba(100,116,139,0.25)_0%,transparent_65%)] pointer-events-none"></div>
                                    <div class="relative z-10">
                                        <div class="text-base xs:text-lg sm:text-xl md:text-2xl lg:text-2xl xl:text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight leading-tight tabular-nums truncate" x-text="count3.toLocaleString()">{{ number_format($pendingQcCount) }}</div>
                                        <div class="w-7 sm:w-10 lg:w-12 h-1 sm:h-1.5 mt-1.5 sm:mt-2 rounded-full bg-slate-600 dark:bg-slate-400"></div>
                                    </div>
                                    <p class="relative z-10 text-[10px] sm:text-xs lg:text-xs xl:text-sm text-slate-500 dark:text-slate-400 font-medium truncate leading-tight mt-1 sm:mt-0">{{ __('Proses / QC') }}</p>
                                </div>
                            </div>

                            <!-- 3-Unit Operational Pulse Strip (Perencanaan, Receiving, Pergudangan) -->
                            <div class="flex-1 glass-panel p-4 sm:p-5 flex flex-col justify-between gap-3.5 relative overflow-hidden select-none">
                                <div class="absolute bottom-0 left-0 w-full h-1/2 bg-linear-to-t from-[#0A4F86]/15 to-transparent pointer-events-none"></div>

                                <div class="flex items-center justify-between gap-2 relative z-10">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                        {{ __('Rantai Operasional 3 Unit PP&P') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#0054A6]/10 dark:bg-sky-400/15 text-[#0054A6] dark:text-sky-300 border border-[#0054A6]/20">
                                        {{ __('Terintegrasi SAP') }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-3 gap-2.5 relative z-10">
                                    <div class="rounded-xl p-3 bg-white/80 dark:bg-white/[0.04] border border-[#0054A6]/20">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            <span class="w-2 h-2 rounded-full bg-[#0054A6] dark:bg-sky-400"></span>
                                            <span class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-sky-300 truncate">{{ __('Perencanaan') }}</span>
                                        </div>
                                        <div class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white tabular-nums">
                                            {{ number_format($planningActivePrCount) }}
                                        </div>
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                                            {{ __('PR Aktif') }} &middot; {{ number_format($planningMaterialCount) }} {{ __('Komoditas') }}
                                        </div>
                                    </div>

                                    <div class="rounded-xl p-3 bg-white/80 dark:bg-white/[0.04] border border-[#F47920]/25">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            <span class="w-2 h-2 rounded-full bg-[#F47920]"></span>
                                            <span class="text-[10px] font-bold uppercase text-[#F47920] truncate">{{ __('Receiving') }}</span>
                                        </div>
                                        <div class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white tabular-nums">
                                            {{ number_format($grsCount) }}
                                        </div>
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                                            {{ __('GRS Terbit & QC Aktif') }}
                                        </div>
                                    </div>

                                    <div class="rounded-xl p-3 bg-white/80 dark:bg-white/[0.04] border border-emerald-500/25">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                            <span class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300 truncate">{{ __('Pergudangan') }}</span>
                                        </div>
                                        <div class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white tabular-nums">
                                            {{ number_format($warehouseTransmittalCount) }}
                                        </div>
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                                            {{ __('Transmittal ke Gudang') }}
                                        </div>
                                    </div>
                                </div>

                                <!-- End-to-End Flow Mini Bar -->
                                <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-slate-200/70 dark:border-white/10 text-[10px] font-semibold text-slate-500 dark:text-slate-400 relative z-10">
                                    <span class="truncate text-[#0054A6] dark:text-sky-300">MR/SR &rarr; OE &rarr; PR</span>
                                    <span>&bull;</span>
                                    <span class="truncate text-[#F47920]">PO &rarr; QC &rarr; GRS/SA</span>
                                    <span>&bull;</span>
                                    <span class="truncate text-emerald-600 dark:text-emerald-400">Storage &rarr; GI/MIR</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floating Glass Widget 1 (Informational Badge) -->
                    <div class="absolute -bottom-5 left-0 sm:-bottom-8 sm:-left-10 glass-panel px-3.5 py-2.5 sm:px-4 sm:py-3.5 rounded-2xl flex items-center gap-3 pointer-events-none select-none opacity-95">
                        <div class="flex h-9 w-9 sm:h-11 sm:w-11 items-center justify-center rounded-xl bg-slate-100 dark:bg-white/10 border border-slate-200/80 dark:border-white/15 text-[#0A4F86] dark:text-slate-200">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="pr-1 sm:pr-2">
                            <p class="text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 tracking-wide">{{ __('SAP & ProcureX') }}</p>
                            <p class="text-[10px] sm:text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Sinkronisasi Data Logistik') }}</p>
                        </div>
                    </div>

                    <!-- Floating Glass Widget 2 (Informational Badge) -->
                    <div class="absolute -top-5 right-2 sm:top-8 sm:-right-8 glass-panel px-3.5 py-2.5 sm:px-5 sm:py-3 rounded-2xl flex items-center gap-2.5 z-20 pointer-events-none select-none opacity-95">
                        <div class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-emerald-500/80"></div>
                        <p class="text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 tracking-wide">{{ __('Data 3 Unit PP&P Terpusat') }}</p>
                    </div>

                </div>
            </div>
        </div>

        <!-- AI Notification Modal -->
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
             }" 
             x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4 sm:p-0" x-transition.opacity style="display: none;">
            <div @click.away="closeModal()" class="bg-white dark:bg-slate-800 rounded-3xl p-4 sm:p-8 max-w-lg w-full mx-auto shadow-2xl relative border border-slate-200 dark:border-slate-700 max-h-[85vh] sm:max-h-[90vh] overflow-y-auto scrollbar-thin scrollbar-thumb-slate-300 dark:scrollbar-thumb-slate-600" x-transition.scale.origin.bottom>
                <!-- Close Button -->
                <button @click="closeModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
                
                <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                    @if($aiSettingActive)
                        <div class="w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center text-green-600 dark:text-green-400">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-800 dark:text-white">{{ __('Asisten ALEX Aktif') }}</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-sm">{{ __('Layanan asisten ALEX sudah dapat digunakan') }}</p>
                        </div>
                    @else
                        <div class="w-12 h-12 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center text-amber-600 dark:text-amber-400">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-800 dark:text-white">{{ __('Asisten ALEX Sedang Maintenance') }}</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-sm">{{ __('Sedang dalam masa pemeliharaan sistem') }}</p>
                        </div>
                    @endif
                </div>

                <div class="text-slate-600 dark:text-slate-300 mb-6 sm:mb-8 leading-relaxed">
                    @if($aiSettingActive)
                        <p class="text-sm sm:text-base">{{ __('Layanan ALEX Asisten Receiving PT Pupuk Kalimantan Timur aktif untuk membantu pengecekan status PO/DO dan informasi pengambilan barang di gudang.') }}</p>

                        <div class="mt-4 sm:mt-6 relative group overflow-hidden rounded-2xl isolate [transform:translateZ(0)]">
                            <!-- Animated Glow Background -->
                            <div class="absolute inset-0 bg-gradient-to-r from-[#F47920]/20 via-amber-400/20 to-[#0A4F86]/20 blur-xl group-hover:blur-2xl transition-all duration-500"></div>
                            
                            <div class="relative p-5 sm:p-6 bg-white/80 dark:bg-slate-800/80 backdrop-blur-xl border border-slate-200/80 dark:border-white/10 flex flex-col items-center justify-center text-center rounded-2xl shadow-xl">
                                <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gradient-to-br from-[#F47920]/20 to-orange-500/5 border border-[#F47920]/30 rounded-2xl flex items-center justify-center mb-3 transform group-hover:scale-110 group-hover:rotate-6 transition-all duration-300 shadow-inner">
                                    <svg class="w-6 h-6 sm:w-7 sm:h-7 text-[#F47920]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <h4 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white mb-1.5 tracking-tight">{{ __('Panduan Penggunaan Sistem') }}</h4>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mb-4 max-w-sm leading-relaxed font-medium">
                                    {{ __('Ikuti panduan 4 langkah untuk mengetahui cara melacak status PO, surat jalan DO, dan informasi material.') }}
                                </p>
                                
                                <div class="grid grid-cols-2 gap-2 w-full max-w-xs mb-4 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                    <div class="flex items-center gap-1.5 p-2 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                                        <span>🤖</span> <span>{{ __('Tanya ALEX') }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 p-2 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                                        <span>⚡</span> <span>{{ __('Saran Cepat') }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 p-2 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                                        <span>🔎</span> <span>{{ __('Ketik No. PO') }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 p-2 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                                        <span>🎯</span> <span>{{ __('Status Gudang') }}</span>
                                    </div>
                                </div>

                                <button @click="closeModal(); startAiTour()" class="flex items-center justify-center w-full sm:w-auto gap-2.5 px-6 py-3 bg-gradient-to-r from-[#F47920] to-[#BE5A27] hover:from-orange-500 hover:to-orange-700 text-white text-xs sm:text-sm font-black rounded-xl shadow-[0_8px_20px_-6px_rgba(244,121,32,0.6)] hover:shadow-[0_12px_25px_-6px_rgba(244,121,32,0.8)] transition-all hover:-translate-y-0.5 active:scale-95 cursor-pointer">
                                    <span>{{ __('Mulai Panduan ALEX (4 Langkah)') }}</span>
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </button>
                            </div>
                        </div>
                    @else
                        <p class="text-sm sm:text-base">{{ __('Layanan asisten ALEX saat ini sedang dalam pemeliharaan. Anda tetap dapat memeriksa status kedatangan barang melalui menu Daftar Material (PD & Non-Stock) atau mengajukan Pengambilan Barang (MIR).') }}</p>
                    @endif
                </div>

                <button @click="closeModal()" class="w-full py-3 px-4 bg-slate-800 hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600 text-white font-bold rounded-xl transition-colors">
                    {{ __('Mengerti') }}
                </button>
            </div>
        </div>
    </section>

    <!-- Shepherd.js for Interactive Tour -->
    <link rel="stylesheet" href="https://unpkg.com/shepherd.js@11.0.1/dist/css/shepherd.css"/>
    <script src="https://unpkg.com/shepherd.js@11.0.1/dist/js/shepherd.min.js"></script>
    <style>
        /* Custom styling untuk Shepherd.js konsisten dengan form */
        @keyframes shepherdPop {
            0% { opacity: 0; transform: scale(0.92) translateY(12px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }

        @keyframes shepherdAiGlow {
            0%, 100% {
                box-shadow: 0 0 0 4px rgba(244, 121, 32, 0.45), 0 0 25px rgba(244, 121, 32, 0.25) !important;
            }
            50% {
                box-shadow: 0 0 0 6px rgba(244, 121, 32, 0.75), 0 0 40px rgba(244, 121, 32, 0.45) !important;
            }
        }

        .shepherd-theme,
        .shepherd-element {
            background: rgba(255, 255, 255, 0.98) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border-radius: 1.5rem !important;
            border: 1px solid rgba(244, 121, 32, 0.3) !important;
            box-shadow: 0 25px 50px -12px rgba(10, 79, 134, 0.25), 0 0 30px rgba(244, 121, 32, 0.12) !important;
            font-family: inherit !important;
            color: #334155 !important;
            max-width: 370px !important;
            z-index: 2147483647 !important;
            overflow: hidden !important;
            animation: shepherdPop 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
        }

        .dark .shepherd-theme,
        .dark .shepherd-element {
            background: rgba(15, 23, 42, 0.96) !important;
            border: 1px solid rgba(244, 121, 32, 0.35) !important;
            color: #f8fafc !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.75), 0 0 25px rgba(244, 121, 32, 0.2) !important;
        }

        .shepherd-theme .shepherd-arrow:before,
        .shepherd-element .shepherd-arrow:before {
            background: #ffffff !important;
            border: 1px solid rgba(244, 121, 32, 0.3) !important;
        }
        
        .dark .shepherd-theme .shepherd-arrow:before,
        .dark .shepherd-element .shepherd-arrow:before {
            background: #0f172a !important;
            border-color: rgba(244, 121, 32, 0.35) !important;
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
            font-weight: 900 !important;
            color: #0f172a !important;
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
            font-weight: 400 !important;
            transition: all 0.2s ease !important;
            padding: 0.25rem !important;
            border-radius: 0.5rem !important;
            line-height: 1 !important;
        }
        
        .shepherd-theme .shepherd-cancel-icon:hover,
        .shepherd-element .shepherd-cancel-icon:hover {
            color: #ef4444 !important;
            transform: rotate(90deg) scale(1.15) !important;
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

        /* Tombol */
        .shepherd-button {
            border-radius: 0.875rem !important;
            font-weight: 800 !important;
            font-size: 0.8125rem !important;
            padding: 0.55rem 1.15rem !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            cursor: pointer !important;
        }

        .shepherd-button:active {
            transform: scale(0.96) !important;
        }

        .shepherd-button-primary {
            background: linear-gradient(135deg, #F47920 0%, #BE5A27 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(244, 121, 32, 0.35) !important;
        }

        .shepherd-button-primary:hover {
            box-shadow: 0 6px 20px rgba(244, 121, 32, 0.5) !important;
            transform: translateY(-1px) !important;
        }

        .shepherd-button-secondary {
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            border: 1px solid #e2e8f0 !important;
        }
        
        .shepherd-button-secondary:hover {
            background-color: #e2e8f0 !important;
            color: #1e293b !important;
        }

        .dark .shepherd-button-secondary {
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }

        .dark .shepherd-button-secondary:hover {
            background-color: #334155 !important;
            color: #f8fafc !important;
        }

        /* Highlight Target */
        .shepherd-target.shepherd-enabled {
            animation: shepherdAiGlow 2s infinite ease-in-out !important;
            transition: all 0.3s ease;
            border-radius: 1rem !important;
            z-index: 10000 !important;
            position: relative;
        }

        @media (max-width: 640px) {
            .shepherd-theme,
            .shepherd-element {
                max-width: calc(100vw - 32px) !important; 
                margin: 0 auto !important;
            }
            .shepherd-theme .shepherd-header,
            .shepherd-element .shepherd-header { 
                padding: 1rem 1rem 0.5rem !important; 
            }
            .shepherd-theme .shepherd-text,
            .shepherd-element .shepherd-text { 
                padding: 0.5rem 1rem !important; 
            }
            .shepherd-theme .shepherd-footer,
            .shepherd-element .shepherd-footer { 
                padding: 0.5rem 1rem 1rem !important; 
            }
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
                    cancelIcon: {
                        enabled: true
                    }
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
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-100 dark:bg-orange-500/20 text-[#F47920] text-[11px] font-black uppercase tracking-wider">
                            ${stepLabel} ${step.num} ${fromLabel} ${totalSteps}
                        </span>
                        <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500">${percent}%</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-900 dark:text-white font-black text-sm sm:text-base mt-1">
                        <span class="text-base sm:text-lg">${step.icon}</span>
                        <span>${step.title}</span>
                    </div>
                `;
            };

            const makeTextHtml = (step) => {
                const percent = Math.round((step.num / totalSteps) * 100);
                return `
                    <div class="w-full h-1 bg-slate-100 dark:bg-slate-800 rounded-full mb-3 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-[#F47920] to-[#BE5A27] rounded-full transition-all duration-300" style="width: ${percent}%"></div>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-medium m-0">${step.text}</p>
                `;
            };

            // Step 1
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
                                chatBtn.click(); // Memicu pembukaan jendela
                                
                                let attempts = 0;
                                let checkExist = setInterval(() => {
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

            // Step 2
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
                                chatBtn.click(); // Tutup jendela
                                
                                let attempts = 0;
                                let checkExist = setInterval(() => {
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
                    {
                        text: @js(__('Lanjut →')),
                        classes: 'shepherd-button-primary',
                        action: tour.next
                    }
                ]
            });

            // Step 3
            tour.addStep({
                id: aiSteps[2].id,
                title: makeHeaderHtml(aiSteps[2]),
                text: makeTextHtml(aiSteps[2]),
                attachTo: aiSteps[2].attachTo,
                buttons: [
                    {
                        text: @js(__('← Kembali')),
                        classes: 'shepherd-button-secondary',
                        action: tour.back
                    },
                    {
                        text: @js(__('Lanjut →')),
                        classes: 'shepherd-button-primary',
                        action: tour.next
                    }
                ]
            });

            // Step 4
            tour.addStep({
                id: aiSteps[3].id,
                title: makeHeaderHtml(aiSteps[3]),
                text: makeTextHtml(aiSteps[3]),
                attachTo: aiSteps[3].attachTo,
                buttons: [
                    {
                        text: @js(__('← Kembali')),
                        classes: 'shepherd-button-secondary',
                        action: tour.back
                    },
                    {
                        text: @js(__('Selesai ✨')),
                        classes: 'shepherd-button-primary !bg-emerald-600 hover:!bg-emerald-700',
                        action: tour.complete
                    }
                ]
            });
            
            // Handle cleanup saat ditutup atau selesai
            const closeTour = () => {
                const chatBtn = document.querySelector('#tour-chatbot-button button');
                const chatWindow = document.querySelector('#tour-chatbot-window');
                if (chatBtn && chatWindow && chatWindow.style.display !== 'none') {
                    // Chatbot dibiarkan terbuka agar user bisa langsung menggunakan
                }
            };
            
            tour.on('cancel', closeTour);
            tour.on('complete', closeTour);

            setTimeout(() => {
                tour.start();
            }, 300);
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
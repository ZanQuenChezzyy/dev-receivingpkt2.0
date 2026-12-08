<footer class="relative z-10 pt-16 pb-12 mt-auto border-t border-black/[0.06] dark:border-white/[0.06] bg-slate-100/60 dark:bg-[#070e18]/85 backdrop-blur-2xl overflow-hidden">
    <!-- PKT Pattern Watermark in Footer -->
    <div class="absolute -right-12 -bottom-12 w-72 h-72 pointer-events-none opacity-10 dark:opacity-5 overflow-hidden select-none">
        <img :src="isDark ? '{{ asset('images/pattern/pkt-pattern-white.png') }}' : '{{ asset('images/pattern/pkt-pattern-dark.png') }}'" 
            alt="PKT Pattern" 
            class="w-full h-full object-contain object-bottom-right">
    </div>

    <div class="container mx-auto px-5 md:px-12 lg:px-24 relative z-10">
        <!-- Top Section: Brand & Navigation -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pb-12 border-b border-black/[0.06] dark:border-white/[0.06]">
            <!-- Brand Info (Col 5) -->
            <div class="lg:col-span-5 space-y-4">
                <a href="/" wire:navigate class="inline-flex items-center gap-3 transition-opacity hover:opacity-85">
                    {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PORTAL, 'md') !!}
                </a>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed font-normal">
                    {{ __('Sistem Informasi Terpadu Departemen Perencanaan, Penerimaan & Pergudangan (Dept. PP&P) — Kompartemen Manajemen Logistik PT Pupuk Kalimantan Timur.') }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ __('Semua Layanan Sistem Beroperasi Normal') }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick Links (Col 4) -->
            <div class="lg:col-span-4 space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">{{ __('Navigasi 3 Unit & Layanan') }}</h4>
                <div class="grid grid-cols-2 gap-2 text-xs font-medium">
                    <a href="/#unit-ppp" class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ __('Gerbang 3 Unit PP&P') }}</a>
                    <a href="{{ route('frontend.planning.clarifications') }}" class="text-slate-500 dark:text-slate-400 hover:text-[#0054A6] dark:hover:text-white transition-colors">{{ __('Klarifikasi User') }}</a>
                    <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ __('Lacak PO Vendor') }}</a>
                    <a href="{{ route('frontend.mir.create') }}" wire:navigate class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ __('Pengambilan (MIR)') }}</a>
                    <a href="{{ route('frontend.list-material') }}" wire:navigate class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ __('Material PD') }}</a>
                    <a href="{{ route('frontend.list-material', ['activeTab' => 'NONSTOCK']) }}" wire:navigate class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ __('Material Non-Stock') }}</a>
                    @auth
                        <a href="/#alur-proses" class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ __('SOP Receiving') }}</a>
                    @endauth
                    <a href="{{ auth()->check() ? app(\App\Services\PortalAccessService::class)->resolvePostLoginUrl(auth()->user()) : url('/portal/login') }}" class="text-slate-500 dark:text-slate-400 hover:text-[#F47920] dark:hover:text-white transition-colors">{{ auth()->check() ? __('Dashboard Portal') : __('Login Portal PP&P') }}</a>
                </div>
            </div>

            <!-- Unit Kerja & Kontak Resmi (Col 3) -->
            <div class="lg:col-span-3 space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">{{ __('Departemen PP&P • PKT') }}</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                    {{ __('Kompartemen Manajemen Logistik') }}<br>
                    PT Pupuk Kalimantan Timur<br>
                    Kota Bontang, Kalimantan Timur
                </p>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 space-y-1 pt-1">
                    <div>
                        <span class="font-semibold text-slate-600 dark:text-slate-300">{{ __('Vendor Management:') }}</span>
                        <a href="mailto:vendormgm@pupukkaltim.com" class="font-bold text-slate-700 dark:text-slate-200 hover:text-[#0054A6] dark:hover:text-sky-300">vendormgm@pupukkaltim.com</a>
                        <span class="block text-[10.5px]">Call Center: <strong class="text-slate-700 dark:text-slate-200">0811-5802-572</strong></span>
                    </div>
                    @auth
                        <div class="pt-1 border-t border-black/[0.05] dark:border-white/[0.06]">
                            <div>{{ __('Konfirmasi SA Jasa:') }} <a href="https://wa.me/6285752451225" target="_blank" rel="noopener" class="font-bold text-slate-700 dark:text-slate-200 hover:text-[#F47920]">+62 857-5245-1225</a></div>
                            <div>Email: <a href="mailto:receiving.jasa@pupukkaltim.com" class="font-bold text-slate-700 dark:text-slate-200 hover:text-[#F47920]">receiving.jasa@pupukkaltim.com</a></div>
                        </div>
                    @endauth
                </div>
                @php
                    $footerAiActive = false;
                    try {
                        $footerSetting = \App\Models\Setting::where('key', 'ai_system_active')->first();
                        $footerAiActive = $footerSetting ? $footerSetting->value === '1' : false;
                    } catch (\Throwable $e) {
                        $footerAiActive = false;
                    }
                @endphp
                <div class="pt-1">
                    @if ($footerAiActive)
                        <button type="button" onclick="if (typeof window.startAiTour === 'function' && window.Shepherd) { window.startAiTour(); } else { window.location.href = @js(route('home', ['tour' => 'ai'])); }" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F47920] hover:underline cursor-pointer">
                            <span>{{ __('Panduan Asisten ALEX (Online)') }}</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 dark:text-amber-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>{{ __('Asisten ALEX (Offline)') }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Bottom Copyright -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400 dark:text-slate-500">
            <p>
                &copy; {{ date('Y') }} Departemen Perencanaan, Penerimaan &amp; Pergudangan (PP&amp;P) • PT Pupuk Kalimantan Timur.
            </p>
            <div class="flex items-center gap-6 font-medium">
                <span>{{ __('Portal Terpadu Dept. PP&P v2.0') }}</span>
            </div>
        </div>
    </div>
</footer>

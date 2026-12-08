<footer class="relative z-10 mt-auto border-t border-black/[0.06] dark:border-white/[0.07] bg-white/85 dark:bg-[#151B24]/90 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pb-10 border-b border-black/[0.06] dark:border-white/[0.07]">
            <!-- Brand Info -->
            <div class="lg:col-span-5 space-y-3.5">
                <a href="/" wire:navigate class="inline-flex items-center gap-3 transition-opacity hover:opacity-85">
                    {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PORTAL, 'sm') !!}
                </a>
                <p class="text-xs sm:text-[13px] text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed">
                    {{ __('Sistem Informasi Terpadu Departemen Perencanaan, Penerimaan & Pergudangan (Dept. PP&P) — Kompartemen Manajemen Logistik PT Pupuk Kalimantan Timur.') }}
                </p>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>{{ __('Layanan Sistem Beroperasi Normal') }}</span>
                </div>
            </div>

            <!-- Navigation Links -->
            <div class="lg:col-span-4 space-y-3">
                <h4 class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">{{ __('Navigasi 3 Unit & Layanan') }}</h4>
                <div class="grid grid-cols-2 gap-y-2 gap-x-4 text-xs sm:text-[13px] font-medium">
                    <a href="/#unit-ppp" class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ __('3 Unit PP&P') }}</a>
                    <a href="{{ route('frontend.planning.clarifications') }}" class="text-slate-600 dark:text-slate-300 hover:text-[#0054A6] dark:hover:text-[#93C5FD] transition-colors">{{ __('Klarifikasi User') }}</a>
                    <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ __('Lacak PO Vendor') }}</a>
                    <a href="{{ route('frontend.mir.create') }}" wire:navigate class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ __('Pengambilan (MIR)') }}</a>
                    <a href="{{ route('frontend.list-material') }}" wire:navigate class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ __('Material PD') }}</a>
                    <a href="{{ route('frontend.list-material', ['activeTab' => 'NONSTOCK']) }}" wire:navigate class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ __('Material Non-Stock') }}</a>
                    @auth
                        <a href="/#alur-proses" class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ __('SOP Receiving') }}</a>
                    @endauth
                    <a href="{{ auth()->check() ? app(\App\Services\PortalAccessService::class)->resolvePostLoginUrl(auth()->user()) : url('/portal/login') }}" class="text-slate-600 dark:text-slate-300 hover:text-[#F47920] transition-colors">{{ auth()->check() ? __('Dashboard Portal') : __('Login Portal PP&P') }}</a>
                </div>
            </div>

            <!-- Official Contact -->
            <div class="lg:col-span-3 space-y-3">
                <h4 class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">{{ __('Kontak Resmi Dept. PP&P') }}</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    {{ __('Kompartemen Manajemen Logistik') }}<br>
                    PT Pupuk Kalimantan Timur, Bontang
                </p>
                <div class="text-xs text-slate-500 dark:text-slate-400 space-y-1.5">
                    <div>
                        <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ __('Vendor Management') }}</span>
                        <a href="mailto:vendormgm@pupukkaltim.com" class="font-semibold text-[#10141A] dark:text-slate-200 hover:text-[#0054A6] dark:hover:text-[#93C5FD]">vendormgm@pupukkaltim.com</a>
                        <span class="block text-[11px] tabular-nums">Call Center: <strong class="text-[#10141A] dark:text-slate-200">0811-5802-572</strong></span>
                    </div>
                    @auth
                        <div class="pt-1.5 border-t border-black/[0.06] dark:border-white/[0.07]">
                            <div>{{ __('Konfirmasi SA Jasa:') }} <a href="https://wa.me/6285752451225" target="_blank" rel="noopener" class="font-semibold text-[#10141A] dark:text-slate-200 hover:text-[#F47920]">+62 857-5245-1225</a></div>
                            <div>Email: <a href="mailto:receiving.jasa@pupukkaltim.com" class="font-semibold text-[#10141A] dark:text-slate-200 hover:text-[#F47920]">receiving.jasa@pupukkaltim.com</a></div>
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
                            <span aria-hidden="true">&rarr;</span>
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

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400 dark:text-slate-500">
            <p>&copy; {{ date('Y') }} Departemen Perencanaan, Penerimaan &amp; Pergudangan (PP&amp;P) • PT Pupuk Kalimantan Timur.</p>
            <span>{{ __('Portal Terpadu Dept. PP&P v2.0') }}</span>
        </div>
    </div>
</footer>

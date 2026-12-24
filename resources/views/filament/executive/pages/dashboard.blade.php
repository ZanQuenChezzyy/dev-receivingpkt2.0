<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. Uniform 8+4 Bento Header (Selaras dengan Receiving, Perencanaan SP, Non-SP & Pergudangan) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8">
                <div class="pkt-bento-card pkt-bento-welcome relative h-full rounded-[24px] overflow-hidden p-4 sm:p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] shadow-xs flex flex-col gap-4">
                    {{-- Subtle PKT Corporate Ambient Glow & Pattern Watermark --}}
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.08),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.09),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.22),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.16),transparent_50%)]"></div>
                    <div class="pointer-events-none absolute -top-10 -right-10 w-48 h-48 select-none overflow-hidden">
                        <img
                            src="{{ asset('images/pattern/pkt-pattern-dark.png') }}"
                            alt=""
                            class="w-full h-full object-contain dark:hidden opacity-[0.065]"
                        />
                        <img
                            src="{{ asset('images/pattern/pkt-pattern-white.png') }}"
                            alt=""
                            class="w-full h-full object-contain hidden dark:block opacity-[0.055]"
                        />
                    </div>

                    {{-- Row 1: Sapaan Personal & Cuaca Bontang --}}
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex flex-col min-w-0 gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                    Executive Dashboard &bull; Departemen PP&amp;P
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 border border-[#F47920]/25">
                                    {{ $roleSummary }}
                                </span>
                            </div>

                            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                                {{ $greeting ?? 'Selamat Datang' }}, {{ $currentUser?->name ?? 'Pengguna' }}
                            </h2>

                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                Ringkasan kinerja lintas 4 unit Departemen PP&amp;P &bull; Menampilkan {{ $totalEnabledCount }} dari {{ count($catalog) }} widget aktif.
                            </p>
                        </div>

                        @include('filament.components.bontang-weather-pill')
                    </div>

                    {{-- Row 2: 4 Headline KPI Strip (Interactive Hover Scale) --}}
                    <div class="relative z-10 pt-3 border-t border-black/[0.06] dark:border-white/[0.08] grid grid-cols-2 xl:grid-cols-4 gap-2.5 text-xs">
                        <div class="pkt-glass-subcard rounded-2xl p-3 transition-all duration-200 hover:scale-[1.03] hover:border-[#0054A6]/40 dark:hover:border-[#93C5FD]/40">
                            <span class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-[#93C5FD] block">Balansitas Sparepart</span>
                            <strong class="text-lg font-extrabold tabular-nums text-[#10141A] dark:text-white">Rp {{ number_format((float) $ramonData['sp_balansitas']['actual'], 0, ',', '.') }} M</strong>
                            <span class="block text-[10.5px] text-slate-500 dark:text-slate-400">Target {{ number_format((float) $ramonData['sp_balansitas']['target'], 0, ',', '.') }} M ({{ number_format((float) $ramonData['sp_balansitas']['realization_pct'], 0) }}%)</span>
                        </div>
                        <div class="pkt-glass-subcard rounded-2xl p-3 transition-all duration-200 hover:scale-[1.03] hover:border-[#F47920]/45">
                            <span class="text-[10px] font-bold uppercase text-[#F47920] block">Investasi Rutin {{ $selectedYear }}</span>
                            <strong class="text-lg font-extrabold tabular-nums text-[#10141A] dark:text-white">Rp {{ number_format((float) $ramonData['sp_investasi']['total_rkap_b'], 1, ',', '.') }} M</strong>
                            <span class="block text-[10.5px] text-slate-500 dark:text-slate-400">{{ number_format((int) $ramonData['sp_investasi']['total_items'], 0, ',', '.') }} item &bull; Real {{ $ramonData['sp_investasi']['real_pct'] }}%</span>
                        </div>
                        <div class="pkt-glass-subcard rounded-2xl p-3 transition-all duration-200 hover:scale-[1.03] hover:border-emerald-500/45">
                            <span class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400 block">SLA PR / Pelayanan</span>
                            <strong class="text-lg font-extrabold tabular-nums text-[#10141A] dark:text-white">{{ number_format((float) $ramonData['sp_sla_pr']['avg_days'], 1, ',', '.') }} hr &bull; {{ number_format((float) $ramonData['wh_pelayanan']['monthly_pct'], 1, ',', '.') }}%</strong>
                            <span class="block text-[10.5px] text-slate-500 dark:text-slate-400">Target 7 hari / 90%</span>
                        </div>
                        <div class="pkt-glass-subcard rounded-2xl p-3 transition-all duration-200 hover:scale-[1.03] hover:border-sky-500/45">
                            <span class="text-[10px] font-bold uppercase text-sky-600 dark:text-sky-400 block">Total Rekanan / VPR</span>
                            <strong class="text-lg font-extrabold tabular-nums text-[#10141A] dark:text-white">{{ number_format((int) $ramonData['rec_vendor']['total'], 0, ',', '.') }}</strong>
                            <span class="block text-[10.5px] text-slate-500 dark:text-slate-400">Dinilai VPR: {{ number_format((int) $ramonData['rec_vendor']['vpr_total'], 0, ',', '.') }} rekanan</span>
                        </div>
                    </div>

                    {{-- Row 3: Action Toolbar --}}
                    <div class="relative z-10 mt-auto pt-3 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-wrap items-center justify-between gap-2 print:hidden">
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            Arahkan kursor ke grafik untuk detail lebih lengkap atau aktifkan presentasi.
                        </span>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="openPresentation"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-[#0054A6] text-white hover:opacity-90 transition cursor-pointer shadow-xs"
                            >
                                <x-heroicon-o-play class="w-4 h-4" />
                                Mode Presentasi
                            </button>
                            <button
                                type="button"
                                wire:click="toggleLayoutEditMode"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold border transition cursor-pointer shadow-xs {{ $layoutEditMode ? 'bg-emerald-600 text-white border-emerald-600 hover:opacity-90' : 'border-slate-200 dark:border-white/15 bg-white/80 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100 hover:border-[#F47920] hover:text-[#F47920]' }}"
                            >
                                @if ($layoutEditMode)
                                    <x-heroicon-o-check class="w-4 h-4" />
                                    Selesai Atur
                                @else
                                    <x-heroicon-o-squares-plus class="w-4 h-4" />
                                    Atur Tata Letak
                                @endif
                            </button>
                            <button
                                type="button"
                                wire:click="openCustomizer"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold bg-[#F47920] text-white hover:opacity-90 transition cursor-pointer shadow-xs"
                            >
                                <x-heroicon-o-adjustments-horizontal class="w-4 h-4" />
                                Atur Widget
                            </button>
                            <button
                                type="button"
                                onclick="window.print()"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-full text-xs font-bold border border-slate-200 dark:border-white/15 bg-white/80 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100 hover:border-[#0054A6] transition cursor-pointer"
                            >
                                <x-heroicon-o-printer class="w-4 h-4" />
                                Cetak
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-4 h-full [&>div]:h-full">
                @livewire(\App\Filament\Widgets\DashboardCalendarClockWidget::class, [
                    'showPeriodBadge' => false,
                    'unitScope' => \App\Models\CalendarNote::UNIT_EXECUTIVE,
                ])
            </div>
        </div>

        {{-- 2. Filter Bar per Unit & Periode --}}
        <div class="pkt-bento-card rounded-[20px] p-3.5 sm:px-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col xl:flex-row xl:items-center justify-between gap-3 print:hidden">
            <div class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    wire:click="setUnitFilter('all')"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer {{ $unitFilter === 'all' ? 'bg-[#F47920] text-white border-[#F47920]' : 'bg-slate-50 dark:bg-white/[0.04] text-slate-700 dark:text-slate-200 border-black/[0.07] dark:border-white/[0.09]' }}"
                >
                    Semua Unit
                </button>
                @foreach ($unitMeta as $uKey => $uMeta)
                    <button
                        type="button"
                        wire:click="setUnitFilter('{{ $uKey }}')"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer {{ $unitFilter === $uKey ? 'bg-[#0054A6] text-white border-[#0054A6]' : 'bg-slate-50 dark:bg-white/[0.04] text-slate-700 dark:text-slate-200 border-black/[0.07] dark:border-white/[0.09]' }}"
                    >
                        {{ $uMeta['short'] }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if ($ramonData['snapshots']->count() > 1)
                    <select wire:model.live="selectedRamonId" class="rounded-full text-xs font-semibold px-3 py-1.5 border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100">
                        @foreach ($ramonData['snapshots'] as $snap)
                            <option value="{{ $snap->id }}">{{ $snap->displayLabel() }}</option>
                        @endforeach
                    </select>
                @endif
                <select wire:model.live="selectedMonth" class="rounded-full text-xs font-semibold px-3 py-1.5 border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100">
                    @foreach ([1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'] as $m => $mName)
                        <option value="{{ $m }}">{{ $mName }}</option>
                    @endforeach
                </select>
                <select wire:model.live="selectedYear" class="rounded-full text-xs font-semibold px-3 py-1.5 border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100">
                    @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>

        {{-- 3. Banner Mode Atur Tata Letak & Grid Widget Sortable (12 Kolom) --}}
        @if ($layoutEditMode)
            <div class="exec-edit-banner pkt-bento-card rounded-[20px] px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
                <div class="flex items-start sm:items-center gap-2.5 text-xs text-slate-700 dark:text-slate-100">
                    <span class="w-7 h-7 rounded-full bg-[#F47920]/15 text-[#F47920] inline-flex items-center justify-center shrink-0">
                        <x-heroicon-o-arrows-pointing-out class="w-4 h-4" />
                    </span>
                    <p class="leading-relaxed">
                        <strong class="font-extrabold text-[#10141A] dark:text-white">Mode Atur Tata Letak Aktif</strong> — seret pegangan di pojok kiri atas kartu untuk memindah posisi, ubah lebar kartu, atau sembunyikan kartu. Perubahan tersimpan otomatis.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        wire:click="resetDefaultLayout"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border border-slate-300 dark:border-white/20 bg-white/80 dark:bg-white/[0.08] text-slate-700 dark:text-slate-100 hover:border-rose-400 hover:text-rose-600 dark:hover:text-rose-300 transition cursor-pointer"
                    >
                        <x-heroicon-o-arrow-path class="w-3.5 h-3.5" />
                        Reset Bawaan
                    </button>
                    <button
                        type="button"
                        wire:click="toggleLayoutEditMode"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white hover:opacity-90 transition cursor-pointer"
                    >
                        <x-heroicon-o-check class="w-3.5 h-3.5" />
                        Selesai Atur
                    </button>
                </div>
            </div>
        @endif

        @if (empty($activeWidgets))
            <div class="pkt-bento-card rounded-[24px] p-10 text-center border border-dashed border-slate-300 dark:border-white/15 bg-white dark:bg-[#151B24]">
                <p class="text-sm font-bold text-[#10141A] dark:text-white">Belum ada widget aktif pada filter ini.</p>
                <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>Atur Widget</strong> untuk memilih laporan dari tiap unit.</p>
            </div>
        @else
            <div
                x-data="{
                    editMode: @entangle('layoutEditMode'),
                    sortable: null,
                    retryTimer: null,
                    getKeys() {
                        if (!this.$refs.grid) {
                            return [];
                        }
                        return Array.from(this.$refs.grid.querySelectorAll(':scope > [data-widget-key]'))
                            .map((el) => el.dataset.widgetKey)
                            .filter(Boolean);
                    },
                    initSortable() {
                        if (!this.$refs.grid || this.sortable) {
                            return;
                        }
                        if (!window.Sortable) {
                            this.retryTimer = setTimeout(() => this.initSortable(), 120);
                            return;
                        }
                        let initialKeys = [];
                        this.sortable = window.Sortable.create(this.$refs.grid, {
                            handle: '.exec-drag-handle',
                            draggable: '[data-widget-key]',
                            animation: 220,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            ghostClass: 'exec-sortable-ghost',
                            chosenClass: 'exec-sortable-chosen',
                            dragClass: 'exec-sortable-drag',
                            swapThreshold: 0.65,
                            disabled: !this.editMode,
                            onStart: () => {
                                initialKeys = this.getKeys();
                            },
                            onEnd: () => {
                                const nextKeys = this.getKeys();
                                if (nextKeys.length >= 2 && nextKeys.join('|') !== initialKeys.join('|')) {
                                    $wire.reorderWidgets(nextKeys).then(() => {
                                        this.$nextTick(() => {
                                            window.dispatchEvent(new Event('resize'));
                                        });
                                    });
                                }
                            },
                        });
                    },
                    init() {
                        this.initSortable();
                        this.$watch('editMode', (value) => {
                            if (this.sortable) {
                                this.sortable.option('disabled', !value);
                            } else if (value) {
                                this.initSortable();
                            }
                            this.$nextTick(() => {
                                window.dispatchEvent(new Event('resize'));
                            });
                        });
                    },
                    destroy() {
                        if (this.retryTimer) {
                            clearTimeout(this.retryTimer);
                            this.retryTimer = null;
                        }
                        if (this.sortable) {
                            this.sortable.destroy();
                            this.sortable = null;
                        }
                    },
                }"
                x-ref="grid"
                class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch"
            >
                @foreach ($activeWidgets as $item)
                    <div
                        wire:key="exec-card-{{ $item['key'] }}"
                        data-widget-key="{{ $item['key'] }}"
                        class="relative flex flex-col {{ $item['span'] === 'full' ? 'lg:col-span-12' : 'lg:col-span-6' }} {{ $layoutEditMode ? 'exec-edit-card-wrap rounded-[26px] p-1.5 transition-shadow' : '' }}"
                    >
                        @if ($layoutEditMode)
                            <div class="exec-edit-bar mb-2 px-2.5 py-1.5 rounded-2xl shadow-xs flex items-center justify-between gap-2 print:hidden">
                                <button
                                    type="button"
                                    class="exec-drag-handle exec-edit-action-btn exec-drag-pill inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold transition cursor-grab active:cursor-grabbing"
                                    title="Seret untuk memindah posisi kartu"
                                >
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                        <circle cx="5" cy="3.5" r="1.25" />
                                        <circle cx="11" cy="3.5" r="1.25" />
                                        <circle cx="5" cy="8" r="1.25" />
                                        <circle cx="11" cy="8" r="1.25" />
                                        <circle cx="5" cy="12.5" r="1.25" />
                                        <circle cx="11" cy="12.5" r="1.25" />
                                    </svg>
                                    <span>Geser</span>
                                </button>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button
                                        type="button"
                                        wire:click="quickToggleSpan('{{ $item['key'] }}')"
                                        class="exec-edit-action-btn px-2.5 py-1 rounded-full text-[10.5px] font-bold transition cursor-pointer"
                                        title="Ubah lebar kartu"
                                    >
                                        {{ $item['span'] === 'full' ? 'Lebar Penuh' : '1/2 Lebar' }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="quickHideWidget('{{ $item['key'] }}')"
                                        class="exec-edit-action-btn exec-edit-hide-btn p-1.5 rounded-full transition cursor-pointer"
                                        title="Sembunyikan widget"
                                        aria-label="Sembunyikan widget"
                                    >
                                        <x-heroicon-o-eye-slash class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        @endif

                        <div class="flex-1 min-h-0">
                            <x-ramon.widget-card
                                :widget-key="$item['key']"
                                :ramon-data="$ramonData"
                                :show-links="false"
                                :editable="$layoutEditMode"
                                :expand-action="'openPresentation(\''.$item['key'].'\')'"
                                :key-suffix="'exec-'.$item['span'].'-'.$selectedMonth.'-'.$selectedYear"
                            />
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 4. Mode Presentasi Layar Penuh (Mendukung Mode Siang & Malam) --}}
        @if ($presentationMode && $presentationWidget)
            @php($presMeta = $catalog[$presentationWidget['key']] ?? null)
            @php($presUnit = $unitMeta[$presMeta['unit'] ?? 'department_bod'] ?? ['short' => 'PP&P', 'badge_class' => 'bg-slate-200 text-slate-700'])
            <div
                x-data="{
                    autoPlay: false,
                    progress: 0,
                    timer: null,
                    isFs: !!document.fullscreenElement,
                    isDark: document.documentElement.classList.contains('dark'),
                    toggleTheme() {
                        const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
                        if (window.Alpine && Alpine.store && Alpine.store('theme') !== undefined) {
                            Alpine.store('theme', next);
                        }
                        if (next === 'dark') {
                            document.documentElement.classList.add('dark');
                            document.cookie = 'theme=dark; path=/; max-age=31536000; SameSite=Lax';
                            localStorage.setItem('theme', 'dark');
                            this.isDark = true;
                        } else {
                            document.documentElement.classList.remove('dark');
                            document.cookie = 'theme=light; path=/; max-age=31536000; SameSite=Lax';
                            localStorage.setItem('theme', 'light');
                            this.isDark = false;
                        }
                    },
                    toggleFullscreen() {
                        if (!document.fullscreenElement) {
                            document.documentElement.requestFullscreen?.().then(() => { this.isFs = true; }).catch(() => {});
                        } else {
                            document.exitFullscreen?.().then(() => { this.isFs = false; }).catch(() => {});
                        }
                    },
                    toggleAutoPlay() {
                        this.autoPlay = !this.autoPlay;
                        this.progress = 0;
                        if (this.timer) {
                            clearInterval(this.timer);
                            this.timer = null;
                        }
                        if (this.autoPlay) {
                            this.timer = setInterval(() => {
                                this.progress += 2;
                                if (this.progress >= 100) {
                                    this.progress = 0;
                                    $wire.nextPresentationSlide();
                                }
                            }, 200);
                        }
                    },
                    exit() {
                        if (this.timer) {
                            clearInterval(this.timer);
                            this.timer = null;
                        }
                        if (document.fullscreenElement) {
                            document.exitFullscreen?.().catch(() => {});
                        }
                        $wire.closePresentation();
                    },
                    init() {
                        document.body.classList.add('overflow-hidden');
                        this.$nextTick(() => window.dispatchEvent(new Event('resize')));
                    },
                    destroy() {
                        document.body.classList.remove('overflow-hidden');
                        if (this.timer) {
                            clearInterval(this.timer);
                            this.timer = null;
                        }
                    },
                }"
                @keydown.window.escape="exit()"
                @keydown.window.arrow-right="$wire.nextPresentationSlide(); progress = 0"
                @keydown.window.arrow-left="$wire.prevPresentationSlide(); progress = 0"
                @keydown.window.p="toggleAutoPlay()"
                class="exec-pres-overlay fixed inset-0 flex flex-col"
            >
                {{-- Auto-play progress line --}}
                <div class="h-1 w-full bg-black/[0.06] dark:bg-white/[0.08] overflow-hidden shrink-0">
                    <div
                        class="h-full bg-gradient-to-r from-[#0054A6] via-[#F47920] to-[#0054A6] transition-all duration-200"
                        :style="'width: ' + (autoPlay ? progress : 0) + '%'"
                    ></div>
                </div>

                {{-- Presentation Topbar --}}
                <div class="exec-pres-bar px-4 sm:px-8 py-3.5 backdrop-blur-md flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PORTAL, 'sm') !!}
                        <span class="hidden sm:inline-block h-5 w-px bg-slate-300 dark:bg-white/15"></span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $presUnit['badge_class'] }}">
                            {{ $presUnit['short'] }}
                        </span>
                        <span class="text-xs font-extrabold tabular-nums text-slate-600 dark:text-slate-300">
                            Slide {{ $presentationSafeIndex + 1 }} / {{ count($activeWidgets) }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="toggleAutoPlay()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer"
                            :class="autoPlay ? 'bg-[#F47920] text-white border-[#F47920]' : 'border-slate-200 dark:border-white/15 bg-white dark:bg-white/[0.06] text-slate-700 dark:text-slate-100'"
                        >
                            <template x-if="autoPlay">
                                <x-heroicon-o-pause class="w-4 h-4" />
                            </template>
                            <template x-if="!autoPlay">
                                <x-heroicon-o-play class="w-4 h-4" />
                            </template>
                            <span x-text="autoPlay ? 'Jeda' : 'Putar Otomatis'"></span>
                        </button>
                        <button
                            type="button"
                            @click="toggleTheme()"
                            class="p-2 rounded-full border border-slate-200 dark:border-white/15 bg-white dark:bg-white/[0.06] text-slate-700 dark:text-slate-100 hover:border-[#F47920] transition cursor-pointer"
                            title="Ganti Mode Siang / Malam"
                            aria-label="Ganti Mode Siang atau Malam"
                        >
                            <x-heroicon-o-sun x-show="isDark" class="w-4 h-4" />
                            <x-heroicon-o-moon x-show="!isDark" class="w-4 h-4" />
                        </button>
                        <button
                            type="button"
                            @click="toggleFullscreen()"
                            class="hidden sm:inline-flex p-2 rounded-full border border-slate-200 dark:border-white/15 bg-white dark:bg-white/[0.06] text-slate-700 dark:text-slate-100 hover:border-[#0054A6] transition cursor-pointer"
                            title="Layar Penuh"
                            aria-label="Layar Penuh"
                        >
                            <x-heroicon-o-arrows-pointing-out class="w-4 h-4" />
                        </button>
                        <button
                            type="button"
                            @click="exit()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border border-rose-300/70 dark:border-rose-500/40 bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 hover:bg-rose-600 hover:text-white transition cursor-pointer"
                        >
                            <x-heroicon-o-x-mark class="w-4 h-4" />
                            Keluar
                        </button>
                    </div>
                </div>

                {{-- Presentation Center Stage --}}
                <div class="flex-1 overflow-y-auto px-4 sm:px-8 lg:px-14 py-6 flex items-center justify-center relative">
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_10%_10%,rgba(0,84,166,0.08),transparent_42%),radial-gradient(circle_at_90%_90%,rgba(244,121,32,0.08),transparent_42%)] dark:bg-[radial-gradient(circle_at_10%_10%,rgba(0,84,166,0.22),transparent_46%),radial-gradient(circle_at_90%_90%,rgba(244,121,32,0.16),transparent_46%)]"></div>

                    <div wire:key="exec-pres-slide-{{ $presentationWidget['key'] }}-{{ $selectedMonth }}-{{ $selectedYear }}" class="relative z-10 w-full max-w-6xl">
                        <x-ramon.widget-card
                            :widget-key="$presentationWidget['key']"
                            :ramon-data="$ramonData"
                            :show-links="false"
                            :presentation="true"
                            :key-suffix="'pres-'.$presentationSafeIndex.'-'.$selectedMonth.'-'.$selectedYear"
                        />
                    </div>
                </div>

                {{-- Presentation Bottom Dock --}}
                <div class="exec-pres-bar px-4 sm:px-8 py-3 backdrop-blur-md flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0" style="border-bottom: 0; border-top: 1px solid rgba(15, 23, 42, 0.08);">
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            wire:click="prevPresentationSlide"
                            @click="progress = 0"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full text-xs font-bold border border-slate-200 dark:border-white/15 bg-white dark:bg-white/[0.06] hover:border-[#0054A6] transition cursor-pointer"
                        >
                            <x-heroicon-o-chevron-left class="w-4 h-4" />
                            Sebelumnya
                        </button>
                        <button
                            type="button"
                            wire:click="nextPresentationSlide"
                            @click="progress = 0"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#0054A6] text-white hover:opacity-90 transition cursor-pointer"
                        >
                            Berikutnya
                            <x-heroicon-o-chevron-right class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="flex items-center gap-1.5 overflow-x-auto max-w-full py-0.5">
                        @foreach ($activeWidgets as $sIdx => $sItem)
                            <button
                                type="button"
                                wire:click="goToPresentationSlide({{ $sIdx }})"
                                @click="progress = 0"
                                class="px-2.5 py-1 rounded-full text-[10.5px] font-bold whitespace-nowrap transition cursor-pointer {{ $sIdx === $presentationSafeIndex ? 'bg-[#F47920] text-white' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/15' }}"
                                title="{{ $catalog[$sItem['key']]['title'] ?? $sItem['key'] }}"
                            >
                                {{ $sIdx + 1 }}
                            </button>
                        @endforeach
                    </div>

                    <span class="hidden lg:inline-block text-[10.5px] text-slate-400 shrink-0">
                        ← / → Navigasi &bull; P Putar otomatis &bull; Esc Keluar
                    </span>
                </div>
            </div>
        @endif

        {{-- 5. Modal Pengaturan Widget Dashboard Eksekutif --}}
        @if ($showCustomizer)
            <div class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
                <div class="w-full max-w-4xl max-h-[88vh] flex flex-col rounded-[28px] bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.12] shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">Atur Widget Dashboard Eksekutif</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Pilih laporan dari tiap unit, atur urutan tampil, dan pilih ukuran kartu.</p>
                        </div>
                        <button type="button" wire:click="closeCustomizer" class="p-2 rounded-full hover:bg-slate-100 dark:hover:bg-white/10 cursor-pointer">
                            <x-heroicon-o-x-mark class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-5 overflow-y-auto space-y-5 flex-1">
                        {{-- Preset 1-Klik --}}
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-2">Preset Cepat</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                                @foreach ($presets as $pKey => $preset)
                                    <button
                                        type="button"
                                        wire:click="applyPreset('{{ $pKey }}')"
                                        class="text-left p-3 rounded-2xl border border-black/[0.07] dark:border-white/[0.09] bg-slate-50 dark:bg-white/[0.04] hover:border-[#F47920] transition cursor-pointer"
                                    >
                                        <span class="text-xs font-bold text-[#10141A] dark:text-white block">{{ $preset['label'] }}</span>
                                        <span class="text-[10.5px] text-slate-500 block mt-0.5">{{ $preset['description'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Tombol Aktif/Nonaktif per Unit --}}
                        <div class="flex flex-wrap gap-2">
                            @foreach ($unitMeta as $uKey => $uMeta)
                                <div class="inline-flex items-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-2.5 py-1 text-[11px]">
                                    <span class="font-bold">{{ $uMeta['short'] }}:</span>
                                    <button type="button" wire:click="toggleUnitWidgets('{{ $uKey }}', true)" class="text-emerald-600 font-semibold hover:underline cursor-pointer">Semua</button>
                                    <span class="text-slate-300">/</span>
                                    <button type="button" wire:click="toggleUnitWidgets('{{ $uKey }}', false)" class="text-rose-500 font-semibold hover:underline cursor-pointer">Sembunyi</button>
                                </div>
                            @endforeach
                        </div>

                        {{-- Daftar Widget & Urutan (Drag & Drop) --}}
                        <div
                            x-data="{
                                sortable: null,
                                retryTimer: null,
                                getKeys() {
                                    if (!this.$refs.list) {
                                        return [];
                                    }
                                    return Array.from(this.$refs.list.querySelectorAll(':scope > [data-draft-key]'))
                                        .map((el) => el.dataset.draftKey)
                                        .filter(Boolean);
                                },
                                initSortable() {
                                    if (!this.$refs.list || this.sortable) {
                                        return;
                                    }
                                    if (!window.Sortable) {
                                        this.retryTimer = setTimeout(() => this.initSortable(), 120);
                                        return;
                                    }
                                    let initialKeys = [];
                                    this.sortable = window.Sortable.create(this.$refs.list, {
                                        handle: '.exec-modal-drag-handle',
                                        draggable: '[data-draft-key]',
                                        animation: 180,
                                        ghostClass: 'exec-sortable-ghost',
                                        chosenClass: 'exec-sortable-chosen',
                                        onStart: () => {
                                            initialKeys = this.getKeys();
                                        },
                                        onEnd: () => {
                                            const nextKeys = this.getKeys();
                                            if (nextKeys.length >= 2 && nextKeys.join('|') !== initialKeys.join('|')) {
                                                $wire.reorderDraftWidgets(nextKeys);
                                            }
                                        },
                                    });
                                },
                                init() {
                                    this.initSortable();
                                },
                                destroy() {
                                    if (this.retryTimer) {
                                        clearTimeout(this.retryTimer);
                                        this.retryTimer = null;
                                    }
                                    if (this.sortable) {
                                        this.sortable.destroy();
                                        this.sortable = null;
                                    }
                                },
                            }"
                            x-ref="list"
                            class="space-y-2"
                        >
                            @foreach ($draftWidgets as $index => $entry)
                                @php($meta = $catalog[$entry['key']] ?? null)
                                @if ($meta)
                                    @php($uMeta = $unitMeta[$meta['unit']] ?? ['short' => 'PP&P', 'badge_class' => 'bg-slate-200 text-slate-700'])
                                    <div
                                        wire:key="draft-widget-{{ $entry['key'] }}"
                                        data-draft-key="{{ $entry['key'] }}"
                                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-2xl border {{ $entry['enabled'] ? 'border-[#0054A6]/30 bg-[#0054A6]/[0.03] dark:bg-white/[0.04]' : 'border-black/[0.06] dark:border-white/[0.06] opacity-65' }}"
                                    >
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <button
                                                type="button"
                                                class="exec-modal-drag-handle p-1 rounded-lg text-slate-400 hover:text-[#F47920] hover:bg-[#F47920]/10 transition cursor-grab active:cursor-grabbing shrink-0"
                                                title="Seret untuk mengubah urutan"
                                                aria-label="Seret untuk mengubah urutan"
                                            >
                                                <svg class="w-4 h-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                    <circle cx="5" cy="3.5" r="1.25" />
                                                    <circle cx="11" cy="3.5" r="1.25" />
                                                    <circle cx="5" cy="8" r="1.25" />
                                                    <circle cx="11" cy="8" r="1.25" />
                                                    <circle cx="5" cy="12.5" r="1.25" />
                                                    <circle cx="11" cy="12.5" r="1.25" />
                                                </svg>
                                            </button>
                                            <input
                                                type="checkbox"
                                                wire:click="toggleWidget('{{ $entry['key'] }}')"
                                                @checked($entry['enabled'])
                                                class="w-4 h-4 rounded text-[#F47920] cursor-pointer shrink-0"
                                            />
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold {{ $uMeta['badge_class'] }}">{{ $uMeta['short'] }}</span>
                                                    <span class="text-xs font-bold text-[#10141A] dark:text-white">{{ $meta['title'] }}</span>
                                                </div>
                                                <p class="text-[11px] text-slate-500 truncate">{{ $meta['description'] }}</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button
                                                type="button"
                                                wire:click="toggleSpan('{{ $entry['key'] }}')"
                                                class="px-2.5 py-1 rounded-full text-[10.5px] font-bold border border-slate-200 dark:border-white/15 cursor-pointer hover:border-[#F47920]"
                                            >
                                                {{ $entry['span'] === 'full' ? 'Lebar Penuh' : 'Setengah' }}
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="moveWidgetUp({{ $index }})"
                                                @disabled($index === 0)
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-white/15 disabled:opacity-30 cursor-pointer"
                                                title="Geser Naik"
                                            >
                                                <x-heroicon-o-arrow-up class="w-3.5 h-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="moveWidgetDown({{ $index }})"
                                                @disabled($index === count($draftWidgets) - 1)
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-white/15 disabled:opacity-30 cursor-pointer"
                                                title="Geser Turun"
                                            >
                                                <x-heroicon-o-arrow-down class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-black/[0.06] dark:border-white/[0.08] flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeCustomizer" class="px-4 py-2 rounded-full text-xs font-bold border border-slate-200 dark:border-white/15 text-slate-600 dark:text-slate-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="button" wire:click="saveWidgetConfig" class="px-5 py-2 rounded-full text-xs font-bold bg-[#F47920] text-white hover:opacity-90 cursor-pointer">
                            Simpan Susunan
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <style>
        .exec-edit-banner {
            background: rgba(244, 121, 32, 0.08);
            border: 1px solid rgba(244, 121, 32, 0.35);
            color: #1e293b;
        }
        .dark .exec-edit-banner {
            background: rgba(244, 121, 32, 0.12);
            border-color: rgba(244, 121, 32, 0.42);
            color: #f1f5f9;
        }
        .exec-edit-card-wrap {
            background: rgba(244, 121, 32, 0.03);
            border: 1px dashed rgba(244, 121, 32, 0.48);
        }
        .dark .exec-edit-card-wrap {
            background: rgba(255, 255, 255, 0.025);
            border-color: rgba(244, 121, 32, 0.55);
        }
        .exec-edit-bar {
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(15, 23, 42, 0.09);
            backdrop-filter: blur(10px);
        }
        .dark .exec-edit-bar {
            background: rgba(21, 27, 36, 0.95);
            border-color: rgba(255, 255, 255, 0.12);
        }
        .exec-edit-action-btn {
            background: rgba(241, 245, 249, 0.95);
            border: 1px solid rgba(15, 23, 42, 0.1);
            color: #1e293b;
        }
        .exec-edit-action-btn:hover {
            border-color: #0054a6;
            color: #0054a6;
            background: rgba(0, 84, 166, 0.08);
        }
        .dark .exec-edit-action-btn {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.15);
            color: #f1f5f9;
        }
        .dark .exec-edit-action-btn:hover {
            border-color: #f47920;
            color: #fdba74;
            background: rgba(244, 121, 32, 0.16);
        }
        .exec-drag-pill:hover {
            border-color: #f47920;
            color: #f47920;
            background: rgba(244, 121, 32, 0.12);
        }
        .dark .exec-drag-pill:hover {
            border-color: #f47920;
            color: #fdba74;
            background: rgba(244, 121, 32, 0.2);
        }
        .exec-edit-hide-btn:hover {
            border-color: #ef4444;
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }
        .dark .exec-edit-hide-btn:hover {
            border-color: #fb7185;
            color: #fda4af;
            background: rgba(244, 63, 94, 0.18);
        }
        .exec-pres-overlay {
            z-index: 150;
            background: #eef2f6;
            color: #10141a;
        }
        .dark .exec-pres-overlay {
            background: #0b0f17;
            color: #f8fafc;
        }
        .exec-pres-bar {
            background: rgba(255, 255, 255, 0.88);
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        }
        .dark .exec-pres-bar {
            background: rgba(21, 27, 36, 0.92);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .exec-drag-handle,
        .exec-modal-drag-handle {
            touch-action: none;
            user-select: none;
        }
        .exec-sortable-ghost {
            opacity: 0.35;
            transform: scale(0.985);
            border-radius: 26px;
        }
        .exec-sortable-chosen {
            box-shadow: 0 20px 45px -15px rgba(0, 84, 166, 0.28);
            z-index: 30;
        }
        .exec-sortable-drag {
            opacity: 0.96;
            cursor: grabbing !important;
        }
    </style>
</x-filament-panels::page>

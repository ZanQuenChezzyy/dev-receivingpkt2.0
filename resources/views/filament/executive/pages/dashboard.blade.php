<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. Executive Header Bento --}}
        <div class="pkt-bento-card relative rounded-[24px] overflow-hidden p-5 sm:p-6 border border-black/[0.06] dark:border-white/[0.08]">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.10),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.10),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.24),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.18),transparent_50%)]"></div>
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                            Executive Dashboard &bull; Departemen PP&amp;P
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] border border-[#F47920]/25">
                            {{ $roleSummary }}
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white">
                        Ringkasan Kinerja Lintas 4 Unit PP&amp;P
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan {{ $totalEnabledCount }} dari {{ count($catalog) }} widget aktif.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 print:hidden">
                    @include('filament.components.bontang-weather-pill')
                    <button
                        type="button"
                        wire:click="toggleLayoutEditMode"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold border transition cursor-pointer shadow-xs {{ $layoutEditMode ? 'bg-emerald-600 text-white border-emerald-600 hover:opacity-90' : 'border-slate-200 dark:border-white/15 bg-white/80 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100 hover:border-[#F47920] hover:text-[#F47920]' }}"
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
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold bg-[#F47920] text-white hover:opacity-90 transition cursor-pointer shadow-xs"
                    >
                        <x-heroicon-o-adjustments-horizontal class="w-4 h-4" />
                        Atur Widget Dashboard
                    </button>
                    <button
                        type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold border border-slate-200 dark:border-white/15 bg-white/80 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100 hover:border-[#0054A6] transition cursor-pointer"
                    >
                        <x-heroicon-o-printer class="w-4 h-4" />
                        Cetak
                    </button>
                </div>
            </div>

            {{-- 4 Headline Summary Strip --}}
            <div class="relative z-10 mt-5 pt-4 border-t border-black/[0.06] dark:border-white/[0.08] grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="pkt-glass-subcard rounded-2xl p-3">
                    <span class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-[#93C5FD] block">Balansitas Sparepart</span>
                    <strong class="text-lg font-extrabold tabular-nums">Rp {{ number_format((float) $ramonData['sp_balansitas']['actual'], 0, ',', '.') }} M</strong>
                    <span class="block text-[10.5px] text-slate-500">Target {{ number_format((float) $ramonData['sp_balansitas']['target'], 0, ',', '.') }} M ({{ number_format((float) $ramonData['sp_balansitas']['realization_pct'], 0) }}%)</span>
                </div>
                <div class="pkt-glass-subcard rounded-2xl p-3">
                    <span class="text-[10px] font-bold uppercase text-[#F47920] block">Investasi Rutin {{ $selectedYear }}</span>
                    <strong class="text-lg font-extrabold tabular-nums">Rp {{ number_format((float) $ramonData['sp_investasi']['total_rkap_b'], 1, ',', '.') }} M</strong>
                    <span class="block text-[10.5px] text-slate-500">{{ number_format((int) $ramonData['sp_investasi']['total_items'], 0, ',', '.') }} item • Real {{ $ramonData['sp_investasi']['real_pct'] }}%</span>
                </div>
                <div class="pkt-glass-subcard rounded-2xl p-3">
                    <span class="text-[10px] font-bold uppercase text-emerald-600 block">SLA PR / Pelayanan</span>
                    <strong class="text-lg font-extrabold tabular-nums">{{ number_format((float) $ramonData['sp_sla_pr']['avg_days'], 1, ',', '.') }} hr • {{ number_format((float) $ramonData['wh_pelayanan']['monthly_pct'], 1, ',', '.') }}%</strong>
                    <span class="block text-[10.5px] text-slate-500">Target 7 hari / 90%</span>
                </div>
                <div class="pkt-glass-subcard rounded-2xl p-3">
                    <span class="text-[10px] font-bold uppercase text-sky-600 block">Total Rekanan / VPR</span>
                    <strong class="text-lg font-extrabold tabular-nums">{{ number_format((int) $ramonData['rec_vendor']['total'], 0, ',', '.') }}</strong>
                    <span class="block text-[10.5px] text-slate-500">Dinilai VPR: {{ number_format((int) $ramonData['rec_vendor']['vpr_total'], 0, ',', '.') }} rekanan</span>
                </div>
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
            <div class="pkt-bento-card rounded-[20px] px-4 py-3 border border-[#F47920]/40 bg-[#F47920]/[0.07] dark:bg-[#F47920]/[0.12] flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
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
                <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>Atur Widget Dashboard</strong> untuk memilih laporan dari tiap unit.</p>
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
                        class="relative flex flex-col {{ $item['span'] === 'full' ? 'lg:col-span-12' : 'lg:col-span-6' }} {{ $layoutEditMode ? 'rounded-[26px] ring-1 ring-dashed ring-[#F47920]/50 p-1.5 bg-[#F47920]/[0.025] dark:bg-white/[0.02] transition-shadow' : '' }}"
                    >
                        @if ($layoutEditMode)
                            <div class="mb-2 px-2 py-1.5 rounded-2xl bg-white/90 dark:bg-[#1C2430]/95 border border-black/[0.07] dark:border-white/[0.10] shadow-xs flex items-center justify-between gap-2 print:hidden">
                                <button
                                    type="button"
                                    class="exec-drag-handle inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold text-slate-700 dark:text-slate-100 bg-slate-100 dark:bg-white/10 hover:bg-[#F47920]/15 hover:text-[#F47920] transition cursor-grab active:cursor-grabbing"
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
                                        class="px-2.5 py-1 rounded-full text-[10.5px] font-bold border border-slate-200 dark:border-white/15 text-slate-600 dark:text-slate-200 hover:border-[#0054A6] hover:text-[#0054A6] dark:hover:text-[#93C5FD] transition cursor-pointer"
                                        title="Ubah lebar kartu"
                                    >
                                        {{ $item['span'] === 'full' ? 'Lebar Penuh' : '1/2 Lebar' }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="quickHideWidget('{{ $item['key'] }}')"
                                        class="p-1.5 rounded-full border border-slate-200 dark:border-white/15 text-slate-500 dark:text-slate-300 hover:border-rose-400 hover:text-rose-500 transition cursor-pointer"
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
                                :key-suffix="'exec-'.$item['span'].'-'.$selectedMonth.'-'.$selectedYear"
                            />
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 4. Modal / Panel Pengaturan Widget Dashboard Eksekutif --}}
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

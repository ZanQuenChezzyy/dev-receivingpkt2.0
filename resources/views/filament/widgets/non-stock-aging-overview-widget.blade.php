<x-filament-widgets::widget>
    @php
        $fmt = fn (float $val): string => \App\Filament\Widgets\NonStockAgingOverviewWidget::formatRupiah($val);
        $zones = $summary['zones'];
        $baseline = $summary['baseline_comparison'];
        $pareto = array_slice($summary['pareto'], 0, 8);
        $totalZoneItems = max(1, (int) $summary['outstanding_items']);
        $followUpComplete = $summary['warning_critical_followed_up_percentage'] >= 100;
        $picMappedComplete = $summary['pic_mapped_percentage'] >= 100;
    @endphp

    <div class="space-y-4">
        {{-- Bento Card Utama: Ringkasan Aging & Distribusi 4 Zona --}}
        <div class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden p-4 sm:p-5 flex flex-col gap-4">
            {{-- Subtle PKT Corporate Ambient Glow & Pattern Watermark --}}
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.07),transparent_46%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.18),transparent_50%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.14),transparent_48%)]"></div>
            <div class="pointer-events-none absolute -top-10 -right-10 w-44 h-44 select-none overflow-hidden">
                <img
                    src="{{ asset('images/pattern/pkt-pattern-dark.png') }}"
                    alt=""
                    class="w-full h-full object-contain dark:hidden opacity-[0.06]"
                />
                <img
                    src="{{ asset('images/pattern/pkt-pattern-white.png') }}"
                    alt=""
                    class="w-full h-full object-contain hidden dark:block opacity-[0.05]"
                />
            </div>

            {{-- Header Bar --}}
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex flex-col min-w-0 gap-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                            Monitoring Receiving
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                            {{ $summary['mrp_scope'] }}
                        </span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                        Ringkasan Aging Material
                    </h3>
                </div>

                @if ($summary['unattended_critical_items'] > 0)
                    <div class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full text-[11px] font-semibold bg-rose-500/10 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/20 tabular-nums">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                        <span>Critical Belum Terjadwal (&gt;60H):</span>
                        <strong class="font-extrabold">{{ number_format($summary['unattended_critical_items'], 0, ',', '.') }} item ({{ $fmt($summary['unattended_critical_value']) }})</strong>
                    </div>
                @else
                    <div class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/10 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Semua Critical (&gt;60H) sudah terjadwal</span>
                    </div>
                @endif
            </div>

            {{-- Row 1: 4 Kartu Ringkasan Utama --}}
            <div class="relative z-10 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {{-- KPI 1: Belum Diambil --}}
                <div class="rounded-2xl p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] flex flex-col justify-between gap-3">
                    <div class="flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                <span class="w-8 h-8 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0">
                                    <x-heroicon-m-archive-box class="w-4 h-4" />
                                </span>
                                <span class="truncate">Belum Diambil</span>
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 shrink-0">
                                {{ number_format($summary['outstanding_po'], 0, ',', '.') }} PO
                            </span>
                        </div>

                        <div class="flex items-baseline justify-between gap-2">
                            <div class="flex items-baseline gap-1.5 min-w-0">
                                <span class="text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums leading-none">
                                    {{ number_format($summary['outstanding_items'], 0, ',', '.') }}
                                </span>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">item</span>
                            </div>
                            <span class="text-xs font-bold text-[#F47920] dark:text-orange-300 tabular-nums shrink-0">
                                {{ $fmt($summary['outstanding_value']) }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-black/[0.05] dark:border-white/[0.06] text-[11px] text-slate-500 dark:text-slate-400">
                        @if ($baseline !== null)
                            <div class="flex flex-wrap items-center justify-between gap-1 tabular-nums">
                                <span class="truncate">vs {{ $baseline['baseline_label'] }}</span>
                                <span class="inline-flex items-center gap-1 font-bold">
                                    <span class="{{ $baseline['item_target_met'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        Item {{ $baseline['item_reduction_pct'] >= 0 ? '-' : '+' }}{{ abs($baseline['item_reduction_pct']) }}%
                                    </span>
                                    <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                    <span class="{{ $baseline['value_target_met'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        Nilai {{ $baseline['value_reduction_pct'] >= 0 ? '-' : '+' }}{{ abs($baseline['value_reduction_pct']) }}%
                                    </span>
                                </span>
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-2 tabular-nums">
                                <span>Scheduled Hold</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-200">
                                    {{ $summary['scheduled_hold_items'] }} item ({{ $fmt($summary['scheduled_hold_value']) }})
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- KPI 2: On Check --}}
                <div class="rounded-2xl p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] flex flex-col justify-between gap-3">
                    <div class="flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                <span class="w-8 h-8 rounded-xl bg-[#0054A6]/12 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                                    <x-heroicon-m-clipboard-document-check class="w-4 h-4" />
                                </span>
                                <span class="truncate">On Check</span>
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-sky-500/12 text-sky-700 dark:text-sky-300 shrink-0">
                                {{ number_format($summary['on_check_po'], 0, ',', '.') }} PO
                            </span>
                        </div>

                        <div class="flex items-baseline justify-between gap-2">
                            <div class="flex items-baseline gap-1.5 min-w-0">
                                <span class="text-2xl font-extrabold tracking-tight text-sky-700 dark:text-sky-400 tabular-nums leading-none">
                                    {{ number_format($summary['on_check_items'], 0, ',', '.') }}
                                </span>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">item</span>
                            </div>
                            <span class="text-xs font-bold text-[#10141A] dark:text-slate-200 tabular-nums shrink-0">
                                {{ $fmt($summary['on_check_value']) }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-black/[0.05] dark:border-white/[0.06] flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500 dark:text-slate-400">Status</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Menunggu cek fisik</span>
                    </div>
                </div>

                {{-- KPI 3: Follow-Up (> 30 Hari) --}}
                <div class="rounded-2xl p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] flex flex-col justify-between gap-3">
                    <div class="flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                <span @class([
                                    'w-8 h-8 rounded-xl inline-flex items-center justify-center shrink-0',
                                    'bg-emerald-500/12 dark:bg-emerald-400/15 text-emerald-700 dark:text-emerald-300' => $followUpComplete,
                                    'bg-amber-500/14 dark:bg-amber-500/18 text-amber-700 dark:text-amber-300' => ! $followUpComplete,
                                ])>
                                    <x-heroicon-m-bell-alert class="w-4 h-4" />
                                </span>
                                <span class="truncate">Follow-Up (&gt; 30 Hari)</span>
                            </span>
                            <span @class([
                                'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums shrink-0',
                                'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' => $followUpComplete,
                                'bg-amber-500/14 text-amber-700 dark:text-amber-300' => ! $followUpComplete,
                            ])>
                                {{ number_format($summary['warning_critical_followed_up_percentage'], 1, ',', '.') }}%
                            </span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <div class="flex items-baseline gap-1.5 min-w-0">
                                <span @class([
                                    'text-2xl font-extrabold tracking-tight tabular-nums leading-none',
                                    'text-emerald-600 dark:text-emerald-400' => $followUpComplete,
                                    'text-amber-600 dark:text-amber-400' => ! $followUpComplete,
                                ])>
                                    {{ number_format($summary['warning_critical_followed_up_percentage'], 1, ',', '.') }}%
                                </span>
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate tabular-nums">
                                    ({{ $summary['warning_critical_followed_up'] }}/{{ $summary['warning_critical_total'] }} item)
                                </span>
                            </div>

                            <div class="w-full h-1.5 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500 {{ $followUpComplete ? 'bg-gradient-to-r from-emerald-500 to-teal-400' : 'bg-gradient-to-r from-[#F47920] to-amber-400' }}"
                                    style="width: {{ min(100, max(0, $summary['warning_critical_followed_up_percentage'])) }}%"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-black/[0.05] dark:border-white/[0.06] text-[11px] text-slate-500 dark:text-slate-400 truncate tabular-nums">
                        {{ $summary['warning_critical_followed_up'] }} dari {{ $summary['warning_critical_total'] }} item sudah ditindaklanjuti
                    </div>
                </div>

                {{-- KPI 4: Pemetaan Unit & PIC --}}
                <div class="rounded-2xl p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] flex flex-col justify-between gap-3">
                    <div class="flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                <span @class([
                                    'w-8 h-8 rounded-xl inline-flex items-center justify-center shrink-0',
                                    'bg-emerald-500/12 dark:bg-emerald-400/15 text-emerald-700 dark:text-emerald-300' => $picMappedComplete,
                                    'bg-sky-500/12 dark:bg-sky-400/15 text-sky-700 dark:text-sky-300' => ! $picMappedComplete,
                                ])>
                                    <x-heroicon-m-user-group class="w-4 h-4" />
                                </span>
                                <span class="truncate">Pemetaan Unit &amp; PIC</span>
                            </span>
                            <span @class([
                                'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums shrink-0',
                                'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' => $picMappedComplete,
                                'bg-sky-500/12 text-sky-700 dark:text-sky-300' => ! $picMappedComplete,
                            ])>
                                {{ number_format($summary['pic_mapped_percentage'], 1, ',', '.') }}%
                            </span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <div class="flex items-baseline gap-1.5 min-w-0">
                                <span @class([
                                    'text-2xl font-extrabold tracking-tight tabular-nums leading-none',
                                    'text-emerald-600 dark:text-emerald-400' => $picMappedComplete,
                                    'text-[#10141A] dark:text-white' => ! $picMappedComplete,
                                ])>
                                    {{ number_format($summary['pic_mapped_percentage'], 1, ',', '.') }}%
                                </span>
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate tabular-nums">
                                    ({{ $summary['pic_mapped_count'] }}/{{ $summary['outstanding_items'] }} item)
                                </span>
                            </div>

                            <div class="w-full h-1.5 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500 {{ $picMappedComplete ? 'bg-gradient-to-r from-emerald-500 to-teal-400' : 'bg-gradient-to-r from-[#0054A6] to-sky-400' }}"
                                    style="width: {{ min(100, max(0, $summary['pic_mapped_percentage'])) }}%"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-black/[0.05] dark:border-white/[0.06] text-[11px] text-slate-500 dark:text-slate-400 truncate tabular-nums">
                        {{ $summary['pic_mapped_count'] }} dari {{ $summary['outstanding_items'] }} item terpetakan
                    </div>
                </div>
            </div>

            {{-- Row 2: Distribusi 4 Zona Aging --}}
            <div class="relative z-10 flex flex-col gap-2">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                    Distribusi Zona Aging
                </span>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([
                        [
                            'key' => 'Normal',
                            'title' => 'Normal (0–14 Hari)',
                            'sub' => 'Notifikasi Awal',
                            'dot' => 'bg-emerald-500',
                            'bar' => 'bg-emerald-500',
                            'badge' => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300',
                            'ring' => 'border-black/[0.05] dark:border-white/[0.07]',
                        ],
                        [
                            'key' => 'Attention',
                            'title' => 'Attention (15–30 Hari)',
                            'sub' => 'Reminder PIC',
                            'dot' => 'bg-sky-500',
                            'bar' => 'bg-sky-500',
                            'badge' => 'bg-sky-500/12 text-sky-700 dark:text-sky-300',
                            'ring' => 'border-black/[0.05] dark:border-white/[0.07]',
                        ],
                        [
                            'key' => 'Warning',
                            'title' => 'Warning (31–60 Hari)',
                            'sub' => 'Konfirmasi AVP',
                            'dot' => 'bg-amber-500',
                            'bar' => 'bg-amber-500',
                            'badge' => 'bg-amber-500/14 text-amber-700 dark:text-amber-300',
                            'ring' => 'border-amber-500/20 dark:border-amber-500/20',
                        ],
                        [
                            'key' => 'Critical',
                            'title' => 'Critical (> 60 Hari)',
                            'sub' => 'Eskalasi VP',
                            'dot' => 'bg-rose-500',
                            'bar' => 'bg-rose-500',
                            'badge' => 'bg-rose-500/12 text-rose-700 dark:text-rose-300',
                            'ring' => 'border-rose-500/20 dark:border-rose-500/25',
                        ],
                    ] as $card)
                        @php
                            $z = $zones[$card['key']];
                            $zoneShare = $summary['outstanding_items'] > 0
                                ? (int) round(($z['items'] / $totalZoneItems) * 100)
                                : 0;
                        @endphp
                        <div class="rounded-2xl p-3.5 bg-slate-50/90 dark:bg-white/[0.03] border {{ $card['ring'] }} flex flex-col gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#10141A] dark:text-slate-100 min-w-0">
                                    <span class="w-2 h-2 rounded-full {{ $card['dot'] }} shrink-0"></span>
                                    <span class="truncate">{{ $card['title'] }}</span>
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums shrink-0 {{ $card['badge'] }}">
                                    {{ number_format($z['po_count'], 0, ',', '.') }} PO
                                </span>
                            </div>

                            <div class="flex items-baseline justify-between gap-2">
                                <div class="flex items-baseline gap-1 min-w-0">
                                    <span class="text-lg font-extrabold text-[#10141A] dark:text-white tabular-nums leading-none">
                                        {{ number_format($z['items'], 0, ',', '.') }}
                                    </span>
                                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">item</span>
                                </div>
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums shrink-0">
                                    {{ $fmt($z['value']) }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-0.5">
                                <div class="flex-1 h-1 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden">
                                    <div
                                        class="h-full rounded-full {{ $card['bar'] }} transition-all duration-500"
                                        style="width: {{ min(100, max(0, $zoneShare)) }}%"
                                    ></div>
                                </div>
                                <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400 shrink-0">
                                    {{ $card['sub'] }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Bento Card Kedua: Rekap per Unit Peminta --}}
        @if (! empty($pareto))
            <div class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 border-b border-black/[0.06] dark:border-white/[0.08] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                            <x-heroicon-m-building-office-2 class="w-4 h-4" />
                        </span>
                        <div class="flex flex-col leading-tight">
                            <h3 class="text-sm sm:text-base font-extrabold tracking-tight text-[#10141A] dark:text-white">
                                Rekap per Unit Peminta
                            </h3>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                Kontribusi nilai material tertahan berdasarkan unit peminta
                            </span>
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 tabular-nums">
                        <span>{{ count($pareto) }} Unit Teratas</span>
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/90 dark:bg-white/[0.025] border-b border-black/[0.05] dark:border-white/[0.06] text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="px-4 sm:px-5 py-2.5">Unit Peminta</th>
                                <th class="px-3 py-2.5 text-center">Item</th>
                                <th class="px-3 py-2.5 text-center">PO</th>
                                <th class="px-3 py-2.5 text-right">Nilai Tertahan</th>
                                <th class="px-3 py-2.5 text-right">Kontribusi</th>
                                <th class="px-4 sm:px-5 py-2.5 text-right">Kumulatif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.04] dark:divide-white/[0.05]">
                            @foreach ($pareto as $row)
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-white/[0.025] transition-colors">
                                    <td class="px-4 sm:px-5 py-2.5 font-semibold text-[#10141A] dark:text-slate-100">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $row['unit_name'] }}</span>
                                            @if ($row['is_pilot'])
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300">
                                                    Prioritas
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-medium text-slate-700 dark:text-slate-300 tabular-nums">
                                        {{ number_format($row['items'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-medium text-slate-700 dark:text-slate-300 tabular-nums">
                                        {{ number_format($row['po_count'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-bold text-[#10141A] dark:text-white tabular-nums">
                                        {{ $fmt($row['value']) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <div class="hidden sm:block w-14 h-1.5 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden">
                                                <div
                                                    class="h-full rounded-full bg-[#0054A6] dark:bg-[#60A5FA]"
                                                    style="width: {{ min(100, max(0, round($row['share_pct']))) }}%"
                                                ></div>
                                            </div>
                                            <span class="font-semibold text-slate-700 dark:text-slate-300 min-w-[3.2rem]">
                                                {{ number_format($row['share_pct'], 1, ',', '.') }}%
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 sm:px-5 py-2.5 text-right font-bold tabular-nums {{ $row['cumulative_pct'] <= 80.5 ? 'text-[#F47920] dark:text-orange-300' : 'text-slate-500 dark:text-slate-400' }}">
                                        {{ number_format($row['cumulative_pct'], 1, ',', '.') }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>

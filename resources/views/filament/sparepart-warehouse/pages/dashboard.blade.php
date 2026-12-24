<x-filament-panels::page>
    <div class="space-y-5">
        {{-- Baris 1: Bento Grid 12 Kolom (8 Welcome Liquid Glass + 4 Kalender & Jam WITA) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Kolom Kiri (8 kol): Welcome Bento Card (Selaras dengan Receiving) --}}
            <div class="lg:col-span-8">
                <div class="pkt-bento-card pkt-bento-welcome relative h-full rounded-[24px] overflow-hidden p-4 sm:p-5 flex flex-col gap-4">
                    {{-- Ambient Glow Korporat PKT & Watermark Pattern --}}
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.08),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.09),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.20),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.16),transparent_50%)]"></div>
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

                    {{-- Row 1: Sapaan + Cuaca Bontang --}}
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex flex-col min-w-0 gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                    Unit Pergudangan Sparepart &bull; Departemen PP&amp;P
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 border border-[#F47920]/25">
                                    {{ $roleSummary }}
                                </span>
                            </div>

                            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                                {{ $greeting }}, {{ $currentUser?->name ?? 'Pengguna' }}
                            </h2>

                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                Hak kelola:
                                <span class="font-semibold text-[#F47920] dark:text-orange-300">
                                    {{ $canManageAll ? 'Seluruh 6 Gudang (GS1–GS3)' : $assignedGroupLabel.' (Gudang lain hanya baca)' }}
                                </span>
                            </p>
                        </div>

                        {{-- Prakiraan Cuaca Bontang (Komponen Bersama) --}}
                        @include('filament.components.bontang-weather-pill')
                    </div>

                    {{-- Row 2: 3 Ringkasan Operasional Cepat --}}
                    <div class="relative z-10 flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                                Ringkasan Operasional
                            </span>
                            @if ($links['scan_receive'])
                                <a
                                    href="{{ $links['scan_receive'] }}"
                                    wire:navigate
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 hover:bg-[#F47920] hover:text-white transition-colors"
                                >
                                    <x-heroicon-m-qr-code class="w-3.5 h-3.5" />
                                    Scan Terima Transmittal
                                </a>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <a
                                href="{{ $links['scan_receive'] ?? '#' }}"
                                wire:navigate
                                class="pkt-glass-subcard group rounded-2xl p-3 hover:border-[#0054A6]/35 dark:hover:border-white/[0.16] transition-all flex flex-col gap-2"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                        <span class="w-6 h-6 rounded-lg inline-flex items-center justify-center shrink-0 bg-[#0054A6]/12 text-[#0054A6] dark:bg-[#83A2DB]/15 dark:text-[#93C5FD]">
                                            <x-heroicon-o-qr-code class="w-3.5 h-3.5" />
                                        </span>
                                        <span class="truncate">Transmittal Masuk</span>
                                    </span>
                                </div>
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                                        {{ number_format($kpis['pending_transmittals'], 0, ',', '.') }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold tabular-nums shrink-0 {{ $kpis['discrepancy_transmittals'] > 0 ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300' : 'bg-slate-200/75 dark:bg-white/[0.07] text-slate-500 dark:text-slate-400' }}">
                                        Selisih BOH: {{ $kpis['discrepancy_transmittals'] }}
                                    </span>
                                </div>
                            </a>

                            <a
                                href="{{ $links['rutin_mir'] }}"
                                wire:navigate
                                class="pkt-glass-subcard group rounded-2xl p-3 hover:border-[#F47920]/40 dark:hover:border-white/[0.16] transition-all flex flex-col gap-2"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                        <span class="w-6 h-6 rounded-lg inline-flex items-center justify-center shrink-0 bg-[#F47920]/12 text-[#F47920] dark:bg-[#F47920]/20 dark:text-orange-300">
                                            <x-heroicon-o-arrow-right-start-on-rectangle class="w-3.5 h-3.5" />
                                        </span>
                                        <span class="truncate">Antrean MIR Rutin &amp; TA</span>
                                    </span>
                                </div>
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                                        {{ number_format($kpis['pending_rutin_mir'] + $kpis['pending_ta_mir'], 0, ',', '.') }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold tabular-nums shrink-0 bg-slate-200/75 dark:bg-white/[0.07] text-slate-500 dark:text-slate-400">
                                        Rutin {{ $kpis['pending_rutin_mir'] }} &middot; TA {{ $kpis['pending_ta_mir'] }}
                                    </span>
                                </div>
                            </a>

                            <a
                                href="{{ $links['loans'] }}"
                                wire:navigate
                                class="pkt-glass-subcard group rounded-2xl p-3 hover:border-emerald-500/40 dark:hover:border-white/[0.16] transition-all flex flex-col gap-2"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 min-w-0">
                                        <span class="w-6 h-6 rounded-lg inline-flex items-center justify-center shrink-0 bg-emerald-500/12 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300">
                                            <x-heroicon-o-arrows-right-left class="w-3.5 h-3.5" />
                                        </span>
                                        <span class="truncate">Peminjaman Menunggu</span>
                                    </span>
                                </div>
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                                        {{ number_format($kpis['waiting_loans'], 0, ',', '.') }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 bg-slate-200/75 dark:bg-white/[0.07] text-slate-500 dark:text-slate-400">
                                        Receiving &rarr; Gudang
                                    </span>
                                </div>
                            </a>
                        </div>
                    </div>

                    {{-- Row 3: 3 Pintasan Cepat (Sinkron dengan Left Rail) --}}
                    <div class="relative z-10 mt-auto pt-3 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                                Pintasan Cepat
                            </span>

                            <button
                                type="button"
                                x-on:click="$dispatch('open-left-rail-settings')"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-[#F47920] dark:text-slate-400 dark:hover:text-orange-300 transition-colors cursor-pointer"
                            >
                                <x-heroicon-m-adjustments-horizontal class="w-3.5 h-3.5" />
                                Atur Pintasan
                            </button>
                        </div>

                        @if (! empty($shortcuts))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach ($shortcuts as $item)
                                    <a
                                        href="{{ $item['url'] }}"
                                        wire:navigate
                                        class="pkt-bento-shortcut pkt-glass-subcard group flex items-center gap-2.5 p-2.5 rounded-2xl hover:border-[#F47920]/45 transition-all duration-200"
                                    >
                                        <span class="w-8 h-8 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors duration-200">
                                            <x-filament::icon :icon="$item['icon']" class="w-4 h-4" />
                                        </span>
                                        <div class="flex flex-col min-w-0 flex-1 leading-tight">
                                            <span class="text-xs font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] dark:group-hover:text-orange-300 transition-colors">
                                                {{ $item['label'] }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                                {{ $item['group'] ?? 'Pintasan' }}
                                            </span>
                                        </div>
                                        <x-heroicon-m-chevron-right class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" />
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="pkt-glass-subcard rounded-2xl p-3 border-dashed text-xs text-slate-500 dark:text-slate-400">
                                Belum ada pintasan yang diatur. Klik tombol <strong>Atur Pintasan</strong> untuk memilih menu favorit Anda.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan (4 kol): Kalender & Waktu WITA (Identik dengan Receiving) --}}
            <div class="lg:col-span-4 h-full [&>div]:h-full">
                @livewire(\App\Filament\Widgets\DashboardCalendarClockWidget::class, [
                    'showPeriodBadge' => false,
                    'unitScope' => \App\Models\CalendarNote::UNIT_PERGUDANGAN,
                ])
            </div>
        </div>

        {{-- Baris 2: 5 Kartu KPI Operasional (Liquid Glass) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
            <a href="{{ $links['stocks'] }}" wire:navigate class="fi-wi-stats-overview-stat pkt-bento-card p-4 sm:p-5 flex flex-col gap-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Material Terdaftar</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                </div>
                <div class="text-2xl font-extrabold text-[#10141A] dark:text-white mt-1 tabular-nums">{{ number_format($kpis['total_sku'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-0.5">Tersebar di 6 SLoc</div>
            </a>

            <a href="{{ $links['scan_receive'] ?? '#' }}" wire:navigate class="fi-wi-stats-overview-stat pkt-bento-card p-4 sm:p-5 flex flex-col gap-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Transmittal Masuk</span>
                    <span class="w-2 h-2 rounded-full bg-[#0054A6] shrink-0"></span>
                </div>
                <div class="text-2xl font-extrabold text-[#0054A6] dark:text-sky-400 mt-1 tabular-nums">{{ number_format($kpis['pending_transmittals'], 0, ',', '.') }}</div>
                <div class="text-[11px] {{ $kpis['discrepancy_transmittals'] > 0 ? 'text-[#CE6969] font-bold' : 'text-slate-500 dark:text-slate-400' }} mt-0.5">
                    Selisih BOH: {{ $kpis['discrepancy_transmittals'] }} dokumen
                </div>
            </a>

            <a href="{{ $links['rutin_mir'] }}" wire:navigate class="fi-wi-stats-overview-stat pkt-bento-card p-4 sm:p-5 flex flex-col gap-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Antrean MIR Rutin &amp; TA</span>
                    <span class="w-2 h-2 rounded-full bg-[#F47920] shrink-0"></span>
                </div>
                <div class="text-2xl font-extrabold text-[#F47920] dark:text-orange-400 mt-1 tabular-nums">{{ number_format($kpis['pending_rutin_mir'] + $kpis['pending_ta_mir'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Rutin: {{ $kpis['pending_rutin_mir'] }} &middot; TA: {{ $kpis['pending_ta_mir'] }}</div>
            </a>

            <a href="{{ $links['loans'] }}" wire:navigate class="fi-wi-stats-overview-stat pkt-bento-card p-4 sm:p-5 flex flex-col gap-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Peminjaman Menunggu</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                </div>
                <div class="text-2xl font-extrabold text-[#10141A] dark:text-white mt-1 tabular-nums">{{ number_format($kpis['waiting_loans'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Serah terima Receiving &rarr; Gudang</div>
            </a>

            <a href="{{ $links['stocks'] }}" wire:navigate class="fi-wi-stats-overview-stat pkt-bento-card p-4 sm:p-5 flex flex-col gap-1 {{ $kpis['negative_boh'] > 0 ? '!border-[#CE6969]/60' : '' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold {{ $kpis['negative_boh'] > 0 ? 'text-[#B42318] dark:text-rose-300' : 'text-slate-500 dark:text-slate-400' }}">Alarm BOH Negatif</span>
                    <span class="w-2 h-2 rounded-full {{ $kpis['negative_boh'] > 0 ? 'bg-[#CE6969]' : 'bg-slate-400' }} shrink-0"></span>
                </div>
                <div class="text-2xl font-extrabold {{ $kpis['negative_boh'] > 0 ? 'text-[#CE6969] dark:text-rose-400' : 'text-[#10141A] dark:text-white' }} mt-1 tabular-nums">{{ number_format($kpis['negative_boh'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Perlu rekonsiliasi posting SAP</div>
            </a>
        </div>

        {{-- Baris 3: Ringkasan 6 Storage Location (3 Grup Gudang) --}}
        <div class="pkt-bento-card rounded-[24px] p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">
                        Kapasitas &amp; Hak Kelola
                    </span>
                    <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">
                        Ringkasan 6 Storage Location (3 Grup Gudang Sparepart)
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Seluruh 6 gudang dapat dipantau bersama; hak ubah dan transaksi mengikuti penugasan grup gudang.
                    </p>
                </div>
                <a
                    href="{{ $links['stocks'] }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F47920] hover:underline shrink-0"
                >
                    Lihat Semua Stok &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @foreach ($warehouseCards as $card)
                    <a
                        href="{{ $card['stock_url'] ?? $links['stocks'] }}"
                        wire:navigate
                        class="pkt-glass-subcard group rounded-2xl p-4 space-y-2.5 transition-all duration-200 hover:-translate-y-0.5 {{ $card['can_manage'] ? 'hover:border-[#F47920]/55' : 'hover:border-[#0054A6]/40' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg font-mono text-xs font-extrabold bg-slate-900 text-white dark:bg-white dark:text-slate-900">
                                {{ $card['sloc'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $card['can_manage'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25' : 'bg-slate-200/80 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                {{ $card['can_manage'] ? 'Kelola Penuh' : 'Hanya Baca' }}
                            </span>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-[#10141A] dark:text-white group-hover:text-[#F47920] dark:group-hover:text-orange-300 transition-colors">
                                {{ $card['name'] }}
                            </div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $card['group_name'] }} ({{ $card['group_code'] }})
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-black/[0.06] dark:border-white/[0.08] text-center">
                            <div>
                                <div class="text-xs font-extrabold text-[#10141A] dark:text-white tabular-nums">{{ number_format($card['sku_count'], 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">SKU</div>
                            </div>
                            <div>
                                <div class="text-xs font-extrabold {{ $card['neg_count'] > 0 ? 'text-[#CE6969] dark:text-rose-400' : 'text-[#10141A] dark:text-white' }} tabular-nums">{{ number_format($card['neg_count'], 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">BOH &lt; 0</div>
                            </div>
                            <div>
                                <div class="text-xs font-extrabold text-[#F47920] dark:text-orange-400 tabular-nums">{{ number_format($card['open_mir'], 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">MIR Aktif</div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Baris 4: Laporan Ramon D3 — Pelayanan Material, Inventori ABC (V1 vs PD) & Aging --}}
        @if (! empty($ramonData))
            <div class="pt-2 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Laporan Ramon D3</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                            Pelayanan Material, Laju Pakai &amp; ABC (V1 vs PD), Aging &amp; Balansitas
                        </h3>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $ramonData['snapshot']?->label ?? 'Baseline Ramon D3' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="wh_pelayanan_material" :ramon-data="$ramonData" key-suffix="wh" />
                    </div>
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="sp_balansitas" :ramon-data="$ramonData" key-suffix="wh" />
                    </div>
                    <div class="lg:col-span-12">
                        <x-ramon.widget-card widget-key="wh_inventory_abc" :ramon-data="$ramonData" key-suffix="wh" />
                    </div>
                    <div class="lg:col-span-12">
                        <x-ramon.widget-card widget-key="wh_aging_movement" :ramon-data="$ramonData" key-suffix="wh" />
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>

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
                        {{ $ramonData['snapshot']?->label ?? 'Baseline Ramon D3' }} &bull; Menampilkan {{ $totalEnabledCount }} dari {{ count($catalog) }} widget aktif.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 print:hidden">
                    @include('filament.components.bontang-weather-pill')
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
                @if ($ramonData['snapshots']->isNotEmpty())
                    <select wire:model.live="selectedRamonId" class="rounded-full text-xs font-semibold px-3 py-1.5 border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100">
                        @foreach ($ramonData['snapshots'] as $snap)
                            <option value="{{ $snap->id }}">{{ $snap->label }}</option>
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

        {{-- 3. Grid Widget Kustom (12 Kolom) --}}
        @if (empty($activeWidgets))
            <div class="pkt-bento-card rounded-[24px] p-10 text-center border border-dashed border-slate-300 dark:border-white/15 bg-white dark:bg-[#151B24]">
                <p class="text-sm font-bold text-[#10141A] dark:text-white">Belum ada widget aktif pada filter ini.</p>
                <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>Atur Widget Dashboard</strong> untuk memilih laporan dari tiap unit.</p>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                @foreach ($activeWidgets as $item)
                    <div class="{{ $item['span'] === 'full' ? 'lg:col-span-12' : 'lg:col-span-6' }}">
                        <x-ramon.widget-card
                            :widget-key="$item['key']"
                            :ramon-data="$ramonData"
                            :show-links="false"
                            :key-suffix="'exec-'.$item['span'].'-'.$selectedMonth.'-'.$selectedYear"
                        />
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

                        {{-- Daftar Widget & Urutan --}}
                        <div class="space-y-2">
                            @foreach ($draftWidgets as $index => $entry)
                                @php($meta = $catalog[$entry['key']] ?? null)
                                @if ($meta)
                                    @php($uMeta = $unitMeta[$meta['unit']] ?? ['short' => 'PP&P', 'badge_class' => 'bg-slate-200 text-slate-700'])
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-2xl border {{ $entry['enabled'] ? 'border-[#0054A6]/30 bg-[#0054A6]/[0.03] dark:bg-white/[0.04]' : 'border-black/[0.06] dark:border-white/[0.06] opacity-65' }}">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <input
                                                type="checkbox"
                                                wire:click="toggleWidget('{{ $entry['key'] }}')"
                                                @checked($entry['enabled'])
                                                class="w-4 h-4 rounded text-[#F47920] cursor-pointer"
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
</x-filament-panels::page>

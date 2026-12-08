<x-filament-panels::page>
    {{-- Ringkasan Status Bahan Kimia (Pola Bento Card konsisten dengan NonStockAgingOverviewWidget Receiving) --}}
    <div class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden p-4 sm:p-5 flex flex-col gap-4">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.07),transparent_46%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.18),transparent_50%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.14),transparent_48%)]"></div>
        <div class="pointer-events-none absolute -top-10 -right-10 w-44 h-44 select-none overflow-hidden">
            <img src="{{ asset('images/pattern/pkt-pattern-dark.png') }}" alt="" class="w-full h-full object-contain dark:hidden opacity-[0.06]" />
            <img src="{{ asset('images/pattern/pkt-pattern-white.png') }}" alt="" class="w-full h-full object-contain hidden dark:block opacity-[0.05]" />
        </div>

        {{-- Header Bar --}}
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="flex flex-col min-w-0 gap-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                        Perencanaan Non-SP &amp; Jasa
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300 tabular-nums">
                        {{ $totalMaterials }} Material &bull; {{ $totalOes }} OE &bull; {{ $totalTkdn }} TKDN
                    </span>
                </div>
                <h3 class="text-lg sm:text-xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                    Ringkasan Stok, OE/HPS, TKDN &amp; Teks PR SAP Bahan Kimia
                </h3>
            </div>

            @if ($latestTaxRate)
                <div class="inline-flex flex-wrap items-center gap-2 self-start sm:self-auto px-3 py-1.5 rounded-full text-[11px] font-semibold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] border border-[#0054A6]/15 tabular-nums">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <span>Kurs Pajak ({{ $latestTaxRate->period_start?->format('d/m') }}&ndash;{{ $latestTaxRate->period_end?->format('d/m') }}):</span>
                    <strong class="font-extrabold">USD {{ number_format((float) $latestTaxRate->usd_rate, 0, ',', '.') }}</strong>
                </div>
            @else
                <div class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-500/10 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                    <span>Kurs Pajak mingguan belum diatur (Kelola Data)</span>
                </div>
            @endif
        </div>

        {{-- 5 Kartu Ringkasan Status --}}
        @php
            $cards = [
                ['tab' => 'urgent', 'label' => 'Segera Buat PR', 'count' => $statusCounts['urgent'] ?? 0, 'dot' => 'bg-rose-500', 'text' => 'text-rose-600 dark:text-rose-400', 'sub' => 'Stok kritis / melewati jadwal'],
                ['tab' => 'soon', 'label' => 'Siapkan PR (≤30 Hr)', 'count' => $statusCounts['soon'] ?? 0, 'dot' => 'bg-amber-500', 'text' => 'text-amber-600 dark:text-amber-400', 'sub' => 'Mendekati rencana PR'],
                ['tab' => 'pr', 'label' => 'Sudah Ada PR / PO', 'count' => $statusCounts['pr'] ?? 0, 'dot' => 'bg-[#0054A6]', 'text' => 'text-[#0054A6] dark:text-[#83A2DB]', 'sub' => 'Dalam proses pengadaan'],
                ['tab' => 'ok', 'label' => 'Stok Aman', 'count' => $statusCounts['ok'] ?? 0, 'dot' => 'bg-emerald-500', 'text' => 'text-emerald-600 dark:text-emerald-400', 'sub' => 'Kecukupan di atas ROP'],
                ['tab' => 'cek', 'label' => 'Cek Manual', 'count' => $statusCounts['cek'] ?? 0, 'dot' => 'bg-slate-400', 'text' => 'text-slate-600 dark:text-slate-300', 'sub' => 'Data pemakaian belum lengkap'],
            ];
        @endphp

        <div class="relative z-10 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3">
            @foreach ($cards as $card)
                <button
                    type="button"
                    wire:click="$set('activeTab', '{{ $card['tab'] }}')"
                    @class([
                        'text-left rounded-2xl p-3.5 bg-slate-50/90 dark:bg-white/[0.03] border transition-all cursor-pointer hover:border-[#F47920]/45 hover:bg-white dark:hover:bg-white/[0.05] flex flex-col gap-1.5',
                        'border-[#F47920] ring-2 ring-[#F47920]/20' => $activeTab === $card['tab'],
                        'border-black/[0.05] dark:border-white/[0.07]' => $activeTab !== $card['tab'],
                    ])
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ $card['label'] }}</span>
                        <span class="w-2 h-2 rounded-full {{ $card['dot'] }} shrink-0"></span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl font-extrabold tracking-tight tabular-nums leading-none {{ $card['text'] }}">
                            {{ number_format((int) $card['count'], 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">material</span>
                    </div>
                    <span class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">{{ $card['sub'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Tab Cepat Operasional Native Filament (Identik dengan NonStockAgingMonitoring & MonitoringMaterial Receiving) --}}
    @if (count($tabs = $this->getTabs()))
        <x-filament::tabs>
            @foreach ($tabs as $tabKey => $tab)
                <x-filament::tabs.item
                    :active="$activeTab === $tabKey"
                    wire:click="$set('activeTab', '{{ $tabKey }}')"
                    :badge="$tab->getBadge()"
                    :badge-color="$tab->getBadgeColor()"
                >
                    {{ $tab->getLabel() ?? $this->generateTabLabel($tabKey) }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>
    @endif

    {{-- Tabel Native Filament (Identik dengan tabel di Receiving) --}}
    {{ $this->table }}
</x-filament-panels::page>

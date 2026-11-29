<x-filament-panels::page>
    {{-- Selector Cakupan MRP Type (Segmented Bento Pill Bar) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                Cakupan MRP
            </span>

            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-2xl bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs">
                @foreach ([
                    'NONSTOCK' => 'NONSTOCK',
                    'PD' => 'PD',
                    'NONSTOCK_PD' => 'NONSTOCK + PD',
                    'INVESTASI' => 'INVESTASI',
                    'ALL' => 'Semua',
                ] as $scopeKey => $scopeLabel)
                    <button
                        type="button"
                        wire:click="setMrpScope('{{ $scopeKey }}')"
                        wire:loading.attr="disabled"
                        @class([
                            'rounded-xl px-3 py-1.5 text-xs font-bold transition-all duration-150 cursor-pointer disabled:opacity-60',
                            'bg-[#F47920] text-white shadow-xs' => $mrpScope === $scopeKey,
                            'text-slate-600 hover:text-[#10141A] hover:bg-slate-100/80 dark:text-slate-300 dark:hover:text-white dark:hover:bg-white/[0.06]' => $mrpScope !== $scopeKey,
                        ])
                    >
                        {{ $scopeLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <div
            wire:loading.flex
            wire:target="setMrpScope, activeTab"
            class="items-center gap-2 px-3 py-1.5 rounded-full bg-[#F47920]/10 dark:bg-[#F47920]/15 text-xs font-semibold text-[#F47920] dark:text-orange-300"
        >
            <x-filament::loading-indicator class="h-3.5 w-3.5" />
            <span>Memuat data...</span>
        </div>
    </div>

    {{-- Ringkasan (Lazy Loaded dengan Skeleton Shimmer) --}}
    @livewire(\App\Filament\Widgets\NonStockAgingOverviewWidget::class, ['mrpScope' => $mrpScope, 'lazy' => true], key('aging-overview-'.$mrpScope.'-'.$refreshCounter))

    {{-- Tab Cepat Operasional --}}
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

    {{ $this->table }}
</x-filament-panels::page>

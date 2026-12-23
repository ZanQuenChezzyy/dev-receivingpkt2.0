<x-filament-panels::page>
    <div class="space-y-5">
        {{-- Filter Segmented Bar --}}
        <div class="pkt-bento-card rounded-[24px] p-4 sm:p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5">
                @foreach (['all' => 'Semua Asal', 'Carryover' => 'Carry Over', 'Baru' => 'Baru 2026'] as $key => $label)
                    <button type="button" wire:click="setOriginFilter('{{ $key }}')"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer {{ $originFilter === $key ? 'bg-[#F47920] text-white border-[#F47920]' : 'bg-slate-50 dark:bg-white/[0.04] text-slate-700 dark:text-slate-200 border-black/[0.07] dark:border-white/[0.09]' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['all' => 'Semua Kategori', 'Pabrik' => 'Pabrik', 'Non-Pabrik' => 'Non-Pabrik'] as $key => $label)
                    <button type="button" wire:click="setCategoryFilter('{{ $key }}')"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer {{ $categoryFilter === $key ? 'bg-[#0054A6] text-white border-[#0054A6]' : 'bg-slate-50 dark:bg-white/[0.04] text-slate-700 dark:text-slate-200 border-black/[0.07] dark:border-white/[0.09]' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Matriks per UKPA --}}
        <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
            <h2 class="text-base font-extrabold text-[#10141A] dark:text-white mb-4">
                Status Investasi Rutin per UKPA ({{ number_format($totalItems, 0, ',', '.') }} Item)
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10 text-[10.5px] uppercase text-slate-500 dark:text-slate-400">
                            <th class="text-left py-2.5 px-3">UKPA</th>
                            <th class="text-right py-2.5 px-2">Total</th>
                            <th class="text-right py-2.5 px-2">PI</th>
                            <th class="text-right py-2.5 px-2">PKT</th>
                            @foreach ($stages as $stage)
                                <th class="text-right py-2.5 px-2 whitespace-nowrap">{{ \Illuminate\Support\Str::before($stage, ' (') }}</th>
                            @endforeach
                            <th class="text-right py-2.5 px-3">RKAP (Rp M)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($byUkpa as $row)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                <td class="py-2.5 px-3 font-bold text-[#10141A] dark:text-white whitespace-nowrap">
                                    <a href="{{ \App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource::getUrl('index', ['tableFilters' => ['ukpa' => ['value' => $row['ukpa']]]]) }}" wire:navigate class="hover:text-[#F47920]">
                                        {{ $row['ukpa'] }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-2 text-right font-bold tabular-nums">{{ $row['total'] }}</td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-amber-600 dark:text-amber-400">{{ $row['pi'] }}</td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-emerald-600 dark:text-emerald-400">{{ $row['pkt'] }}</td>
                                @foreach ($stages as $stage)
                                    <td class="py-2.5 px-2 text-right tabular-nums text-slate-600 dark:text-slate-300">
                                        {{ $row['stages'][$stage] ?: '-' }}
                                    </td>
                                @endforeach
                                <td class="py-2.5 px-3 text-right font-semibold tabular-nums">
                                    {{ number_format($row['rkap'] / 1_000_000_000, 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-slate-300 dark:border-white/20 font-bold bg-slate-50/70 dark:bg-white/[0.03]">
                        <tr>
                            <td class="py-2.5 px-3">TOTAL</td>
                            <td class="py-2.5 px-2 text-right tabular-nums">{{ $totalItems }}</td>
                            <td class="py-2.5 px-2 text-right tabular-nums">{{ $totalPi }}</td>
                            <td class="py-2.5 px-2 text-right tabular-nums">{{ $totalPkt }}</td>
                            @foreach ($byStage as $s)
                                <td class="py-2.5 px-2 text-right tabular-nums">{{ $s['count'] }}</td>
                            @endforeach
                            <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($totalRkap / 1_000_000_000, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Rekap Nilai RKAP per Tahap --}}
        <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
            <h2 class="text-base font-extrabold text-[#10141A] dark:text-white mb-4">
                Rekap Nilai RKAP per Tahap Progress
            </h2>
            <div class="space-y-3">
                @foreach ($byStage as $s)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-[#10141A] dark:text-slate-100">{{ $s['stage'] }} <span class="text-slate-400">({{ $s['count'] }} item)</span></span>
                            <span class="font-bold tabular-nums text-[#0054A6] dark:text-[#93C5FD]">
                                Rp {{ number_format($s['rkap'] / 1_000_000_000, 2, ',', '.') }} M ({{ number_format($s['pct_value'], 2, ',', '.') }}%)
                            </span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920]" style="width: {{ min(100, $s['pct_value']) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>

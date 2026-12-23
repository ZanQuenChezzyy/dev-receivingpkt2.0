<x-filament-panels::page>
    <div class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($warehouses as $wh)
                <div class="pkt-bento-card rounded-[20px] p-4 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono bg-[#0054A6]/10 text-[#0054A6] dark:text-[#93C5FD]">{{ $wh->storage_location }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $wh->group_name }}</span>
                    </div>
                    <h3 class="text-sm font-bold text-[#10141A] dark:text-white mt-2">{{ $wh->name }}</h3>
                    <div class="flex items-baseline justify-between mt-3">
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ number_format((int) $wh->total_items, 0, ',', '.') }} item</span>
                        <span class="text-sm font-extrabold tabular-nums text-[#F47920]">Rp {{ number_format((float) $wh->total_value / 1_000_000_000, 2, ',', '.') }} M</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @foreach ($groups as $mrp => $rows)
                <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">MRP Type: {{ $mrp }}</h3>
                        <span class="text-xs font-bold text-[#0054A6] dark:text-[#93C5FD]">
                            {{ number_format((int) $rows->sum('total_items'), 0, ',', '.') }} item • Rp {{ number_format((float) $rows->sum('total_value') / 1_000_000_000, 2, ',', '.') }} M
                        </span>
                    </div>
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-slate-500 dark:text-slate-400">
                                <th class="text-left py-2">ABC Indikator</th>
                                <th class="text-right py-2">Jumlah Item</th>
                                <th class="text-right py-2">Nilai (Rp M)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="py-2 font-bold">{{ $row->abc }}</td>
                                    <td class="py-2 text-right tabular-nums">{{ number_format((int) $row->total_items, 0, ',', '.') }}</td>
                                    <td class="py-2 text-right tabular-nums font-semibold">{{ number_format((float) $row->total_value / 1_000_000_000, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="space-y-5">
        <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">
                        Tracking Mingguan Perencanaan Sparepart
                    </span>
                    <h2 class="text-lg font-extrabold text-[#10141A] dark:text-white mt-0.5">
                        Realisasi &amp; Akumulasi Target per PIC
                    </h2>
                </div>
                <a
                    href="{{ \App\Filament\PlanningSparepart\Resources\RolItems\RolItemResource::getUrl('index') }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-[#F47920] text-white hover:opacity-90 transition"
                >
                    Buka Antrean ROL
                </a>
            </div>

            @if ($periods->isEmpty())
                <div class="rounded-2xl p-6 text-center text-sm text-slate-500 dark:text-slate-400 border border-dashed border-slate-300 dark:border-white/15">
                    Belum ada data progress PIC. Impor file Excel ROL Sparepart untuk mengisi matriks ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10">
                                <th class="sticky left-0 z-10 bg-white dark:bg-[#151B24] text-left py-2.5 px-3 font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400" rowspan="2">
                                    PIC
                                </th>
                                @foreach ($periods as $period)
                                    <th class="text-center py-2 px-2 font-bold text-[#0054A6] dark:text-[#93C5FD] border-l border-slate-200 dark:border-white/10 whitespace-nowrap" colspan="3">
                                        {{ $period['label'] }}
                                    </th>
                                @endforeach
                            </tr>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-400">
                                @foreach ($periods as $period)
                                    <th class="py-1.5 px-2 text-right border-l border-slate-200 dark:border-white/10">Real</th>
                                    <th class="py-1.5 px-2 text-right">Target</th>
                                    <th class="py-1.5 px-2 text-right">Kurang</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @foreach ($matrix as $row)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                    <td class="sticky left-0 z-10 bg-white dark:bg-[#151B24] py-2.5 px-3 font-bold text-[#10141A] dark:text-white whitespace-nowrap">
                                        {{ $row['pic'] }}
                                    </td>
                                    @foreach ($periods as $period)
                                        @php($cell = $row['periods'][$period['label']] ?? null)
                                        <td class="py-2.5 px-2 text-right tabular-nums border-l border-slate-200/70 dark:border-white/10 font-semibold text-[#10141A] dark:text-slate-100">
                                            {{ $cell ? number_format($cell->total_realisasi, 0, ',', '.') : '-' }}
                                            @if ($cell && $cell->realisasi_ta_p4 > 0)
                                                <span class="block text-[9.5px] font-normal text-slate-400">R:{{ $cell->realisasi_rutin }} / TA:{{ $cell->realisasi_ta_p4 }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-2 text-right tabular-nums text-slate-500 dark:text-slate-400">
                                            {{ $cell ? number_format($cell->target_akumulasi, 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="py-2.5 px-2 text-right tabular-nums font-bold {{ ($cell?->kekurangan_akhir ?? 0) > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                            {{ $cell ? number_format($cell->kekurangan_akhir, 0, ',', '.') : '-' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-slate-300 dark:border-white/20 bg-slate-50/70 dark:bg-white/[0.03]">
                            <tr class="font-bold">
                                <td class="sticky left-0 z-10 bg-slate-50 dark:bg-[#19212c] py-2.5 px-3 text-[#10141A] dark:text-white">TOTAL</td>
                                @foreach ($periods as $period)
                                    <td class="py-2.5 px-2 text-right tabular-nums border-l border-slate-200 dark:border-white/10">{{ number_format($period['total_realisasi'], 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-2 text-right tabular-nums">{{ number_format($period['target_akumulasi'], 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-2 text-right tabular-nums {{ $period['kekurangan_akhir'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ number_format($period['kekurangan_akhir'], 0, ',', '.') }}</td>
                                @endforeach
                            </tr>
                            <tr class="text-[11px] text-slate-600 dark:text-slate-300">
                                <td class="sticky left-0 z-10 bg-slate-50 dark:bg-[#19212c] py-2 px-3 font-semibold">Total / Sisa ROL</td>
                                @foreach ($periods as $period)
                                    <td class="py-2 px-2 text-center tabular-nums border-l border-slate-200 dark:border-white/10" colspan="3">
                                        @if ($period['total_rol'] > 0)
                                            {{ number_format($period['total_rol'], 0, ',', '.') }} / <span class="font-bold text-[#F47920]">{{ number_format($period['sisa_rol'], 0, ',', '.') }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>

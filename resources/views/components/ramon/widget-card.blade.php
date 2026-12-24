@props([
    'widgetKey',
    'ramonData',
    'showLinks' => true,
    'keySuffix' => 'default',
])

@php
    $meta = $ramonData['catalog'][$widgetKey] ?? null;
    $unitKey = $meta['unit'] ?? 'department_bod';
    $unitMeta = $ramonData['unit_meta'][$unitKey] ?? ['short' => 'PP&P', 'badge_class' => 'bg-slate-200 text-slate-700'];
    $snapshotId = $ramonData['snapshot']?->id ?? 0;
@endphp

@if ($meta)
    <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] h-full flex flex-col gap-3.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $unitMeta['badge_class'] }}">
                    {{ $unitMeta['short'] }}
                </span>
                <h3 class="text-sm sm:text-base font-extrabold text-[#10141A] dark:text-white mt-1.5 leading-snug">
                    {{ $meta['title'] }}
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $meta['description'] }}
                </p>
            </div>
        </div>

        @switch($widgetKey)
            @case('sp_balansitas')
                @php($d = $ramonData['sp_balansitas'])
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div class="pkt-glass-subcard rounded-2xl p-2.5">
                        <span class="text-[10px] text-slate-400 font-semibold block">Capaian</span>
                        <strong class="text-sm font-extrabold tabular-nums text-[#F47920]">Rp {{ number_format($d['actual'], 0, ',', '.') }} M</strong>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-2.5">
                        <span class="text-[10px] text-slate-400 font-semibold block">Target / D1</span>
                        <strong class="text-sm font-extrabold tabular-nums text-[#0054A6] dark:text-[#93C5FD]">{{ number_format($d['target'], 0, ',', '.') }} / {{ number_format($d['d1_target'], 0, ',', '.') }} M</strong>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-2.5">
                        <span class="text-[10px] text-slate-400 font-semibold block">Realisasi</span>
                        <strong class="text-sm font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($d['realization_pct'], 0) }}%</strong>
                    </div>
                </div>
                <x-ramon.chart :id="'c-sp-bal-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="230px" />
                @break

            @case('sp_sla_pr')
                @php($d = $ramonData['sp_sla_pr'])
                <div class="flex items-center justify-between pkt-glass-subcard rounded-2xl px-3.5 py-2.5 text-xs">
                    <span>Lead Time Rata-rata: <strong class="text-[#0054A6] dark:text-[#93C5FD] tabular-nums">{{ number_format($d['avg_days'], 1, ',', '.') }} Hari</strong> (SLA {{ number_format($d['target_days'], 0) }} Hari)</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $d['within_sla'] ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">
                        {{ $d['within_sla'] ? 'Memenuhi SLA' : 'Di Atas SLA' }}
                    </span>
                </div>
                <x-ramon.chart :id="'c-sp-sla-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="230px" />
                @break

            @case('sp_investasi_curve')
                @php($d = $ramonData['sp_investasi'])
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    <div class="pkt-glass-subcard rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">Total Item</span><strong class="text-base font-extrabold tabular-nums">{{ number_format($d['total_items'], 0, ',', '.') }}</strong> <span class="text-[10px] text-slate-400">({{ $d['carryover'] }} CO / {{ $d['baru'] }} Baru)</span></div>
                    <div class="pkt-glass-subcard rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">RKAP</span><strong class="text-base font-extrabold tabular-nums text-[#0054A6] dark:text-[#93C5FD]">Rp {{ number_format($d['total_rkap_b'], 1, ',', '.') }} M</strong></div>
                    <div class="pkt-glass-subcard rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">Realisasi</span><strong class="text-base font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($d['total_real_b'], 1, ',', '.') }} M ({{ $d['real_pct'] }}%)</strong></div>
                    <div class="pkt-glass-subcard rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">Prognosa</span><strong class="text-base font-extrabold tabular-nums text-[#F47920]">Rp {{ number_format($d['total_prog_b'], 1, ',', '.') }} M ({{ $d['prog_pct'] }}%)</strong></div>
                </div>
                <x-ramon.chart :id="'c-sp-inv-'.$ramonData['year'].'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="260px" />
                @break

            @case('sp_investasi_funnel')
                @php($d = $ramonData['sp_investasi'])
                <div class="space-y-2.5">
                    @foreach ($d['stages'] as $st)
                        <div>
                            <div class="flex justify-between text-xs mb-0.5">
                                <span class="font-semibold text-[#10141A] dark:text-slate-100 truncate pr-2">{{ $st['label'] }}</span>
                                <span class="font-bold tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $st['count'] }} item • {{ number_format($st['rkap_b'], 1, ',', '.') }} M</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920]" style="width: {{ min(100, $st['pct']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if (! empty($d['ukpas']))
                    <div class="pt-2 border-t border-slate-100 dark:border-white/[0.06] flex flex-wrap gap-1.5 text-[10.5px]">
                        @foreach (array_slice($d['ukpas'], 0, 6) as $u)
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-white/[0.06] font-semibold">
                                {{ $u['ukpa'] }}: <strong>{{ $u['total'] }}</strong>
                            </span>
                        @endforeach
                    </div>
                @endif
                @break

            @case('sp_rol_pic')
                @php($d = $ramonData['sp_rol_pic'])
                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 text-center text-xs">
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Total ROL</span><strong class="font-extrabold tabular-nums">{{ number_format($d['total_rol'], 0, ',', '.') }}</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-rose-500 block">Critical</span><strong class="font-extrabold tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($d['critical'], 0, ',', '.') }}</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-amber-500 block">MMM Urgent</span><strong class="font-extrabold tabular-nums text-amber-600">{{ number_format($d['mmm_urgent'], 0, ',', '.') }}</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-emerald-500 block">Asset Bebas</span><strong class="font-extrabold tabular-nums text-emerald-600">{{ number_format($d['asset_unused'], 0, ',', '.') }}</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-[#0054A6] block">Tim Rotor</span><strong class="font-extrabold tabular-nums">{{ number_format($d['rotor_total'], 0, ',', '.') }}</strong></div>
                </div>
                <x-ramon.chart :id="'c-sp-pic-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                @break

            @case('sp_shp_kataloging')
                @php($d = $ramonData['sp_shp'])
                <div class="space-y-3 text-xs">
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="font-semibold">Stock Holding Policy (SHP)</span>
                            <span class="font-bold tabular-nums">{{ number_format($d['shp_evaluated'], 0, ',', '.') }} / {{ number_format($d['shp_total'], 0, ',', '.') }} ({{ $d['shp_pct'] }}%)</span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-[#0054A6]" style="width: {{ min(100, $d['shp_pct']) }}%"></div></div>
                        <div class="grid grid-cols-3 gap-2 mt-2 text-center">
                            <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">V1 → PD</span><strong class="text-emerald-600 tabular-nums">{{ number_format($d['v1_to_pd_count'], 0, ',', '.') }}</strong><span class="block text-[9.5px] text-slate-400">Hemat {{ number_format($d['v1_to_pd_saving_b'], 1, ',', '.') }} M</span></div>
                            <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">PD → V1</span><strong class="text-[#0054A6] tabular-nums">{{ number_format($d['pd_to_v1_count'], 0, ',', '.') }}</strong><span class="block text-[9.5px] text-slate-400">{{ number_format($d['pd_to_v1_value_b'], 1, ',', '.') }} M</span></div>
                            <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Obsolete X</span><strong class="text-rose-600 tabular-nums">{{ number_format($d['obsolete_count'], 0, ',', '.') }}</strong><span class="block text-[9.5px] text-slate-400">{{ number_format($d['obsolete_value_b'], 1, ',', '.') }} M</span></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1"><span class="font-semibold">Kataloging Harmonisasi PI</span><span class="font-bold tabular-nums">{{ $d['catalog_pct'] }}% ({{ number_format($d['catalog_final'], 0, ',', '.') }} final)</span></div>
                        <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $d['catalog_pct']) }}%"></div></div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1"><span class="font-semibold">Pengecekan Duplikasi Material</span><span class="font-bold tabular-nums">{{ number_format($d['dup_reviewed'], 0, ',', '.') }} / {{ number_format($d['dup_total'], 0, ',', '.') }} ({{ $d['dup_pct'] }}%)</span></div>
                        <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-[#F47920]" style="width: {{ min(100, $d['dup_pct']) }}%"></div></div>
                    </div>
                </div>
                @break

            @case('nonsp_npk_projection')
                @php($d = $ramonData['nonsp_npk'])
                <x-ramon.chart :id="'c-npk-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="240px" />
                @if (! empty($d['vessels']))
                    <div class="overflow-x-auto pt-2 border-t border-slate-100 dark:border-white/[0.06]">
                        <table class="w-full text-[11px]">
                            <thead class="text-slate-400 uppercase border-b border-slate-200 dark:border-white/10">
                                <tr>
                                    <th class="text-left py-1.5 pr-2">Material</th>
                                    <th class="text-right py-1.5 px-2">Qty (Ton)</th>
                                    <th class="text-left py-1.5 px-2">Seller / Origin</th>
                                    <th class="text-left py-1.5 px-2">Vessel</th>
                                    <th class="text-right py-1.5 pl-2">ETA</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                                @foreach ($d['vessels'] as $v)
                                    <tr>
                                        <td class="py-1.5 pr-2 font-bold">{{ $v['material'] }}</td>
                                        <td class="py-1.5 px-2 text-right tabular-nums">{{ number_format((float) ($v['qty_ton'] ?? 0), 0, ',', '.') }}</td>
                                        <td class="py-1.5 px-2 text-slate-600 dark:text-slate-300">{{ $v['seller'] }} ({{ $v['origin'] }})</td>
                                        <td class="py-1.5 px-2">{{ $v['vessel'] }}</td>
                                        <td class="py-1.5 pl-2 text-right font-semibold text-[#F47920]">{{ $v['eta'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @break

            @case('nonsp_critical_materials')
                @php($d = $ramonData['nonsp_critical'])
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="text-[10.5px] uppercase text-slate-400 border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="text-left py-2 pr-2">Material</th>
                                <th class="text-right py-2 px-2">Safety</th>
                                <th class="text-right py-2 px-2">BOH</th>
                                <th class="text-left py-2 px-2">PR / PO</th>
                                <th class="text-left py-2 px-2">Keterangan</th>
                                <th class="text-right py-2 pl-2">User</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                            @foreach ($d['items'] as $it)
                                @php($sevClass = match ($it['severity'] ?? '') { 'critical' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400', 'warning' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', default => 'bg-sky-500/15 text-sky-700 dark:text-sky-300' })
                                <tr>
                                    <td class="py-2 pr-2 font-bold">
                                        <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold mr-1 {{ $sevClass }}">{{ $it['category'] }}</span>
                                        {{ $it['name'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right tabular-nums">{{ $it['safety_stock'] }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums font-bold">{{ $it['boh'] }}</td>
                                    <td class="py-2 px-2 font-mono text-[11px]">{{ $it['pr_po'] }}</td>
                                    <td class="py-2 px-2 text-slate-600 dark:text-slate-300">{{ $it['note'] }}</td>
                                    <td class="py-2 pl-2 text-right font-semibold">{{ $it['user'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (! empty($d['notes']))
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $d['notes'] }}</p>
                @endif
                @break

            @case('nonsp_karung_stock')
                @php($d = $ramonData['nonsp_karung'])
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] text-slate-400 font-semibold block">Karung Urea (Rp {{ number_format($d['urea']['value_billion'], 1, ',', '.') }} M)</span>
                        <strong class="text-sm font-extrabold tabular-nums">{{ number_format($d['urea']['total_stock'], 0, ',', '.') }} lbr</strong>
                        <span class="block text-[10px] text-slate-500">Kap. {{ number_format($d['urea']['capacity'], 0, ',', '.') }} lbr</span>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] text-slate-400 font-semibold block">Karung NPK (Rp {{ number_format($d['npk']['value_billion'], 1, ',', '.') }} M)</span>
                        <strong class="text-sm font-extrabold tabular-nums text-[#F47920]">{{ number_format($d['npk']['total_stock'], 0, ',', '.') }} lbr</strong>
                        <span class="block text-[10px] text-slate-500">Kap. {{ number_format($d['npk']['capacity'], 0, ',', '.') }} lbr</span>
                    </div>
                </div>
                <x-ramon.chart :id="'c-karung-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                @break

            @case('nonsp_sentralisasi')
                @php($d = $ramonData['nonsp_sentralisasi'])
                <x-ramon.chart :id="'c-sentra-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="260px" />
                @break

            @case('rec_sla_receiving')
                @php($d = $ramonData['rec_sla'])
                <div class="grid grid-cols-3 gap-2 text-xs text-center">
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Barang</span><strong class="text-sm font-extrabold text-[#0054A6] tabular-nums">{{ number_format($d['latest_barang'], 1, ',', '.') }}%</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Jasa</span><strong class="text-sm font-extrabold text-[#F47920] tabular-nums">{{ number_format($d['latest_jasa'], 1, ',', '.') }}%</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Target</span><strong class="text-sm font-extrabold text-emerald-600 tabular-nums">{{ number_format($d['target_pct'], 0) }}%</strong></div>
                </div>
                <x-ramon.chart :id="'c-rec-sla-'.$snapshotId.'-'.$keySuffix" type="line" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                @break

            @case('rec_vendor_vpr')
                @php($d = $ramonData['rec_vendor'])
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                    <x-ramon.chart :id="'c-rec-vm-'.$snapshotId.'-'.$keySuffix" type="doughnut" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                    <div class="space-y-2 text-xs">
                        <div class="font-bold text-[#10141A] dark:text-white">VPR ({{ $d['vpr_total'] }} Rekanan)</div>
                        @foreach ($d['vpr'] as $v)
                            <div class="flex items-center justify-between pkt-glass-subcard rounded-xl px-3 py-2">
                                <span class="font-semibold">{{ $v['label'] }}</span>
                                <span class="font-extrabold tabular-nums">{{ $v['count'] }} ({{ $v['pct'] }}%)</span>
                            </div>
                        @endforeach
                        <div class="text-[10.5px] text-slate-500 pt-1">Total rekanan: <strong>{{ number_format($d['total'], 0, ',', '.') }}</strong> ({{ $d['as_of'] }})</div>
                    </div>
                </div>
                @break

            @case('rec_grs_overview')
                @php($d = $ramonData['rec_grs'])
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    @foreach ($d['rows'] as $row)
                        <div class="pkt-glass-subcard rounded-2xl p-3">
                            <span class="text-[10px] font-bold text-[#0054A6] dark:text-[#93C5FD] block">GRS {{ $row['mrp'] }}</span>
                            <strong class="text-sm font-extrabold tabular-nums block mt-0.5">Rp {{ number_format($row['value'] / 1_000_000, 1, ',', '.') }} Jt</strong>
                            <span class="text-[10.5px] text-slate-500 tabular-nums">{{ number_format($row['items'], 0, ',', '.') }} item</span>
                        </div>
                    @endforeach
                </div>
                <x-ramon.chart :id="'c-rec-grs-'.$d['month'].'-'.$d['year'].'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                @break

            @case('rec_nonstock_concern')
                @php($d = $ramonData['rec_nonstock'])
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] text-slate-400 block">Penurunan Non-Stock</span>
                        <strong class="text-lg font-extrabold text-emerald-600 tabular-nums">Rp {{ number_format($d['non_stock_b'], 1, ',', '.') }} M</strong>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] text-slate-400 block">Penurunan ND</span>
                        <strong class="text-lg font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">Rp {{ number_format($d['nd_b'], 1, ',', '.') }} M</strong>
                    </div>
                </div>
                <x-ramon.chart :id="'c-rec-ns-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="200px" />
                @break

            @case('wh_pelayanan_material')
                @php($d = $ramonData['wh_pelayanan'])
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Bulanan</span><strong class="text-sm font-extrabold text-[#0054A6] tabular-nums">{{ number_format($d['monthly_pct'], 2, ',', '.') }}%</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Target</span><strong class="text-sm font-extrabold text-[#F47920] tabular-nums">{{ number_format($d['target_pct'], 0) }}%</strong></div>
                    <div class="pkt-glass-subcard rounded-xl p-2"><span class="text-[10px] text-slate-400 block">MIR Aktif</span><strong class="text-sm font-extrabold tabular-nums">{{ number_format($d['open_mir'], 0, ',', '.') }}</strong></div>
                </div>
                <x-ramon.chart :id="'c-wh-pm-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                @break

            @case('wh_inventory_abc')
                @php($d = $ramonData['wh_inventory'])
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-slate-500">Live 6 SLoc: <strong class="text-[#10141A] dark:text-white">{{ number_format($d['grand_items'], 0, ',', '.') }} item</strong></span>
                    <span class="font-extrabold text-[#F47920] tabular-nums">Rp {{ number_format($d['grand_value_b'], 1, ',', '.') }} M</span>
                </div>
                <x-ramon.chart :id="'c-wh-abc-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="230px" />
                @if (! empty($d['hist_columns']))
                    <div class="overflow-x-auto pt-2 border-t border-slate-100 dark:border-white/[0.06]">
                        <table class="w-full text-[11px]">
                            <thead class="text-slate-400 uppercase border-b border-slate-200 dark:border-white/10">
                                <tr>
                                    <th class="text-left py-1 pr-2">Laju Pakai (Rp M)</th>
                                    @foreach ($d['hist_columns'] as $col)
                                        <th class="text-right py-1 px-1.5">{{ $col }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                                @foreach ($d['hist_rows'] as $row)
                                    <tr class="{{ $row['label'] === 'TOTAL' ? 'font-extrabold bg-slate-50 dark:bg-white/[0.04]' : '' }}">
                                        <td class="py-1 pr-2 whitespace-nowrap">{{ $row['label'] }}</td>
                                        @foreach ($row['values'] as $val)
                                            <td class="py-1 px-1.5 text-right tabular-nums">{{ $val }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @break

            @case('wh_aging_movement')
                @php($d = $ramonData['wh_aging'])
                <x-ramon.chart :id="'c-wh-age-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" height="220px" />
                @if (! empty($d['reductions']))
                    <div class="grid grid-cols-4 gap-2 text-center text-[10.5px]">
                        @foreach ($d['reductions'] as $r)
                            <div class="pkt-glass-subcard rounded-xl p-2">
                                <span class="text-slate-400 block">{{ $r['year'] }}</span>
                                <strong class="text-emerald-600 tabular-nums">{{ number_format((float) $r['value_billion'], 1, ',', '.') }} M</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
                @break

            @case('wh_6sloc_summary')
                @php($d = $ramonData['wh_6sloc'])
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                    @foreach ($d['cards'] as $c)
                        <div class="pkt-glass-subcard rounded-2xl p-3">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-[11px] font-bold text-[#0054A6] dark:text-[#93C5FD]">{{ $c['sloc'] }}</span>
                                <span class="text-[10px] text-slate-400">{{ $c['group_code'] }}</span>
                            </div>
                            <div class="font-bold text-[#10141A] dark:text-white truncate mt-1">{{ $c['name'] }}</div>
                            <div class="flex justify-between mt-2 text-[11px] tabular-nums">
                                <span class="text-slate-500">{{ number_format($c['sku'], 0, ',', '.') }} SKU</span>
                                <span class="font-bold text-[#F47920]">{{ number_format($c['value_b'], 1, ',', '.') }} M</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                @break

            @case('dept_bod_instructions')
                @php($items = $ramonData['dept_bod'])
                <div class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($items as $idx => $bod)
                        @php($isClosed = str_contains(strtolower((string) ($bod['status'] ?? '')), 'clos'))
                        <div class="py-3 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-white/10">{{ $bod['period'] ?? '-' }}</span>
                                    <span class="font-bold text-[#10141A] dark:text-white">Arahan #{{ $idx + 1 }}</span>
                                </div>
                                <p class="text-slate-700 dark:text-slate-200 leading-relaxed">{{ $bod['instruction'] ?? '' }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400"><strong>Tindak Lanjut:</strong> {{ $bod['action_plan'] ?? '-' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold shrink-0 {{ $isClosed ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                {{ $bod['status'] ?? 'In Progress' }}
                            </span>
                        </div>
                    @empty
                        <p class="py-3 text-xs text-slate-500">Belum ada arahan direksi tercatat.</p>
                    @endforelse
                </div>
                @break
        @endswitch
    </div>
@endif

@props([
    'widgetKey',
    'ramonData',
    'showLinks' => true,
    'keySuffix' => 'default',
    'presentation' => false,
    'expandAction' => null,
    'editable' => false,
])

@php
    $meta = $ramonData['catalog'][$widgetKey] ?? null;
    $unitKey = $meta['unit'] ?? 'department_bod';
    $unitMeta = $ramonData['unit_meta'][$unitKey] ?? ['short' => 'PP&P', 'badge_class' => 'bg-slate-200 text-slate-700'];
    $snapshotId = $ramonData['snapshot']?->id ?? 0;
    $isInteractiveCard = ! $editable && ! $presentation;
    $useSpotlightModal = $isInteractiveCard && empty($expandAction);
    $subHoverClass = $isInteractiveCard ? 'transition-all duration-200 hover:scale-[1.03] hover:border-[#0054A6]/35 dark:hover:border-[#F47920]/40' : '';
    $chartH = static fn (int $base, int $pres = 390): string => ($presentation ? $pres : $base).'px';

    $insightText = match ($widgetKey) {
        'sp_balansitas' => (function () use ($ramonData): string {
            $d = $ramonData['sp_balansitas'];
            $diff = $d['actual'] - $d['target'];
            $status = $diff <= 0 ? 'di bawah target sebesar Rp '.number_format(abs($diff), 0, ',', '.').' M' : 'Rp '.number_format($diff, 0, ',', '.').' M di atas target bulanan';
            return 'Capaian aktual Rp '.number_format($d['actual'], 0, ',', '.').' M ('.$status.'), dengan penurunan Rp '.number_format($d['decrease'], 0, ',', '.').' M dan penambahan Rp '.number_format($d['increase'], 0, ',', '.').' M.';
        })(),
        'sp_sla_pr' => (function () use ($ramonData): string {
            $d = $ramonData['sp_sla_pr'];
            $margin = $d['target_days'] - $d['avg_days'];
            $desc = $margin >= 0
                ? 'lebih cepat '.number_format($margin, 1, ',', '.').' hari dari batas SLA'
                : 'melampaui batas SLA sebesar '.number_format(abs($margin), 1, ',', '.').' hari';
            return 'Rata-rata lead time '.number_format($d['avg_days'], 1, ',', '.').' hari kerja ('.$desc.' '.number_format($d['target_days'], 0).' hari).';
        })(),
        'sp_investasi_curve' => (function () use ($ramonData): string {
            $d = $ramonData['sp_investasi'];
            return number_format((int) $d['total_items'], 0, ',', '.').' item investasi ('.$d['carryover'].' carry-over, '.$d['baru'].' baru) dengan realisasi '.$d['real_pct'].'% dan prognosa '.$d['prog_pct'].'% dari RKAP Rp '.number_format((float) $d['total_rkap_b'], 1, ',', '.').' M.';
        })(),
        'sp_investasi_funnel' => (function () use ($ramonData): string {
            $d = $ramonData['sp_investasi'];
            return 'Distribusi '.number_format((int) $d['total_items'], 0, ',', '.').' item di 7 tahap pengadaan dan '.count($d['ukpas'] ?? []).' UKPA aktif.';
        })(),
        'sp_rol_pic' => (function () use ($ramonData): string {
            $d = $ramonData['sp_rol_pic'];
            return 'Total '.number_format((int) $d['total_rol'], 0, ',', '.').' antrean ROL ('.number_format((int) $d['critical'], 0, ',', '.').' critical) serta '.number_format((int) $d['mmm_urgent'], 0, ',', '.').' permintaan MMM urgent.';
        })(),
        'sp_shp_kataloging' => (function () use ($ramonData): string {
            $d = $ramonData['sp_shp'];
            return 'Evaluasi SHP mencapai '.$d['shp_pct'].'%, kataloging PI '.$d['catalog_pct'].'%, dan penghematan V1→PD sebesar Rp '.number_format((float) $d['v1_to_pd_saving_b'], 1, ',', '.').' M.';
        })(),
        'nonsp_npk_projection' => (function () use ($ramonData): string {
            $d = $ramonData['nonsp_npk'];
            return 'Pemantauan BOH vs safety stock 5 bahan baku utama NPK beserta '.count($d['vessels'] ?? []).' jadwal kedatangan kapal.';
        })(),
        'nonsp_critical_materials' => (function () use ($ramonData): string {
            $d = $ramonData['nonsp_critical'];
            return count($d['items'] ?? []).' material kritis dalam pengawasan aktif terhadap batas safety stock dan ROP.';
        })(),
        'nonsp_karung_stock' => (function () use ($ramonData): string {
            $d = $ramonData['nonsp_karung'];
            $uPct = ($d['urea']['capacity'] ?? 0) > 0 ? round(($d['urea']['total_stock'] / $d['urea']['capacity']) * 100) : 0;
            $nPct = ($d['npk']['capacity'] ?? 0) > 0 ? round(($d['npk']['total_stock'] / $d['npk']['capacity']) * 100) : 0;
            return "Okupansi gudang karung: Urea {$uPct}% dan NPK {$nPct}% dari kapasitas maksimum.";
        })(),
        'nonsp_sentralisasi' => 'Perbandingan tren nilai PR Stock, Non-Stock, Investasi, dan Jasa pada skema sentralisasi pengadaan.',
        'rec_sla_receiving' => (function () use ($ramonData): string {
            $d = $ramonData['rec_sla'];
            return 'Capaian SLA terbaru: Barang '.number_format($d['latest_barang'], 1, ',', '.').'% dan Jasa '.number_format($d['latest_jasa'], 1, ',', '.').'% terhadap target '.number_format($d['target_pct'], 0).'%.';
        })(),
        'rec_vendor_vpr' => (function () use ($ramonData): string {
            $d = $ramonData['rec_vendor'];
            return 'Tercatat '.number_format((int) $d['total'], 0, ',', '.').' rekanan; '.number_format((int) $d['vpr_total'], 0, ',', '.').' di antaranya telah dievaluasi pada periode VPR '.$d['vpr_period'].'.';
        })(),
        'rec_grs_overview' => (function () use ($ramonData): string {
            $d = $ramonData['rec_grs'];
            $sumItems = array_sum(array_column($d['rows'] ?? [], 'items'));
            $sumVal = array_sum(array_column($d['rows'] ?? [], 'value'));
            return 'Total penerimaan GRS periode ini: '.number_format($sumItems, 0, ',', '.').' item senilai Rp '.number_format($sumVal / 1_000_000, 1, ',', '.').' Jt.';
        })(),
        'rec_nonstock_concern' => (function () use ($ramonData): string {
            $d = $ramonData['rec_nonstock'];
            return 'Akumulasi penurunan persediaan Non-Stock Rp '.number_format((float) $d['non_stock_b'], 1, ',', '.').' M dan ND Rp '.number_format((float) $d['nd_b'], 1, ',', '.').' M.';
        })(),
        'wh_pelayanan_material' => (function () use ($ramonData): string {
            $d = $ramonData['wh_pelayanan'];
            $gap = $d['monthly_pct'] - $d['target_pct'];
            $gapTxt = $gap >= 0 ? '+'.number_format($gap, 2, ',', '.').'% di atas target' : number_format($gap, 2, ',', '.').'% dari target';
            return 'Pelayanan material '.number_format($d['monthly_pct'], 2, ',', '.')."% ({$gapTxt}) dengan ".number_format((int) $d['open_mir'], 0, ',', '.').' MIR aktif.';
        })(),
        'wh_inventory_abc' => (function () use ($ramonData): string {
            $d = $ramonData['wh_inventory'];
            return 'Total nilai inventori live 6 SLoc Rp '.number_format((float) $d['grand_value_b'], 1, ',', '.').' M dari '.number_format((int) $d['grand_items'], 0, ',', '.').' SKU.';
        })(),
        'wh_aging_movement' => 'Pemantauan persediaan Slow Moving (B), Non-Moving (C), dan Insurance (D) beserta tren penurunan nilai tahunan.',
        'wh_6sloc_summary' => (function () use ($ramonData): string {
            $d = $ramonData['wh_6sloc'];
            return 'Sebaran SKU dan nilai inventori aktif lintas '.count($d['cards'] ?? []).' lokasi penyimpanan (SLoc) Pergudangan Sparepart.';
        })(),
        'dept_bod_instructions' => (function () use ($ramonData): string {
            $items = $ramonData['dept_bod'] ?? [];
            $closed = count(array_filter($items, static fn (array $b): bool => str_contains(strtolower((string) ($b['status'] ?? '')), 'clos')));
            return count($items).' arahan direksi tercatat ('.$closed.' selesai, '.(count($items) - $closed).' dalam tindak lanjut).';
        })(),
        default => '',
    };
@endphp

@if ($meta)
    <div
        @if ($useSpotlightModal)
            x-data="{ spotlightOpen: false }"
            @keydown.escape.window="spotlightOpen = false"
        @endif
        class="h-full"
    >
        <div class="pkt-bento-card {{ $isInteractiveCard ? 'pkt-ramon-card' : '' }} rounded-[24px] {{ $presentation ? 'p-6 sm:p-8' : 'p-5' }} border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] h-full flex flex-col gap-3.5 relative overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $unitMeta['badge_class'] }}">
                            {{ $unitMeta['short'] }}
                        </span>
                    </div>
                    <h3 class="{{ $presentation ? 'text-xl sm:text-2xl' : 'text-sm sm:text-base' }} font-extrabold text-[#10141A] dark:text-white mt-1.5 leading-snug tracking-tight">
                        {{ $meta['title'] }}
                    </h3>
                    <p class="{{ $presentation ? 'text-xs sm:text-sm' : 'text-[11px]' }} text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ $meta['description'] }}
                    </p>
                </div>

                @if ($isInteractiveCard)
                    <button
                        type="button"
                        @if (! empty($expandAction))
                            wire:click="{{ $expandAction }}"
                        @else
                            @click="spotlightOpen = true; $nextTick(() => window.dispatchEvent(new Event('resize')))"
                        @endif
                        class="pkt-expand-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[10.5px] font-bold border border-black/[0.07] dark:border-white/[0.12] bg-slate-50/90 dark:bg-white/[0.05] text-slate-600 dark:text-slate-200 hover:border-[#0054A6] hover:text-[#0054A6] dark:hover:border-[#F47920] dark:hover:text-[#F47920] transition cursor-pointer shrink-0 print:hidden"
                        title="Perbesar &amp; lihat informasi lebih luas"
                        aria-label="Perbesar {{ $meta['title'] }}"
                    >
                        <x-heroicon-o-arrows-pointing-out class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Perbesar</span>
                    </button>
                @endif
            </div>

            @switch($widgetKey)
                @case('sp_balansitas')
                    @php($d = $ramonData['sp_balansitas'])
                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-2.5 sm:p-3">
                            <span class="text-[10px] text-slate-400 font-semibold block">Capaian</span>
                            <strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums text-[#F47920]">Rp {{ number_format($d['actual'], 0, ',', '.') }} M</strong>
                        </div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-2.5 sm:p-3">
                            <span class="text-[10px] text-slate-400 font-semibold block">Target / D1</span>
                            <strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums text-[#0054A6] dark:text-[#93C5FD]">{{ number_format($d['target'], 0, ',', '.') }} / {{ number_format($d['d1_target'], 0, ',', '.') }} M</strong>
                        </div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-2.5 sm:p-3">
                            <span class="text-[10px] text-slate-400 font-semibold block">Realisasi</span>
                            <strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($d['realization_pct'], 0) }}%</strong>
                        </div>
                    </div>
                    <x-ramon.chart :id="'c-sp-bal-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(235, 390)" unit="M" />
                    @break

                @case('sp_sla_pr')
                    @php($d = $ramonData['sp_sla_pr'])
                    <div class="flex flex-wrap items-center justify-between gap-2 pkt-glass-subcard {{ $subHoverClass }} rounded-2xl px-3.5 py-2.5 text-xs">
                        <span>Lead Time Rata-rata: <strong class="text-[#0054A6] dark:text-[#93C5FD] tabular-nums">{{ number_format($d['avg_days'], 1, ',', '.') }} Hari</strong> (SLA {{ number_format($d['target_days'], 0) }} Hari)</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $d['within_sla'] ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">
                            {{ $d['within_sla'] ? 'Memenuhi SLA' : 'Di Atas SLA' }}
                        </span>
                    </div>
                    <x-ramon.chart :id="'c-sp-sla-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(235, 390)" unit="hari" />
                    @break

                @case('sp_investasi_curve')
                    @php($d = $ramonData['sp_investasi'])
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">Total Item</span><strong class="{{ $presentation ? 'text-xl' : 'text-base' }} font-extrabold tabular-nums">{{ number_format($d['total_items'], 0, ',', '.') }}</strong> <span class="text-[10px] text-slate-400">({{ $d['carryover'] }} CO / {{ $d['baru'] }} Baru)</span></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">RKAP</span><strong class="{{ $presentation ? 'text-xl' : 'text-base' }} font-extrabold tabular-nums text-[#0054A6] dark:text-[#93C5FD]">Rp {{ number_format($d['total_rkap_b'], 1, ',', '.') }} M</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">Realisasi</span><strong class="{{ $presentation ? 'text-xl' : 'text-base' }} font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($d['total_real_b'], 1, ',', '.') }} M ({{ $d['real_pct'] }}%)</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3"><span class="text-[10px] text-slate-400 block">Prognosa</span><strong class="{{ $presentation ? 'text-xl' : 'text-base' }} font-extrabold tabular-nums text-[#F47920]">Rp {{ number_format($d['total_prog_b'], 1, ',', '.') }} M ({{ $d['prog_pct'] }}%)</strong></div>
                    </div>
                    <x-ramon.chart :id="'c-sp-inv-'.$ramonData['year'].'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(265, 410)" unit="M" />
                    @break

                @case('sp_investasi_funnel')
                    @php($d = $ramonData['sp_investasi'])
                    <div class="space-y-2.5 flex-1">
                        @foreach ($d['stages'] as $st)
                            <div class="group rounded-xl px-2 py-1 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors">
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-semibold text-[#10141A] dark:text-slate-100 truncate pr-2">{{ $st['label'] }}</span>
                                    <span class="font-bold tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $st['count'] }} item • {{ number_format($st['rkap_b'], 1, ',', '.') }} M</span>
                                </div>
                                <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920] transition-all duration-500 group-hover:brightness-110" style="width: {{ min(100, $st['pct']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if (! empty($d['ukpas']))
                        <div class="pt-2 border-t border-slate-100 dark:border-white/[0.06] flex flex-wrap gap-1.5 text-[10.5px]">
                            @foreach (array_slice($d['ukpas'], 0, $presentation ? 12 : 6) as $u)
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-white/[0.06] font-semibold">
                                    {{ $u['ukpa'] }}: <strong>{{ $u['total'] }}</strong>
                                </span>
                            @endforeach
                        </div>
                    @endif
                    @break

                @case('sp_rol_pic')
                    @php($d = $ramonData['sp_rol_pic'])
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 text-center text-xs">
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Total ROL</span><strong class="font-extrabold tabular-nums">{{ number_format($d['total_rol'], 0, ',', '.') }}</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-rose-500 block">Critical</span><strong class="font-extrabold tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($d['critical'], 0, ',', '.') }}</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-amber-500 block">MMM Urgent</span><strong class="font-extrabold tabular-nums text-amber-600 dark:text-amber-400">{{ number_format($d['mmm_urgent'], 0, ',', '.') }}</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-emerald-500 block">Asset Bebas</span><strong class="font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($d['asset_unused'], 0, ',', '.') }}</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-[#0054A6] dark:text-[#93C5FD] block">Tim Rotor</span><strong class="font-extrabold tabular-nums">{{ number_format($d['rotor_total'], 0, ',', '.') }}</strong></div>
                    </div>
                    <x-ramon.chart :id="'c-sp-pic-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(225, 380)" />
                    @break

                @case('sp_shp_kataloging')
                    @php($d = $ramonData['sp_shp'])
                    <div class="space-y-3.5 text-xs flex-1">
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="font-semibold">Stock Holding Policy (SHP)</span>
                                <span class="font-bold tabular-nums">{{ number_format($d['shp_evaluated'], 0, ',', '.') }} / {{ number_format($d['shp_total'], 0, ',', '.') }} ({{ $d['shp_pct'] }}%)</span>
                            </div>
                            <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-[#0054A6] transition-all duration-500" style="width: {{ min(100, $d['shp_pct']) }}%"></div></div>
                            <div class="grid grid-cols-3 gap-2 mt-2.5 text-center">
                                <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2.5"><span class="text-[10px] text-slate-400 block">V1 → PD</span><strong class="text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($d['v1_to_pd_count'], 0, ',', '.') }}</strong><span class="block text-[9.5px] text-slate-400">Hemat {{ number_format($d['v1_to_pd_saving_b'], 1, ',', '.') }} M</span></div>
                                <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2.5"><span class="text-[10px] text-slate-400 block">PD → V1</span><strong class="text-[#0054A6] dark:text-[#93C5FD] tabular-nums">{{ number_format($d['pd_to_v1_count'], 0, ',', '.') }}</strong><span class="block text-[9.5px] text-slate-400">{{ number_format($d['pd_to_v1_value_b'], 1, ',', '.') }} M</span></div>
                                <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2.5"><span class="text-[10px] text-slate-400 block">Obsolete X</span><strong class="text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($d['obsolete_count'], 0, ',', '.') }}</strong><span class="block text-[9.5px] text-slate-400">{{ number_format($d['obsolete_value_b'], 1, ',', '.') }} M</span></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-1"><span class="font-semibold">Kataloging Harmonisasi PI</span><span class="font-bold tabular-nums">{{ $d['catalog_pct'] }}% ({{ number_format($d['catalog_final'], 0, ',', '.') }} final)</span></div>
                            <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-emerald-500 transition-all duration-500" style="width: {{ min(100, $d['catalog_pct']) }}%"></div></div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-1"><span class="font-semibold">Pengecekan Duplikasi Material</span><span class="font-bold tabular-nums">{{ number_format($d['dup_reviewed'], 0, ',', '.') }} / {{ number_format($d['dup_total'], 0, ',', '.') }} ({{ $d['dup_pct'] }}%)</span></div>
                            <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-[#F47920] transition-all duration-500" style="width: {{ min(100, $d['dup_pct']) }}%"></div></div>
                        </div>
                    </div>
                    @break

                @case('nonsp_npk_projection')
                    @php($d = $ramonData['nonsp_npk'])
                    <x-ramon.chart :id="'c-npk-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(245, 380)" unit="ton" />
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
                                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors">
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
                    <div class="overflow-x-auto flex-1">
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
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors">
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
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3">
                            <span class="text-[10px] text-slate-400 font-semibold block">Karung Urea (Rp {{ number_format($d['urea']['value_billion'], 1, ',', '.') }} M)</span>
                            <strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums">{{ number_format($d['urea']['total_stock'], 0, ',', '.') }} lbr</strong>
                            <span class="block text-[10px] text-slate-500">Kap. {{ number_format($d['urea']['capacity'], 0, ',', '.') }} lbr</span>
                        </div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3">
                            <span class="text-[10px] text-slate-400 font-semibold block">Karung NPK (Rp {{ number_format($d['npk']['value_billion'], 1, ',', '.') }} M)</span>
                            <strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums text-[#F47920]">{{ number_format($d['npk']['total_stock'], 0, ',', '.') }} lbr</strong>
                            <span class="block text-[10px] text-slate-500">Kap. {{ number_format($d['npk']['capacity'], 0, ',', '.') }} lbr</span>
                        </div>
                    </div>
                    <x-ramon.chart :id="'c-karung-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(225, 380)" unit="lbr" />
                    @break

                @case('nonsp_sentralisasi')
                    @php($d = $ramonData['nonsp_sentralisasi'])
                    <x-ramon.chart :id="'c-sentra-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(265, 420)" unit="M" />
                    @break

                @case('rec_sla_receiving')
                    @php($d = $ramonData['rec_sla'])
                    <div class="grid grid-cols-3 gap-2 text-xs text-center">
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Barang</span><strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">{{ number_format($d['latest_barang'], 1, ',', '.') }}%</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Jasa</span><strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold text-[#F47920] tabular-nums">{{ number_format($d['latest_jasa'], 1, ',', '.') }}%</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Target</span><strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($d['target_pct'], 0) }}%</strong></div>
                    </div>
                    <x-ramon.chart :id="'c-rec-sla-'.$snapshotId.'-'.$keySuffix" type="line" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(225, 390)" unit="%" />
                    @break

                @case('rec_vendor_vpr')
                    @php($d = $ramonData['rec_vendor'])
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center flex-1">
                        <x-ramon.chart :id="'c-rec-vm-'.$snapshotId.'-'.$keySuffix" type="doughnut" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(235, 380)" unit="rekanan" />
                        <div class="space-y-2 text-xs">
                            <div class="font-bold text-[#10141A] dark:text-white {{ $presentation ? 'text-base' : '' }}">VPR ({{ $d['vpr_total'] }} Rekanan)</div>
                            @foreach ($d['vpr'] as $v)
                                <div class="flex items-center justify-between pkt-glass-subcard {{ $subHoverClass }} rounded-xl px-3 py-2.5">
                                    <span class="font-semibold">{{ $v['label'] }}</span>
                                    <span class="font-extrabold tabular-nums">{{ $v['count'] }} ({{ $v['pct'] }}%)</span>
                                </div>
                            @endforeach
                            <div class="text-[10.5px] text-slate-500 dark:text-slate-400 pt-1">Total rekanan: <strong>{{ number_format($d['total'], 0, ',', '.') }}</strong> ({{ $d['as_of'] }})</div>
                        </div>
                    </div>
                    @break

                @case('rec_grs_overview')
                    @php($d = $ramonData['rec_grs'])
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                        @foreach ($d['rows'] as $row)
                            <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3">
                                <span class="text-[10px] font-bold text-[#0054A6] dark:text-[#93C5FD] block">GRS {{ $row['mrp'] }}</span>
                                <strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums block mt-0.5">Rp {{ number_format($row['value'] / 1_000_000, 1, ',', '.') }} Jt</strong>
                                <span class="text-[10.5px] text-slate-500 tabular-nums">{{ number_format($row['items'], 0, ',', '.') }} item</span>
                            </div>
                        @endforeach
                    </div>
                    <x-ramon.chart :id="'c-rec-grs-'.$d['month'].'-'.$d['year'].'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(225, 390)" />
                    @break

                @case('rec_nonstock_concern')
                    @php($d = $ramonData['rec_nonstock'])
                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3">
                            <span class="text-[10px] text-slate-400 block">Penurunan Non-Stock</span>
                            <strong class="{{ $presentation ? 'text-2xl' : 'text-lg' }} font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($d['non_stock_b'], 1, ',', '.') }} M</strong>
                        </div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3">
                            <span class="text-[10px] text-slate-400 block">Penurunan ND</span>
                            <strong class="{{ $presentation ? 'text-2xl' : 'text-lg' }} font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">Rp {{ number_format($d['nd_b'], 1, ',', '.') }} M</strong>
                        </div>
                    </div>
                    <x-ramon.chart :id="'c-rec-ns-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(210, 360)" unit="M" />
                    @break

                @case('wh_pelayanan_material')
                    @php($d = $ramonData['wh_pelayanan'])
                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Bulanan</span><strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">{{ number_format($d['monthly_pct'], 2, ',', '.') }}%</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">Target</span><strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold text-[#F47920] tabular-nums">{{ number_format($d['target_pct'], 0) }}%</strong></div>
                        <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2"><span class="text-[10px] text-slate-400 block">MIR Aktif</span><strong class="{{ $presentation ? 'text-lg' : 'text-sm' }} font-extrabold tabular-nums">{{ number_format($d['open_mir'], 0, ',', '.') }}</strong></div>
                    </div>
                    <x-ramon.chart :id="'c-wh-pm-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(225, 385)" unit="%" />
                    @break

                @case('wh_inventory_abc')
                    @php($d = $ramonData['wh_inventory'])
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Live 6 SLoc: <strong class="text-[#10141A] dark:text-white">{{ number_format($d['grand_items'], 0, ',', '.') }} item</strong></span>
                        <span class="font-extrabold text-[#F47920] tabular-nums {{ $presentation ? 'text-base' : '' }}">Rp {{ number_format($d['grand_value_b'], 1, ',', '.') }} M</span>
                    </div>
                    <x-ramon.chart :id="'c-wh-abc-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(235, 380)" unit="M" />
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
                                        <tr class="{{ $row['label'] === 'TOTAL' ? 'font-extrabold bg-slate-50 dark:bg-white/[0.04]' : 'hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors' }}">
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
                    <x-ramon.chart :id="'c-wh-age-'.$snapshotId.'-'.$keySuffix" type="bar" :data="$d['chart_data']" :options="$d['chart_options']" :height="$chartH(225, 380)" unit="M" />
                    @if (! empty($d['reductions']))
                        <div class="grid grid-cols-4 gap-2 text-center text-[10.5px]">
                            @foreach ($d['reductions'] as $r)
                                <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-xl p-2">
                                    <span class="text-slate-400 block">{{ $r['year'] }}</span>
                                    <strong class="text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format((float) $r['value_billion'], 1, ',', '.') }} M</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @break

                @case('wh_6sloc_summary')
                    @php($d = $ramonData['wh_6sloc'])
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs flex-1">
                        @foreach ($d['cards'] as $c)
                            <div class="pkt-glass-subcard {{ $subHoverClass }} rounded-2xl p-3">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-[11px] font-bold text-[#0054A6] dark:text-[#93C5FD]">{{ $c['sloc'] }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $c['group_code'] }}</span>
                                </div>
                                <div class="font-bold text-[#10141A] dark:text-white truncate mt-1">{{ $c['name'] }}</div>
                                <div class="flex justify-between mt-2 text-[11px] tabular-nums">
                                    <span class="text-slate-500 dark:text-slate-400">{{ number_format($c['sku'], 0, ',', '.') }} SKU</span>
                                    <span class="font-bold text-[#F47920]">{{ number_format($c['value_b'], 1, ',', '.') }} M</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @break

                @case('dept_bod_instructions')
                    @php($items = $ramonData['dept_bod'])
                    <div class="divide-y divide-slate-100 dark:divide-white/[0.06] flex-1">
                        @forelse ($items as $idx => $bod)
                            @php($isClosed = str_contains(strtolower((string) ($bod['status'] ?? '')), 'clos'))
                            <div class="py-3 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs hover:bg-slate-50/70 dark:hover:bg-white/[0.03] px-2 -mx-2 rounded-xl transition-colors">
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

            @if ($insightText !== '')
                <div class="mt-auto pt-3 border-t border-black/[0.05] dark:border-white/[0.07] flex items-start gap-2 {{ $presentation ? 'text-xs sm:text-sm' : 'text-[11px]' }} text-slate-600 dark:text-slate-300 leading-relaxed">
                    <span class="mt-0.5 w-5 h-5 rounded-full bg-[#0054A6]/10 dark:bg-[#F47920]/15 text-[#0054A6] dark:text-[#FDBA74] inline-flex items-center justify-center shrink-0">
                        <x-heroicon-o-information-circle class="w-3.5 h-3.5" />
                    </span>
                    <span>{{ $insightText }}</span>
                </div>
            @endif
        </div>

        @if ($useSpotlightModal)
            <template x-teleport="body">
                <div
                    x-show="spotlightOpen"
                    x-cloak
                    style="display: none;"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click.self="spotlightOpen = false"
                    class="pkt-spotlight-backdrop fixed inset-0 flex items-center justify-center p-4 sm:p-8 backdrop-blur-md"
                >
                    <div
                        x-show="spotlightOpen"
                        x-transition:enter="transition ease-out duration-250"
                        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-[28px] shadow-2xl"
                    >
                        <button
                            type="button"
                            @click="spotlightOpen = false"
                            class="pkt-spotlight-close absolute top-4 right-4 z-20 p-2 rounded-full transition cursor-pointer shadow-sm"
                            aria-label="Tutup tampilan perbesar"
                        >
                            <x-heroicon-o-x-mark class="w-5 h-5" />
                        </button>
                        <x-ramon.widget-card
                            :widget-key="$widgetKey"
                            :ramon-data="$ramonData"
                            :show-links="false"
                            :presentation="true"
                            :key-suffix="$keySuffix.'-spot'"
                        />
                    </div>
                </div>
            </template>
        @endif
    </div>

    @once
        <style>
            .pkt-ramon-card {
                transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                            box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                            border-color 0.28s ease;
                will-change: transform;
            }
            .pkt-ramon-card:hover {
                transform: translateY(-4px) scale(1.01);
                box-shadow: 0 22px 44px -18px rgba(0, 84, 166, 0.22),
                            0 0 0 1px rgba(0, 84, 166, 0.22);
                border-color: rgba(0, 84, 166, 0.35);
                z-index: 10;
            }
            .dark .pkt-ramon-card:hover {
                box-shadow: 0 24px 48px -18px rgba(0, 0, 0, 0.65),
                            0 0 0 1px rgba(244, 121, 32, 0.35);
                border-color: rgba(244, 121, 32, 0.45);
            }
            .pkt-spotlight-backdrop {
                z-index: 140;
                background: rgba(15, 23, 42, 0.65);
            }
            .pkt-spotlight-close {
                background: rgba(255, 255, 255, 0.94);
                border: 1px solid rgba(15, 23, 42, 0.1);
                color: #334155;
            }
            .pkt-spotlight-close:hover {
                color: #ef4444;
                border-color: rgba(239, 68, 68, 0.45);
            }
            .dark .pkt-spotlight-close {
                background: rgba(28, 36, 48, 0.95);
                border-color: rgba(255, 255, 255, 0.15);
                color: #e2e8f0;
            }
            .dark .pkt-spotlight-close:hover {
                color: #fda4af;
                border-color: rgba(244, 63, 94, 0.5);
            }
        </style>
    @endonce
@endif

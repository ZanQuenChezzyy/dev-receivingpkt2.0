<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. Baris 5 Kartu Status Stok (Layout ZIP + Liquid Glass .fi-wi-stats-overview-stat bawaan Receiving) --}}
        @php
            $statusCards = [
                ['key' => 'urgent', 'label' => 'Segera buat PR', 'color' => 'danger'],
                ['key' => 'soon', 'label' => 'Siapkan PR (≤30 hr)', 'color' => 'warning'],
                ['key' => 'pr', 'label' => 'Sudah ada PR/PO', 'color' => 'info'],
                ['key' => 'ok', 'label' => 'Stok aman', 'color' => 'success'],
                ['key' => 'cek', 'label' => 'Cek manual', 'color' => 'gray'],
            ];
            $badgeColorFor = fn (string $k): string => match ($k) {
                'urgent' => 'danger',
                'soon' => 'warning',
                'pr' => 'info',
                'ok' => 'success',
                default => 'gray',
            };
        @endphp

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5">
            @foreach ($statusCards as $card)
                @php $activeSt = $statusFilter === $card['key']; @endphp
                <button
                    type="button"
                    wire:click="toggleStatusFilter('{{ $card['key'] }}')"
                    class="fi-wi-stats-overview-stat pkt-bento-card text-left p-3 sm:p-4 cursor-pointer {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }} {{ $activeSt ? 'ring-2 ring-[#F47920] !border-[#F47920]' : '' }}"
                >
                    <div class="flex items-center justify-between gap-1.5">
                        <x-filament::badge :color="$card['color']" size="sm">
                            {{ $card['label'] }}
                        </x-filament::badge>
                        @if ($activeSt)
                            <x-filament::badge color="primary" size="sm">Aktif</x-filament::badge>
                        @endif
                    </div>
                    <div class="mt-2 sm:mt-2.5 flex items-baseline gap-1.5">
                        <span class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white tabular-nums">
                            {{ $statusCounts[$card['key']] ?? 0 }}
                        </span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">material</span>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- 2. Layout 2 Kolom Persis ZIP: Kiri Sticky Daftar PR/Material (.fi-section Glass), Kanan 1 Layar Detail --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
            {{-- Panel Kiri (4 kolom, sticky desktop) --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-20 fi-section overflow-hidden flex flex-col max-h-[44vh] lg:max-h-[82vh]">
                <div class="p-3 sm:p-4 border-b border-black/[0.06] dark:border-white/[0.08] space-y-2.5 sm:space-y-3">
                    {{-- Mode Switch: Per PR / Per Material (Button Filament native) --}}
                    <div class="grid grid-cols-2 gap-2">
                        <x-filament::button
                            type="button"
                            size="sm"
                            :color="$viewMode === 'pr' ? 'primary' : 'gray'"
                            :outlined="$viewMode !== 'pr'"
                            icon="heroicon-o-document-text"
                            wire:click="setMode('pr')"
                        >
                            Per PR ({{ count($filteredPrs) }})
                        </x-filament::button>
                        <x-filament::button
                            type="button"
                            size="sm"
                            :color="$viewMode === 'mat' ? 'primary' : 'gray'"
                            :outlined="$viewMode !== 'mat'"
                            icon="heroicon-o-beaker"
                            wire:click="setMode('mat')"
                        >
                            Per material ({{ count($filteredMaterials) }})
                        </x-filament::button>
                    </div>

                    {{-- Search Input (Liquid Glass .fi-input-wrp bawaan Receiving) --}}
                    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                        <x-filament::input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="2400042369 atau NaOH..."
                        />
                    </x-filament::input.wrapper>

                    {{-- Filter Chips (Button xs Filament native) --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach (['all' => 'Semua', 'oe' => 'Ada OE', 'nopo' => 'Belum PO', 'surat' => 'Ada surat'] as $ck => $cl)
                            <x-filament::button
                                type="button"
                                size="xs"
                                :color="$filterChip === $ck ? 'info' : 'gray'"
                                :outlined="$filterChip !== $ck"
                                wire:click="setFilterChip('{{ $ck }}')"
                            >
                                {{ $cl }}
                            </x-filament::button>
                        @endforeach

                        @if ($statusFilter !== 'all')
                            <x-filament::button
                                type="button"
                                size="xs"
                                color="primary"
                                icon="heroicon-m-x-mark"
                                wire:click="$set('statusFilter', 'all')"
                            >
                                Reset
                            </x-filament::button>
                        @endif
                    </div>
                </div>

                {{-- Count Strip --}}
                <div class="px-4 py-2 text-[11px] font-medium text-slate-500 dark:text-slate-400 border-b border-black/[0.05] dark:border-white/[0.07] flex items-center justify-between gap-2">
                    <span>
                        @if ($viewMode === 'mat')
                            {{ count($filteredMaterials) }} material
                            @if ($statusFilter !== 'all')
                                &middot; klik kartu status lagi untuk semua
                            @endif
                        @else
                            {{ count($filteredPrs) }} PR
                        @endif
                    </span>
                    @if ($latestTaxRate)
                        <span class="font-mono text-[10.5px] text-[#0054A6] dark:text-[#83A2DB]">
                            USD {{ number_format((float) $latestTaxRate->usd_rate, 0, ',', '.') }}
                        </span>
                    @endif
                </div>

                {{-- Daftar Scrollable --}}
                <div class="pkt-thin-scroll overflow-y-auto divide-y divide-black/[0.05] dark:divide-white/[0.07] flex-1">
                    @if ($viewMode === 'mat')
                        @forelse ($filteredMaterials as $row)
                            @php $isSel = $selectedMaterialCode === $row['code']; @endphp
                            <button
                                type="button"
                                wire:click="selectMaterial('{{ $row['code'] }}')"
                                x-on:click="if (window.innerWidth < 1024) setTimeout(() => document.getElementById('chem-detail-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 150)"
                                class="w-full text-left px-3.5 sm:px-4 py-2.5 sm:py-3 transition-colors cursor-pointer relative {{ $isSel ? 'bg-[#F47920]/10 dark:bg-[#F47920]/15' : 'hover:bg-black/[0.025] dark:hover:bg-white/[0.04]' }}"
                            >
                                @if ($isSel)
                                    <span class="absolute left-0 top-0 bottom-0 w-1 bg-[#F47920]"></span>
                                @endif
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs font-bold leading-snug {{ $isSel ? 'text-[#F47920] dark:text-orange-300' : 'text-slate-900 dark:text-white' }}">
                                        {{ $row['name'] }}
                                    </span>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <x-filament::badge :color="$row['oe_count'] > 0 ? 'info' : 'gray'" size="sm">OE</x-filament::badge>
                                        <x-filament::badge :color="$row['pr_count'] > 0 ? 'primary' : 'gray'" size="sm">{{ $row['pr_count'] }} PR</x-filament::badge>
                                    </div>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $row['code'] }}</span>
                                    <x-filament::badge :color="$badgeColorFor($row['status']['key'])" size="sm">
                                        {{ $row['status']['label'] }}
                                    </x-filament::badge>
                                </div>
                            </button>
                        @empty
                            <div class="p-6 text-xs text-slate-500 dark:text-slate-400 text-center">
                                Tidak ada material yang cocok.
                            </div>
                        @endforelse
                    @else
                        @forelse ($filteredPrs as $row)
                            @php $isSel = $selectedPrNumber === $row['pr_number']; @endphp
                            <button
                                type="button"
                                wire:click="selectPr('{{ $row['pr_number'] }}')"
                                x-on:click="if (window.innerWidth < 1024) setTimeout(() => document.getElementById('chem-detail-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 150)"
                                class="w-full text-left px-3.5 sm:px-4 py-2.5 sm:py-3 transition-colors cursor-pointer relative {{ $isSel ? 'bg-[#F47920]/10 dark:bg-[#F47920]/15' : 'hover:bg-black/[0.025] dark:hover:bg-white/[0.04]' }}"
                            >
                                @if ($isSel)
                                    <span class="absolute left-0 top-0 bottom-0 w-1 bg-[#F47920]"></span>
                                @endif
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-bold text-[#0054A6] dark:text-[#83A2DB]">{{ $row['pr_number'] }}</span>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <x-filament::badge :color="$row['has_oe'] ? 'info' : 'gray'" size="sm">OE</x-filament::badge>
                                        <x-filament::badge :color="$row['has_po'] ? 'success' : 'warning'" size="sm">{{ $row['has_po'] ? 'PO' : 'PR' }}</x-filament::badge>
                                        <x-filament::badge :color="$row['has_letters'] ? 'primary' : 'gray'" size="sm">Surat</x-filament::badge>
                                    </div>
                                </div>
                                <div class="mt-1 text-xs font-medium text-slate-700 dark:text-slate-200 truncate">
                                    {{ $row['title'] }}
                                </div>
                            </button>
                        @empty
                            <div class="p-6 text-xs text-slate-500 dark:text-slate-400 text-center">
                                Belum ada PR Bahan Kimia tercatat. Buat OE baru pada mode Per material.
                            </div>
                        @endforelse
                    @endif
                </div>
            </aside>

            {{-- Panel Kanan (8 kolom — 1 Layar Penuh Detail seperti ZIP dengan kartu Liquid Glass .fi-section Receiving) --}}
            <main id="chem-detail-panel" class="lg:col-span-8 space-y-4 sm:space-y-5 min-w-0 scroll-mt-20">
                @if ($viewMode === 'mat' && $activeMaterialDetail)
                    @php
                        /** @var \App\Models\PlanningMaterial $mat */
                        $mat = $activeMaterialDetail['material'];
                        $prText = $activeMaterialDetail['pr_text'];
                        $st = $activeMaterialDetail['status'];
                    @endphp

                    {{-- KARTU 1: Hero Material & 12 Fakta Stok --}}
                    <section class="fi-section p-4 sm:p-6 space-y-4 min-w-0">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg sm:text-xl font-extrabold tracking-tight text-[#0054A6] dark:text-[#83A2DB] leading-snug break-words">
                                        {{ $mat->name }}
                                    </h2>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="font-mono font-semibold">SAP {{ $mat->material_code }}</span>
                                    <span>&middot;</span>
                                    <span>{{ $activeMaterialDetail['pr_count'] }} PR</span>
                                    @if ($mat->spec_reference)
                                        <span>&middot;</span>
                                        <span>{{ $mat->spec_reference }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 mt-2">
                                    {{ $st['reason'] }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($activeMaterialDetail['has_spek'])
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="info"
                                        icon="heroicon-o-document-arrow-down"
                                        wire:click="downloadSpekPdf('{{ $mat->material_code }}', 'SPEK_{{ $mat->material_code }}')"
                                    >
                                        Unduh spesifikasi (PDF)
                                    </x-filament::button>
                                @endif
                                <x-filament::badge :color="$badgeColorFor($st['key'])">
                                    {{ $st['label'] }}
                                </x-filament::badge>
                            </div>
                        </div>

                        {{-- 12 Fakta Stok persis ZIP --}}
                        @php
                            $facts = [
                                ['BOH', number_format((float) $mat->boh, 0, ',', '.').' '.$mat->uom],
                                ['BOH+BOO', number_format($mat->booh(), 0, ',', '.').' '.$mat->uom],
                                ['In QC', number_format((float) $mat->qc_qty, 0, ',', '.')],
                                ['Pakai / bulan', number_format((float) $mat->monthly_usage, 0, ',', '.')],
                                ['ROP', number_format((float) $mat->rop, 0, ',', '.')],
                                ['Max', $mat->max_stock !== null ? number_format((float) $mat->max_stock, 0, ',', '.') : '–'],
                                ['Sisa stok (bulan)', $mat->monthsOfCoverageBoh() !== null ? $mat->monthsOfCoverageBoh().' bln' : '–'],
                                ['Estimasi stok habis', $mat->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '–'],
                                ['Estimasi habis (BOH+BOO)', $mat->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '–'],
                                ['Delivery time', $mat->delivery_time_days ? $mat->delivery_time_days.' hari' : '–'],
                                ['Total lead time', $mat->total_lead_time_days ? $mat->total_lead_time_days.' hari' : '–'],
                                ['Rencana PR terbit', $mat->planned_pr_date?->translatedFormat('d M Y') ?? '–'],
                            ];
                        @endphp

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 pt-2 border-t border-black/[0.06] dark:border-white/[0.08]">
                            @foreach ($facts as [$fl, $fv])
                                <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ $fl }}</div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums truncate">{{ $fv }}</div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- KARTU 2: Riwayat OE / HPS + Tombol Buat OE Baru (Slide-Over Filament Native) --}}
                    <section class="fi-section p-4 sm:p-6 space-y-4 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Riwayat OE / HPS</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Rekap internal OE {{ $mat->material_code === '3000023' ? '(Formula Methanex)' : '(Present Value CIF)' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($canDraft)
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="primary"
                                        icon="heroicon-o-calculator"
                                        wire:click="mountAction('createOe', { materialCode: '{{ $mat->material_code }}' })"
                                    >
                                        Buat OE baru
                                    </x-filament::button>
                                @endif
                            </div>
                        </div>

                        {{-- Draft OE (belum ada No PR) --}}
                        @if ($activeMaterialDetail['draft_oes']->isNotEmpty())
                            <div class="fi-ta-ctn overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="fi-ta-table w-full text-xs text-left">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold">OE Draft (Belum Ada No. PR)</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">Qty</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">OE/Unit Final</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">Total Harga</th>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.07]">
                                            @foreach ($activeMaterialDetail['draft_oes'] as $dr)
                                                <tr>
                                                    <td class="px-3.5 py-2.5 font-mono font-bold text-amber-600 dark:text-amber-400 whitespace-nowrap">
                                                        {{ $dr->pr_number }}
                                                        <div class="text-[11px] font-sans font-normal text-slate-500">{{ $dr->estimation_date?->format('d/m/Y') ?? '–' }}</div>
                                                    </td>
                                                    <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">{{ number_format((float) $dr->quantity, 0, ',', '.') }}</td>
                                                    <td class="px-3 py-2.5 text-right font-bold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $dr->final_unit_price_idr, 0, ',', '.') }}</td>
                                                    <td class="px-3 py-2.5 text-right font-bold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $dr->total_oe_idr, 0, ',', '.') }}</td>
                                                    <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            @if ($canDraft)
                                                                <x-filament::button
                                                                    type="button"
                                                                    size="xs"
                                                                    color="warning"
                                                                    icon="heroicon-o-hashtag"
                                                                    wire:click="mountAction('assignDraftPr', { oeId: {{ $dr->id }} })"
                                                                >
                                                                    Isi No. PR
                                                                </x-filament::button>
                                                            @endif
                                                            <x-filament::button
                                                                type="button"
                                                                size="xs"
                                                                color="gray"
                                                                icon="heroicon-o-arrow-down-tray"
                                                                wire:click="downloadOePdf('{{ $dr->pr_number }}', '{{ $dr->kind }}')"
                                                            >
                                                                PDF
                                                            </x-filament::button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        {{-- Ringkasan 3 Metrik OE + Tabel Riwayat OE --}}
                        @if ($activeMaterialDetail['oes']->isEmpty())
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Belum ada OE untuk material ini. Klik <strong>Buat OE baru</strong> untuk membuka kalkulator dan mencetak PDF OE resmi.
                            </p>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">OE/unit terakhir</div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                                        {{ $activeMaterialDetail['latest_unit_oe'] !== null ? 'Rp '.number_format($activeMaterialDetail['latest_unit_oe'], 0, ',', '.') : '–' }}
                                    </div>
                                </div>
                                <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rata-rata OE/unit</div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                                        {{ $activeMaterialDetail['avg_unit_oe'] !== null ? 'Rp '.number_format($activeMaterialDetail['avg_unit_oe'], 0, ',', '.') : '–' }}
                                    </div>
                                </div>
                                <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jumlah OE</div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                                        {{ $activeMaterialDetail['oes']->count() }}
                                    </div>
                                </div>
                            </div>

                            <div class="fi-ta-ctn overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="fi-ta-table w-full text-xs text-left">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold">No PR</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">Tgl est.</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">Metode</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">Qty</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">Last PO</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">OE/unit final</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">Total</th>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold text-right">Dokumen</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.07]">
                                            @foreach ($activeMaterialDetail['oes'] as $oe)
                                                <tr>
                                                    <td class="px-3.5 py-2.5 font-mono whitespace-nowrap">
                                                        @if ($oe->is_draft)
                                                            <x-filament::badge color="warning" size="sm">{{ $oe->pr_number }}</x-filament::badge>
                                                        @else
                                                            <x-filament::button type="button" size="xs" color="gray" wire:click="selectPr('{{ $oe->pr_number }}')">
                                                                {{ $oe->pr_number }}
                                                            </x-filament::button>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2.5 tabular-nums whitespace-nowrap">{{ $oe->estimation_date?->format('d/m/Y') ?? '–' }}</td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap">{{ $oe->method }}</td>
                                                    <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">{{ number_format((float) $oe->quantity, 0, ',', '.') }}</td>
                                                    <td class="px-3 py-2.5 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $oe->last_po_no ?: ($oe->methanex_price_usd ? '$'.number_format((float) $oe->methanex_price_usd, 0).'/MT' : '–') }}</td>
                                                    <td class="px-3 py-2.5 text-right font-bold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $oe->final_unit_price_idr, 0, ',', '.') }}</td>
                                                    <td class="px-3 py-2.5 text-right font-bold tabular-nums whitespace-nowrap text-[#0054A6] dark:text-[#83A2DB]">Rp {{ number_format((float) $oe->total_oe_idr, 0, ',', '.') }}</td>
                                                    <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <x-filament::button
                                                                type="button"
                                                                size="xs"
                                                                color="gray"
                                                                icon="heroicon-o-arrow-down-tray"
                                                                wire:click="downloadOePdf('{{ $oe->pr_number }}', '{{ $oe->kind }}')"
                                                            >
                                                                PDF OE
                                                            </x-filament::button>
                                                            @if (! $oe->is_draft && (float) $oe->total_oe_idr > 1000000000 && $canDraft)
                                                                <x-filament::button
                                                                    type="button"
                                                                    size="xs"
                                                                    color="primary"
                                                                    wire:click="mountAction('createTkdn', { prNumber: '{{ $oe->pr_number }}' })"
                                                                >
                                                                    TKDN
                                                                </x-filament::button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </section>

                    {{-- KARTU 3: Teks PR SAP (Siap Salin) --}}
                    <section x-data="{ copiedHead: false, copiedItem: false }" class="fi-section p-4 sm:p-6 space-y-4 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Teks PR SAP</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Buku Spesifikasi Rev 2 &amp; Kamus Persyaratan Kimia</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if ($prText['has_b3'])
                                    <x-filament::badge color="danger" size="sm">B3</x-filament::badge>
                                @endif
                                @if ($prText['has_k3'])
                                    <x-filament::badge color="warning" size="sm">Syarat K3 Angkut</x-filament::badge>
                                @endif
                            </div>
                        </div>

                        @foreach ($prText['warnings'] as $warn)
                            <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-200">
                                {{ $warn }}
                            </div>
                        @endforeach

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Header Note</span>
                                    <x-filament::button
                                        type="button"
                                        size="xs"
                                        color="gray"
                                        icon="heroicon-o-clipboard-document"
                                        x-on:click="navigator.clipboard.writeText($refs.prHead.value); copiedHead = true; setTimeout(() => copiedHead = false, 2000)"
                                    >
                                        <span x-text="copiedHead ? 'Tersalin' : 'Salin Header Note'">Salin Header Note</span>
                                    </x-filament::button>
                                </div>
                                <div class="fi-input-wrp overflow-hidden">
                                    <textarea x-ref="prHead" readonly rows="9" class="fi-textarea block w-full border-none bg-transparent p-3.5 font-mono text-[11.5px] leading-relaxed text-slate-900 dark:text-slate-100 focus:ring-0">{{ $prText['header_note'] }}</textarea>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Item Text</span>
                                    <x-filament::button
                                        type="button"
                                        size="xs"
                                        color="gray"
                                        icon="heroicon-o-clipboard-document"
                                        x-on:click="navigator.clipboard.writeText($refs.prItem.value); copiedItem = true; setTimeout(() => copiedItem = false, 2000)"
                                    >
                                        <span x-text="copiedItem ? 'Tersalin' : 'Salin Item Text'">Salin Item Text</span>
                                    </x-filament::button>
                                </div>
                                <div class="fi-input-wrp overflow-hidden">
                                    <textarea x-ref="prItem" readonly rows="14" class="fi-textarea block w-full border-none bg-transparent p-3.5 font-mono text-[11.5px] leading-relaxed text-slate-900 dark:text-slate-100 focus:ring-0">{{ $prText['item_text'] }}</textarea>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- KARTU 4: PR & PO Berjalan + Form TKDN Terbit --}}
                    <section class="fi-section p-4 sm:p-6 space-y-4 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">PR, PO &amp; Form TKDN</h3>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $activeMaterialDetail['prs']->count() }} PR &middot; {{ $activeMaterialDetail['tkdn_forms']->count() }} TKDN</span>
                        </div>

                        @if ($activeMaterialDetail['prs']->isEmpty())
                            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada PR atau PO yang tercatat untuk material ini.</p>
                        @else
                            <div class="fi-ta-ctn overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="fi-ta-table w-full text-xs text-left">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold">No PR</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">Tgl PR</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">Tahap / Status</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">No PO</th>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold text-right">Total OE</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.07]">
                                            @foreach ($activeMaterialDetail['prs'] as $pr)
                                                <tr>
                                                    <td class="px-3.5 py-2.5 font-mono whitespace-nowrap">
                                                        @if ($pr->pr_number)
                                                            <x-filament::button type="button" size="xs" color="gray" wire:click="selectPr('{{ $pr->pr_number }}')">
                                                                {{ $pr->pr_number }}
                                                            </x-filament::button>
                                                        @else
                                                            <x-filament::badge color="warning" size="sm">Draft</x-filament::badge>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2.5 tabular-nums whitespace-nowrap">{{ $pr->pr_date?->format('d/m/Y') ?? '–' }}</td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                                        <x-filament::badge color="info" size="sm">{{ $pr->status }}</x-filament::badge>
                                                    </td>
                                                    <td class="px-3 py-2.5 font-mono whitespace-nowrap">
                                                        @if ($pr->pos->isNotEmpty())
                                                            {{ $pr->pos->pluck('po_number')->implode(', ') }}
                                                        @else
                                                            <x-filament::badge color="warning" size="sm">Belum PO</x-filament::badge>
                                                        @endif
                                                    </td>
                                                    <td class="px-3.5 py-2.5 text-right font-bold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $pr->total_oe_idr, 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        @if ($activeMaterialDetail['tkdn_forms']->isNotEmpty())
                            <div class="space-y-2 pt-2 border-t border-black/[0.06] dark:border-white/[0.08]">
                                <div class="text-xs font-bold text-slate-700 dark:text-slate-200">Form TKDN Terbit</div>
                                @foreach ($activeMaterialDetail['tkdn_forms'] as $tf)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-emerald-500/10 border border-emerald-500/25 px-3.5 py-2.5 text-xs">
                                        <div>
                                            <span class="font-mono font-bold text-emerald-700 dark:text-emerald-300">{{ $tf->form_number }}</span>
                                            <span class="text-slate-600 dark:text-slate-300 ml-2">PR {{ $tf->pr_number }} &middot; {{ $tf->procurement_name }}</span>
                                        </div>
                                        <x-filament::button type="button" size="xs" color="success" icon="heroicon-o-arrow-down-tray" wire:click="downloadTkdnPdf({{ $tf->id }})">
                                            Unduh PDF TKDN
                                        </x-filament::button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    {{-- KARTU 5: Surat Klarifikasi (Linimasa Vertikal seperti ZIP) --}}
                    <section class="fi-section p-4 sm:p-6 space-y-3 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Surat Klarifikasi</h3>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $activeMaterialDetail['letters']->count() }} surat</span>
                        </div>

                        @if ($activeMaterialDetail['letters']->isEmpty())
                            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada surat klarifikasi tercatat untuk material ini.</p>
                        @else
                            <div class="border-l-2 border-slate-200 dark:border-white/15 ml-2 pl-4 space-y-3">
                                @foreach ($activeMaterialDetail['letters'] as $ltr)
                                    <div class="relative text-xs">
                                        <span class="absolute -left-[22px] top-1.5 w-2.5 h-2.5 rounded-full bg-[#F47920] ring-4 ring-white dark:ring-slate-900"></span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-slate-500 dark:text-slate-400">{{ $ltr->letter_date?->format('d/m/Y') ?? '–' }}</span>
                                            <span class="font-mono font-bold text-[#0054A6] dark:text-[#83A2DB]">{{ $ltr->letter_number ?: $ltr->stage_code }}</span>
                                            <span class="text-slate-500">&middot; {{ $ltr->sender }} &rarr; {{ $ltr->recipient }}</span>
                                        </div>
                                        <p class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $ltr->subject }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @elseif ($viewMode === 'pr' && $activePrDetail)
                    {{-- ================= MODE PER PR (PERSIS ZIP) ================= --}}
                    <section class="fi-section p-4 sm:p-6 space-y-4 min-w-0">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="font-mono text-lg sm:text-xl font-extrabold text-[#0054A6] dark:text-[#83A2DB] break-all">
                                    PR {{ $activePrDetail['pr_number'] }}
                                </div>
                                <div class="text-sm font-medium text-slate-600 dark:text-slate-300 mt-0.5">
                                    {{ $activePrDetail['title'] }}
                                </div>
                                @if (! empty($activePrDetail['codes']))
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs text-slate-500 dark:text-slate-400">Lihat per material:</span>
                                        @foreach ($activePrDetail['codes'] as $c)
                                            <x-filament::button type="button" size="xs" color="gray" wire:click="selectMaterial('{{ $c }}')">
                                                {{ $c }}
                                            </x-filament::button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if (! empty($activePrDetail['spek_codes']))
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="info"
                                        icon="heroicon-o-document-arrow-down"
                                        wire:click="downloadSpekPdf('{{ implode(',', $activePrDetail['spek_codes']) }}', 'SPEK_{{ $activePrDetail['pr_number'] }}')"
                                    >
                                        Unduh SPEK (PDF)
                                    </x-filament::button>
                                @endif
                                <x-filament::badge :color="$activePrDetail['pos']->isNotEmpty() ? 'success' : 'warning'">
                                    {{ $activePrDetail['pos']->isNotEmpty() ? 'PO terbit' : 'Menunggu PO' }}
                                </x-filament::badge>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-black/[0.06] dark:border-white/[0.08]">
                            <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total OE</div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                                    Rp {{ number_format($activePrDetail['total_oe'], 0, ',', '.') }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">No PO</div>
                                <div class="text-sm font-mono font-bold text-slate-900 dark:text-white mt-0.5 truncate">
                                    {{ $activePrDetail['pos']->isNotEmpty() ? $activePrDetail['pos']->pluck('po_number')->implode(', ') : '–' }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-slate-100/75 dark:bg-white/[0.04] border border-black/[0.04] dark:border-white/[0.07] px-3 py-2.5">
                                <div class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Surat</div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                                    {{ $activePrDetail['letters']->count() }} surat
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- OE / HPS PR --}}
                    <section class="fi-section p-4 sm:p-6 space-y-3 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">OE / HPS</h3>
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach ($activePrDetail['oes']->unique('kind') as $oeBtn)
                                    <x-filament::button
                                        type="button"
                                        size="xs"
                                        color="primary"
                                        icon="heroicon-o-arrow-down-tray"
                                        wire:click="downloadOePdf('{{ $oeBtn->pr_number }}', '{{ $oeBtn->kind }}')"
                                    >
                                        PDF OE {{ $oeBtn->pr_number }}
                                    </x-filament::button>
                                @endforeach
                            </div>
                        </div>

                        @if ($activePrDetail['oes']->isEmpty())
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada OE tercatat untuk PR ini.</p>
                                @if ($canDraft && ! empty($activePrDetail['codes']))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($activePrDetail['codes'] as $c)
                                            <x-filament::button
                                                type="button"
                                                size="xs"
                                                color="primary"
                                                wire:click="mountAction('createOe', { materialCode: '{{ $c }}', prNumber: '{{ $activePrDetail['pr_number'] }}' })"
                                            >
                                                Buat OE {{ $c }}
                                            </x-filament::button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="fi-ta-ctn overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="fi-ta-table w-full text-xs text-left">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold">Material</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold">Metode</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">Qty</th>
                                                <th class="fi-ta-header-cell px-3 py-2.5 font-semibold text-right">OE/unit final</th>
                                                <th class="fi-ta-header-cell px-3.5 py-2.5 font-semibold text-right">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.07]">
                                            @foreach ($activePrDetail['oes'] as $oe)
                                                <tr>
                                                    <td class="px-3.5 py-2.5 min-w-[11rem]">
                                                        <span class="font-mono text-[11px] font-bold text-[#0054A6] dark:text-[#83A2DB] block">{{ $oe->material_code }}</span>
                                                        <span class="font-semibold">{{ $oe->material_name }}</span>
                                                    </td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap">{{ $oe->method }}</td>
                                                    <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">{{ number_format((float) $oe->quantity, 0, ',', '.') }} {{ $oe->uom }}</td>
                                                    <td class="px-3 py-2.5 text-right font-bold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $oe->final_unit_price_idr, 0, ',', '.') }}</td>
                                                    <td class="px-3.5 py-2.5 text-right font-bold tabular-nums whitespace-nowrap text-[#0054A6] dark:text-[#83A2DB]">Rp {{ number_format((float) $oe->total_oe_idr, 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </section>

                    {{-- Form TKDN (Pengadaan > Rp1 Miliar) --}}
                    @if ($activePrDetail['requires_tkdn'] || $activePrDetail['tkdn_forms']->isNotEmpty())
                        <section class="fi-section p-4 sm:p-6 space-y-3 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Form TKDN</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Wajib untuk nilai OE melebihi Rp1.000.000.000</p>
                                </div>
                                @if ($activePrDetail['tkdn_forms']->isEmpty() && $canDraft)
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="primary"
                                        icon="heroicon-o-document-check"
                                        wire:click="mountAction('createTkdn', { prNumber: '{{ $activePrDetail['pr_number'] }}' })"
                                    >
                                        Siapkan Form TKDN
                                    </x-filament::button>
                                @endif
                            </div>

                            @foreach ($activePrDetail['tkdn_forms'] as $tf)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-emerald-500/10 border border-emerald-500/25 px-4 py-3 text-xs">
                                    <div>
                                        <span class="font-mono font-bold text-emerald-700 dark:text-emerald-300">{{ $tf->form_number }}</span>
                                        <span class="text-slate-600 dark:text-slate-300 ml-2">{{ $tf->procurement_name }}</span>
                                    </div>
                                    <x-filament::button type="button" size="xs" color="success" icon="heroicon-o-arrow-down-tray" wire:click="downloadTkdnPdf({{ $tf->id }})">
                                        Unduh PDF TKDN
                                    </x-filament::button>
                                </div>
                            @endforeach
                        </section>
                    @endif

                    {{-- Teks PR SAP untuk Material di dalam PR --}}
                    @if (! empty($activePrDetail['pr_texts']))
                        @php $firstCode = array_key_first($activePrDetail['pr_texts']); @endphp
                        <section x-data="{ activeCode: '{{ $firstCode }}', copiedHead: false, copiedItem: false }" class="fi-section p-4 sm:p-6 space-y-4 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Teks PR SAP</h3>
                                @if (count($activePrDetail['pr_texts']) > 1)
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach (array_keys($activePrDetail['pr_texts']) as $codeKey)
                                            <x-filament::button
                                                type="button"
                                                size="xs"
                                                color="gray"
                                                x-on:click="activeCode = '{{ $codeKey }}'"
                                            >
                                                {{ $codeKey }}
                                            </x-filament::button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @foreach ($activePrDetail['pr_texts'] as $codeKey => $pt)
                                <div x-show="activeCode === '{{ $codeKey }}'" class="space-y-3">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Header Note ({{ $codeKey }})</span>
                                            <x-filament::button
                                                type="button"
                                                size="xs"
                                                color="gray"
                                                icon="heroicon-o-clipboard-document"
                                                x-on:click="navigator.clipboard.writeText($refs['head_{{ $codeKey }}'].value); copiedHead = true; setTimeout(() => copiedHead = false, 2000)"
                                            >
                                                <span x-text="copiedHead ? 'Tersalin' : 'Salin Header Note'">Salin Header Note</span>
                                            </x-filament::button>
                                        </div>
                                        <div class="fi-input-wrp overflow-hidden">
                                            <textarea x-ref="head_{{ $codeKey }}" readonly rows="8" class="fi-textarea block w-full border-none bg-transparent p-3.5 font-mono text-[11.5px] leading-relaxed text-slate-900 dark:text-slate-100 focus:ring-0">{{ $pt['header_note'] }}</textarea>
                                        </div>
                                    </div>

                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Item Text ({{ $codeKey }})</span>
                                            <x-filament::button
                                                type="button"
                                                size="xs"
                                                color="gray"
                                                icon="heroicon-o-clipboard-document"
                                                x-on:click="navigator.clipboard.writeText($refs['item_{{ $codeKey }}'].value); copiedItem = true; setTimeout(() => copiedItem = false, 2000)"
                                            >
                                                <span x-text="copiedItem ? 'Tersalin' : 'Salin Item Text'">Salin Item Text</span>
                                            </x-filament::button>
                                        </div>
                                        <div class="fi-input-wrp overflow-hidden">
                                            <textarea x-ref="item_{{ $codeKey }}" readonly rows="12" class="fi-textarea block w-full border-none bg-transparent p-3.5 font-mono text-[11.5px] leading-relaxed text-slate-900 dark:text-slate-100 focus:ring-0">{{ $pt['item_text'] }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </section>
                    @endif

                    {{-- Surat Klarifikasi PR --}}
                    <section class="fi-section p-4 sm:p-6 space-y-3 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Surat Klarifikasi</h3>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $activePrDetail['letters']->count() }} surat</span>
                        </div>

                        @if ($activePrDetail['letters']->isEmpty())
                            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada surat tercatat untuk PR ini.</p>
                        @else
                            <div class="border-l-2 border-slate-200 dark:border-white/15 ml-2 pl-4 space-y-3">
                                @foreach ($activePrDetail['letters'] as $ltr)
                                    <div class="relative text-xs">
                                        <span class="absolute -left-[22px] top-1.5 w-2.5 h-2.5 rounded-full bg-[#F47920] ring-4 ring-white dark:ring-slate-900"></span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-slate-500 dark:text-slate-400">{{ $ltr->letter_date?->format('d/m/Y') ?? '–' }}</span>
                                            <span class="font-mono font-bold text-[#0054A6] dark:text-[#83A2DB]">{{ $ltr->letter_number ?: $ltr->stage_code }}</span>
                                            <span class="text-slate-500">&middot; {{ $ltr->sender }} &rarr; {{ $ltr->recipient }}</span>
                                        </div>
                                        <p class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $ltr->subject }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @else
                    <section class="fi-section p-8 text-center space-y-2">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Pilih PR atau Material di Daftar</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Ketik nomor PR, kode SAP, atau nama bahan kimia di panel kiri untuk melihat stok, riwayat OE/HPS, Form TKDN, Teks PR SAP, PDF Spesifikasi, dan surat klarifikasi dalam satu layar.
                        </p>
                    </section>
                @endif
            </main>
        </div>
    </div>
</x-filament-panels::page>

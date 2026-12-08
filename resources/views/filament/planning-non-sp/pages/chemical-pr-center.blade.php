<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. 5 Kartu Status Stok Interaktif (PKT Bento Style — Klik untuk Saring) --}}
        @php
            $statusCards = [
                ['key' => 'urgent', 'label' => 'Segera buat PR', 'dot' => 'bg-[#CE6969]', 'text' => 'text-[#CE6969] dark:text-rose-400'],
                ['key' => 'soon', 'label' => 'Siapkan PR (≤ 30 hr)', 'dot' => 'bg-amber-500', 'text' => 'text-amber-600 dark:text-amber-400'],
                ['key' => 'pr', 'label' => 'Sudah ada PR/PO', 'dot' => 'bg-[#0054A6]', 'text' => 'text-[#0054A6] dark:text-[#83A2DB]'],
                ['key' => 'ok', 'label' => 'Stok aman', 'dot' => 'bg-emerald-500', 'text' => 'text-emerald-600 dark:text-emerald-400'],
                ['key' => 'cek', 'label' => 'Cek manual', 'dot' => 'bg-slate-400', 'text' => 'text-slate-600 dark:text-slate-300'],
            ];
        @endphp

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            @foreach ($statusCards as $card)
                @php $activeSt = $statusFilter === $card['key']; @endphp
                <button
                    type="button"
                    wire:click="toggleStatusFilter('{{ $card['key'] }}')"
                    class="pkt-bento-card text-left rounded-[22px] p-4 bg-white dark:bg-[#151B24] border transition-all duration-200 cursor-pointer hover:-translate-y-0.5 hover:shadow-md {{ $activeSt ? 'border-[#F47920] ring-2 ring-[#F47920]/20' : 'border-black/[0.06] dark:border-white/[0.08] hover:border-[#F47920]/40' }}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ $card['label'] }}</span>
                        <span class="w-2 h-2 rounded-full {{ $card['dot'] }} shrink-0"></span>
                    </div>
                    <div class="mt-1.5 flex items-baseline gap-1.5">
                        <span class="text-2xl font-extrabold tabular-nums {{ $card['text'] }}">{{ $statusCounts[$card['key']] ?? 0 }}</span>
                        <span class="text-xs text-slate-400">material</span>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- 2. Layout 2 Kolom Terpadu: Kiri Daftar Material/PR, Kanan 1 Layar Lengkap --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Panel Kiri (4 kolom) --}}
            <aside class="lg:col-span-4 pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden flex flex-col max-h-[78vh]">
                <div class="p-4 border-b border-black/[0.05] dark:border-white/[0.07] space-y-3">
                    {{-- Segmented Mode Switch: Per Material / Per PR --}}
                    <div class="grid grid-cols-2 p-1 rounded-full bg-slate-100 dark:bg-white/[0.06] border border-black/[0.05] dark:border-white/[0.08]">
                        <button
                            type="button"
                            wire:click="setMode('mat')"
                            class="py-1.5 rounded-full text-xs font-bold transition-all cursor-pointer {{ $viewMode === 'mat' ? 'bg-[#F47920] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-[#10141A] dark:hover:text-white' }}"
                        >
                            Per Material ({{ count($filteredMaterials) }})
                        </button>
                        <button
                            type="button"
                            wire:click="setMode('pr')"
                            class="py-1.5 rounded-full text-xs font-bold transition-all cursor-pointer {{ $viewMode === 'pr' ? 'bg-[#F47920] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-[#10141A] dark:hover:text-white' }}"
                        >
                            Per PR ({{ count($filteredPrs) }})
                        </button>
                    </div>

                    {{-- Search Input --}}
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Cari 4000638, NaOH, atau No PR..."
                        class="w-full rounded-xl border border-black/[0.08] dark:border-white/[0.12] bg-slate-50/80 dark:bg-white/[0.04] px-3.5 py-2 text-xs text-[#10141A] dark:text-white placeholder-slate-400 focus:border-[#F47920] focus:ring-2 focus:ring-[#F47920]/20 focus:outline-none"
                    />

                    {{-- Filter Chips --}}
                    <div class="flex flex-wrap gap-1.5">
                        @foreach (['all' => 'Semua', 'oe' => 'Ada OE', 'nopo' => 'Belum PO', 'surat' => 'Ada Surat'] as $ck => $cl)
                            <button
                                type="button"
                                wire:click="setFilterChip('{{ $ck }}')"
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer {{ $filterChip === $ck ? 'bg-[#0054A6] text-white border-[#0054A6]' : 'bg-white dark:bg-white/[0.04] text-slate-600 dark:text-slate-300 border-black/[0.07] dark:border-white/[0.1] hover:border-[#F47920]' }}"
                            >
                                {{ $cl }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Scrollable List --}}
                <div class="overflow-y-auto divide-y divide-black/[0.05] dark:divide-white/[0.06] flex-1">
                    @if ($viewMode === 'mat')
                        @forelse ($filteredMaterials as $row)
                            @php $isSel = $selectedMaterialCode === $row['code']; @endphp
                            <button
                                type="button"
                                wire:click="selectMaterial('{{ $row['code'] }}')"
                                class="w-full text-left px-4 py-3 transition-colors cursor-pointer {{ $isSel ? 'bg-[#F47920]/10 dark:bg-[#F47920]/15 border-l-4 border-l-[#F47920]' : 'hover:bg-slate-50 dark:hover:bg-white/[0.04]' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs font-bold text-[#10141A] dark:text-white leading-snug">{{ $row['name'] }}</span>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $row['oe_count'] > 0 ? 'bg-[#0054A6]/15 text-[#0054A6] dark:text-[#83A2DB]' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-400' }}">OE</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $row['pr_count'] > 0 ? 'bg-[#F47920]/15 text-[#F47920]' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-400' }}">{{ $row['pr_count'] }} PR</span>
                                    </div>
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-2">
                                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $row['code'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ match ($row['status']['key']) { 'urgent' => 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300', 'soon' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'pr' => 'bg-[#0054A6]/15 text-[#0054A6] dark:text-sky-300', 'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', default => 'bg-slate-100 dark:bg-white/10 text-slate-500' } }}">
                                        {{ $row['status']['label'] }}
                                    </span>
                                </div>
                            </button>
                        @empty
                            <div class="p-6 text-xs text-slate-500 text-center">Tidak ada material bahan kimia yang cocok.</div>
                        @endforelse
                    @else
                        @forelse ($filteredPrs as $row)
                            @php $isSel = $selectedPrNumber === $row['pr_number']; @endphp
                            <button
                                type="button"
                                wire:click="selectPr('{{ $row['pr_number'] }}')"
                                class="w-full text-left px-4 py-3 transition-colors cursor-pointer {{ $isSel ? 'bg-[#F47920]/10 dark:bg-[#F47920]/15 border-l-4 border-l-[#F47920]' : 'hover:bg-slate-50 dark:hover:bg-white/[0.04]' }}"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-extrabold text-[#0054A6] dark:text-[#83A2DB]">{{ $row['pr_number'] }}</span>
                                    <div class="flex items-center gap-1">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $row['has_oe'] ? 'bg-[#0054A6]/15 text-[#0054A6]' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-400' }}">OE</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $row['has_po'] ? 'bg-emerald-500/15 text-emerald-700' : 'bg-amber-500/15 text-amber-700' }}">{{ $row['has_po'] ? 'PO' : 'PR' }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $row['has_letters'] ? 'bg-[#F47920]/15 text-[#F47920]' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-400' }}">Surat</span>
                                    </div>
                                </div>
                                <div class="mt-1 text-xs font-semibold text-[#10141A] dark:text-white truncate">{{ $row['title'] }}</div>
                            </button>
                        @empty
                            <div class="p-6 text-xs text-slate-500 text-center">Belum ada PR Bahan Kimia tercatat. Buat OE atau PR baru dari tab Per Material.</div>
                        @endforelse
                    @endif
                </div>
            </aside>

            {{-- Panel Kanan (8 kolom) --}}
            <main class="lg:col-span-8 space-y-5">
                @if ($viewMode === 'mat' && $activeMaterialDetail)
                    @php
                        /** @var \App\Models\PlanningMaterial $mat */
                        $mat = $activeMaterialDetail['material'];
                        $prText = $activeMaterialDetail['pr_text'];
                    @endphp

                    {{-- Hero Card Material --}}
                    <section class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs overflow-hidden">
                        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.06),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)]"></div>
                        <div class="relative z-10 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB]">
                                        SAP {{ $mat->material_code }}
                                    </span>
                                    @if ($mat->spec_reference)
                                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ $mat->spec_reference }}</span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ match ($activeMaterialDetail['status']['key']) { 'urgent' => 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300', 'soon' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'pr' => 'bg-[#0054A6]/15 text-[#0054A6] dark:text-sky-300', 'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', default => 'bg-slate-100 dark:bg-white/10 text-slate-500' } }}">
                                        {{ $activeMaterialDetail['status']['label'] }}
                                    </span>
                                </div>
                                <h2 class="text-xl font-extrabold text-[#10141A] dark:text-white mt-2">{{ $mat->name }}</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $activeMaterialDetail['status']['reason'] }}</p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if ($activeMaterialDetail['has_spek'])
                                    <button
                                        type="button"
                                        wire:click="downloadSpekPdf('{{ $mat->material_code }}', 'SPEK_{{ $mat->material_code }}')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold bg-[#0054A6] hover:bg-[#003f7d] text-white shadow-xs transition-colors cursor-pointer"
                                    >
                                        <x-heroicon-o-document-arrow-down class="w-4 h-4" />
                                        Unduh SPEK (PDF)
                                    </button>
                                @endif
                                @if ($canDraft)
                                    <button
                                        type="button"
                                        wire:click="openNewOeForm('{{ $mat->material_code }}')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold bg-[#F47920] hover:bg-[#d96512] text-white shadow-xs transition-colors cursor-pointer"
                                    >
                                        <x-heroicon-o-calculator class="w-4 h-4" />
                                        + Buat OE Baru
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Grid Fakta Stok 12 Kolom --}}
                        <div class="relative z-10 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2.5 mt-5 pt-4 border-t border-black/[0.05] dark:border-white/[0.06] text-xs">
                            @php
                                $facts = [
                                    ['BOH', number_format((float) $mat->boh, 0, ',', '.').' '.$mat->uom],
                                    ['BOH + BOO', number_format($mat->booh(), 0, ',', '.').' '.$mat->uom],
                                    ['In QC', number_format((float) $mat->qc_qty, 0, ',', '.')],
                                    ['Pakai / bln', number_format((float) $mat->monthly_usage, 0, ',', '.')],
                                    ['ROP', number_format((float) $mat->rop, 0, ',', '.')],
                                    ['Max Stock', $mat->max_stock !== null ? number_format((float) $mat->max_stock, 0, ',', '.') : '–'],
                                    ['Sisa Stok', $mat->monthsOfCoverageBoh() !== null ? $mat->monthsOfCoverageBoh().' bln' : '–'],
                                    ['Habis (BOH)', $mat->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '–'],
                                    ['Habis (BOOH)', $mat->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '–'],
                                    ['Delivery Time', $mat->delivery_time_days ? $mat->delivery_time_days.' hari' : '–'],
                                    ['Total Lead Time', $mat->total_lead_time_days ? $mat->total_lead_time_days.' hari' : '–'],
                                    ['Rencana PR Terbit', $mat->planned_pr_date?->translatedFormat('d M Y') ?? '–'],
                                ];
                            @endphp
                            @foreach ($facts as [$fl, $fv])
                                <div class="rounded-xl bg-slate-50/90 dark:bg-white/[0.035] border border-black/[0.05] dark:border-white/[0.07] p-2.5">
                                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $fl }}</div>
                                    <div class="text-xs font-extrabold text-[#10141A] dark:text-white mt-0.5 tabular-nums truncate">{{ $fv }}</div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Form Kalkulator OE Baru (Muncul saat tombol + Buat OE Baru diklik) --}}
                    @if ($showOeForm)
                        <section class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-[#F47920]/40 p-5 sm:p-6 shadow-sm space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-extrabold text-[#10141A] dark:text-white">
                                    Kalkulator OE Baru ({{ $oeKind === 'methanol' ? 'Methanol · Methanex' : 'Non-Methanol · Present Value CIF' }})
                                </h3>
                                <button type="button" wire:click="$set('showOeForm', false)" class="text-xs font-semibold text-slate-500 hover:text-[#F47920] cursor-pointer">Tutup</button>
                            </div>

                            @if ($oeKind === 'non_methanol')
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">No PR SAP (kosong = Draft)</span>
                                        <input type="text" wire:model.live="oeForm.pr_number" placeholder="24000xxxxx" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">Qty Order ({{ $oeForm['uom'] ?? 'Kg' }})</span>
                                        <input type="number" step="any" wire:model.live="oeForm.quantity" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">Last PO / Referensi</span>
                                        <input type="text" wire:model.live="oeForm.last_po_no" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">Last PO Price (IDR)</span>
                                        <input type="number" step="any" wire:model.live="oeForm.last_po_price_idr" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">Tgl PO</span>
                                        <input type="date" wire:model.live="oeForm.last_po_date" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">Tgl Estimasi</span>
                                        <input type="date" wire:model.live="oeForm.estimation_date" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">ETA (menentukan N)</span>
                                        <input type="date" wire:model.live="oeForm.eta_date" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">CIF (%)</span>
                                        <input type="text" wire:model.live="oeForm.cif_percent" placeholder="3,17" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                    <label class="space-y-1">
                                        <span class="font-semibold text-slate-500">OE/Unit Final (kosong = otomatis)</span>
                                        <input type="number" step="any" wire:model.live="oeForm.final_unit_price_idr" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" />
                                    </label>
                                </div>

                                @if ($oePreview)
                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5 text-xs pt-2">
                                        <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-2.5"><span class="text-[10px] text-slate-400 block">N (tahun)</span><strong class="tabular-nums">{{ $oePreview['n_years'] !== null ? number_format($oePreview['n_years'], 3, ',', '.') : '–' }}</strong></div>
                                        <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-2.5"><span class="text-[10px] text-slate-400 block">PV</span><strong class="tabular-nums">{{ $oePreview['pv_factor'] !== null ? number_format($oePreview['pv_factor'], 4, ',', '.') : '–' }}</strong></div>
                                        <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-2.5"><span class="text-[10px] text-slate-400 block">PV × Last PO</span><strong class="tabular-nums">{{ $oePreview['calculated_unit_price_idr'] !== null ? 'Rp '.number_format($oePreview['calculated_unit_price_idr'], 0, ',', '.') : '–' }}</strong></div>
                                        <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-2.5"><span class="text-[10px] text-slate-400 block">Saran Pembulatan</span><strong class="tabular-nums text-[#0054A6] dark:text-[#83A2DB]">{{ $oePreview['suggested_rounded_idr'] !== null ? 'Rp '.number_format($oePreview['suggested_rounded_idr'], 0, ',', '.') : '–' }}</strong></div>
                                        <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-2.5"><span class="text-[10px] text-slate-400 block">OE/Unit Final</span><strong class="tabular-nums text-[#F47920]">{{ $oePreview['final_unit_price_idr'] !== null ? 'Rp '.number_format($oePreview['final_unit_price_idr'], 0, ',', '.') : '–' }}</strong></div>
                                        <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-2.5"><span class="text-[10px] text-slate-400 block">Total OE {{ $oePreview['requires_tkdn'] ? '· Perlu TKDN' : '' }}</span><strong class="tabular-nums">{{ $oePreview['total_oe_idr'] !== null ? 'Rp '.number_format($oePreview['total_oe_idr'], 0, ',', '.') : '–' }}</strong></div>
                                    </div>
                                @endif
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                    <label class="space-y-1"><span class="font-semibold text-slate-500">No PR SAP</span><input type="text" wire:model.live="oeForm.pr_number" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" /></label>
                                    <label class="space-y-1"><span class="font-semibold text-slate-500">Qty Order (Kg)</span><input type="number" wire:model.live="oeForm.quantity" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" /></label>
                                    <label class="space-y-1"><span class="font-semibold text-slate-500">Methanex Price (USD/MT)</span><input type="number" step="any" wire:model.live="oeForm.methanex_price_usd" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" /></label>
                                    <label class="space-y-1"><span class="font-semibold text-slate-500">Margin (USD/MT)</span><input type="number" step="any" wire:model.live="oeForm.margin_usd" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" /></label>
                                    <label class="space-y-1"><span class="font-semibold text-slate-500">Hedging (USD/MT)</span><input type="number" step="any" wire:model.live="oeForm.hedging_usd" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" /></label>
                                    <label class="space-y-1"><span class="font-semibold text-slate-500">Kurs USD-IDR (Rp)</span><input type="number" step="any" wire:model.live="oeForm.usd_idr_rate" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-2 text-xs" /></label>
                                </div>
                            @endif

                            <div class="flex items-center gap-2 pt-2">
                                <button type="button" wire:click="saveOe" class="px-4 py-2 rounded-full bg-[#F47920] hover:bg-[#d96512] text-white text-xs font-bold cursor-pointer">
                                    Simpan OE ke Rekap
                                </button>
                                <button type="button" wire:click="$set('showOeForm', false)" class="px-4 py-2 rounded-full border border-slate-300 dark:border-white/15 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                                    Batal
                                </button>
                            </div>
                        </section>
                    @endif

                    {{-- Kartu Riwayat OE & Draft OE --}}
                    <section class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Rekap Internal</span>
                                <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Riwayat OE / HPS</h3>
                            </div>
                        </div>

                        @if ($activeMaterialDetail['oes']->isEmpty())
                            <p class="text-xs text-slate-500">Belum ada riwayat OE untuk material ini. Klik <strong>+ Buat OE Baru</strong> untuk menghitung dan mencetak PDF OE resmi.</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="text-slate-500 border-b border-black/[0.06] dark:border-white/[0.08]">
                                        <tr>
                                            <th class="py-2">No PR / Draft</th>
                                            <th class="py-2">Tgl Est.</th>
                                            <th class="py-2">Metode</th>
                                            <th class="py-2 text-right">Qty</th>
                                            <th class="py-2 text-right">OE/Unit Final</th>
                                            <th class="py-2 text-right">Total OE</th>
                                            <th class="py-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                                        @foreach ($activeMaterialDetail['oes'] as $oe)
                                            <tr>
                                                <td class="py-2.5 font-mono font-bold">
                                                    @if ($oe->is_draft)
                                                        <span class="text-amber-600">{{ $oe->pr_number }}</span>
                                                        @if ($canDraft)
                                                            <div class="mt-1 flex items-center gap-1">
                                                                <input type="text" wire:model.defer="draftPrInputs.{{ $oe->id }}" placeholder="24000xxxxx" maxlength="10" class="w-28 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" />
                                                                <button type="button" wire:click="assignDraftPr({{ $oe->id }})" class="px-2 py-1 rounded-lg bg-[#0054A6] text-white text-[10px] font-bold cursor-pointer">Isi PR</button>
                                                            </div>
                                                        @endif
                                                    @else
                                                        <button type="button" wire:click="selectPr('{{ $oe->pr_number }}')" class="text-[#0054A6] dark:text-[#83A2DB] hover:underline cursor-pointer">{{ $oe->pr_number }}</button>
                                                    @endif
                                                </td>
                                                <td class="py-2.5">{{ $oe->estimation_date?->format('d/m/Y') ?? '–' }}</td>
                                                <td class="py-2.5">{{ $oe->method }}</td>
                                                <td class="py-2.5 text-right tabular-nums">{{ number_format((float) $oe->quantity, 0, ',', '.') }}</td>
                                                <td class="py-2.5 text-right font-bold tabular-nums">Rp {{ number_format((float) $oe->final_unit_price_idr, 0, ',', '.') }}</td>
                                                <td class="py-2.5 text-right font-bold tabular-nums">Rp {{ number_format((float) $oe->total_oe_idr, 0, ',', '.') }}</td>
                                                <td class="py-2.5 text-right">
                                                    <div class="inline-flex gap-1">
                                                        <button type="button" wire:click="downloadOePdf('{{ $oe->pr_number }}', '{{ $oe->kind }}')" class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-white/10 hover:bg-[#F47920] hover:text-white text-[11px] font-bold transition-colors cursor-pointer">
                                                            PDF OE
                                                        </button>
                                                        @if (! $oe->is_draft && (float) $oe->total_oe_idr > 1000000000 && $canDraft)
                                                            <button type="button" wire:click="openTkdnPreview('{{ $oe->pr_number }}')" class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white text-[11px] font-bold transition-colors cursor-pointer">
                                                                TKDN
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>

                    {{-- Panel Form TKDN (jika dibuka) --}}
                    @if ($showTkdnForm)
                        @include('filament.planning-non-sp.partials.tkdn-form-card')
                    @endif

                    {{-- Kartu Teks PR SAP (Header Note + Item Text + 1-Klik Salin) --}}
                    <section class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Buku Spesifikasi Rev 2 &amp; Kamus Persyaratan</span>
                                <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Teks PR SAP (Siap Salin)</h3>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if ($prText['has_b3'])
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300">B3</span>
                                @endif
                                @if ($prText['has_k3'])
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300">Syarat K3 Angkut</span>
                                @endif
                            </div>
                        </div>

                        @foreach ($prText['warnings'] as $warn)
                            <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-300/60 dark:border-amber-500/30 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-200">
                                {{ $warn }}
                            </div>
                        @endforeach

                        <div x-data="{ copiedHead: false, copiedItem: false }" class="space-y-4">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-[#10141A] dark:text-white">Header Note</span>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard.writeText($refs.prHead.value); copiedHead = true; setTimeout(() => copiedHead = false, 2000)"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-white/10 hover:bg-[#F47920] hover:text-white transition-colors cursor-pointer"
                                        x-text="copiedHead ? 'Tersalin' : 'Salin Header Note'"
                                    ></button>
                                </div>
                                <textarea x-ref="prHead" readonly rows="10" class="w-full rounded-2xl border border-black/[0.08] dark:border-white/[0.1] bg-slate-50 dark:bg-slate-900/70 p-3.5 font-mono text-[11.5px] leading-relaxed text-[#10141A] dark:text-slate-100">{{ $prText['header_note'] }}</textarea>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-[#10141A] dark:text-white">Item Text</span>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard.writeText($refs.prItem.value); copiedItem = true; setTimeout(() => copiedItem = false, 2000)"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-white/10 hover:bg-[#F47920] hover:text-white transition-colors cursor-pointer"
                                        x-text="copiedItem ? 'Tersalin' : 'Salin Item Text'"
                                    ></button>
                                </div>
                                <textarea x-ref="prItem" readonly rows="16" class="w-full rounded-2xl border border-black/[0.08] dark:border-white/[0.1] bg-slate-50 dark:bg-slate-900/70 p-3.5 font-mono text-[11.5px] leading-relaxed text-[#10141A] dark:text-slate-100">{{ $prText['item_text'] }}</textarea>
                            </div>
                        </div>
                    </section>
                @elseif ($viewMode === 'pr' && $activePrDetail)
                    {{-- Mode Per PR --}}
                    <section class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs overflow-hidden">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB]">PR {{ $activePrDetail['pr_number'] }}</span>
                                <h2 class="text-xl font-extrabold text-[#10141A] dark:text-white mt-2">{{ $activePrDetail['title'] }}</h2>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    @foreach ($activePrDetail['codes'] as $c)
                                        <button type="button" wire:click="selectMaterial('{{ $c }}')" class="font-mono text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-white/10 hover:bg-[#F47920] hover:text-white cursor-pointer">
                                            {{ $c }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if (! empty($activePrDetail['spek_codes']))
                                    <button
                                        type="button"
                                        wire:click="downloadSpekPdf('{{ implode(',', $activePrDetail['spek_codes']) }}', 'SPEK_{{ $activePrDetail['pr_number'] }}')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold bg-[#0054A6] hover:bg-[#003f7d] text-white cursor-pointer"
                                    >
                                        Unduh SPEK Gabungan (PDF)
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4 pt-4 border-t border-black/[0.05] dark:border-white/[0.06] text-xs">
                            <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-3">
                                <span class="text-[10px] uppercase text-slate-400 font-semibold">Total Nilai OE</span>
                                <div class="text-base font-extrabold text-[#10141A] dark:text-white mt-0.5 tabular-nums">Rp {{ number_format($activePrDetail['total_oe'], 0, ',', '.') }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-3">
                                <span class="text-[10px] uppercase text-slate-400 font-semibold">Status Form TKDN</span>
                                <div class="text-sm font-bold mt-0.5 {{ $activePrDetail['requires_tkdn'] ? 'text-[#F47920]' : 'text-emerald-600' }}">
                                    {{ $activePrDetail['tkdn_forms']->isNotEmpty() ? $activePrDetail['tkdn_forms']->first()->form_number : ($activePrDetail['requires_tkdn'] ? 'Wajib (> Rp1 Miliar)' : 'Tidak Wajib') }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-white/[0.04] p-3">
                                <span class="text-[10px] uppercase text-slate-400 font-semibold">Surat Klarifikasi</span>
                                <div class="text-base font-extrabold text-[#10141A] dark:text-white mt-0.5 tabular-nums">{{ $activePrDetail['letters']->count() }} surat</div>
                            </div>
                        </div>
                    </section>

                    {{-- Form TKDN Section pada Mode Per PR --}}
                    @if ($activePrDetail['requires_tkdn'] || $activePrDetail['tkdn_forms']->isNotEmpty())
                        <section class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-[#10141A] dark:text-white">Form TKDN (Pengadaan &gt; Rp1 Miliar)</h3>
                                @if ($activePrDetail['tkdn_forms']->isEmpty() && $canDraft)
                                    <button type="button" wire:click="openTkdnPreview('{{ $activePrDetail['pr_number'] }}')" class="px-3.5 py-1.5 rounded-full bg-[#F47920] text-white text-xs font-bold cursor-pointer">
                                        Siapkan Form TKDN
                                    </button>
                                @endif
                            </div>

                            @foreach ($activePrDetail['tkdn_forms'] as $tf)
                                <div class="flex items-center justify-between gap-3 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-500/25 px-4 py-3 text-xs">
                                    <div>
                                        <span class="font-mono font-bold text-emerald-800 dark:text-emerald-300">{{ $tf->form_number }}</span>
                                        <span class="text-slate-600 dark:text-slate-300 ml-2">{{ $tf->procurement_name }}</span>
                                    </div>
                                    <button type="button" wire:click="downloadTkdnPdf({{ $tf->id }})" class="px-3 py-1.5 rounded-full bg-[#0054A6] text-white font-bold cursor-pointer">
                                        Unduh PDF TKDN
                                    </button>
                                </div>
                            @endforeach

                            @if ($showTkdnForm)
                                @include('filament.planning-non-sp.partials.tkdn-form-card')
                            @endif
                        </section>
                    @endif
                @else
                    <section class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-8 text-center">
                        <h3 class="text-base font-bold text-[#10141A] dark:text-white">Pilih Material atau PR di Panel Kiri</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Satu layar menampilkan stok, riwayat OE/HPS, Form TKDN, Teks PR SAP, PDF Spesifikasi resmi, dan riwayat surat klarifikasi.
                        </p>
                    </section>
                @endif
            </main>
        </div>
    </div>
</x-filament-panels::page>

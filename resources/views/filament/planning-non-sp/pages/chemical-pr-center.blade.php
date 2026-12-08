<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. PKT Bento Hero Header + Status Kurs Pajak Mingguan (Sinkron 1:1 dengan Receiving PKT) --}}
        <section class="pkt-bento-card pkt-glass-card overflow-hidden p-5 sm:p-6">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.08),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.09),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.20),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.16),transparent_50%)]"></div>
            <div class="pointer-events-none absolute -top-10 -right-10 w-44 h-44 select-none overflow-hidden">
                <img src="{{ asset('images/pattern/pkt-pattern-dark.png') }}" alt="" class="w-full h-full object-contain dark:hidden opacity-[0.06]" />
                <img src="{{ asset('images/pattern/pkt-pattern-white.png') }}" alt="" class="w-full h-full object-contain hidden dark:block opacity-[0.055]" />
            </div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                            Perencanaan Non-SP &amp; Jasa &bull; Bahan Kimia &amp; Methanol
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                            {{ $totalMaterialCount ?? 0 }} Material
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 tabular-nums">
                            {{ $totalPrCount ?? 0 }} PR Tercatat
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                        Pusat PR Bahan Kimia
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed max-w-2xl">
                        Pantau evaluasi stok terhadap ROP, hitung dan cetak PDF OE/HPS, terbitkan Form TKDN otomatis (&gt; Rp1 Miliar), salin Teks PR SAP, serta unduh PDF Buku Spesifikasi dalam satu layar.
                    </p>
                </div>

                {{-- Kartu Ringkas Kurs Pajak Mingguan Aktif --}}
                <div class="pkt-glass-inset px-4 py-3 w-full lg:w-auto lg:min-w-[300px] shrink-0">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                            <x-heroicon-o-currency-dollar class="w-3.5 h-3.5 text-[#F47920]" />
                            Kurs Pajak Mingguan Aktif
                        </span>
                        @if ($latestTaxRate)
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
                                {{ $latestTaxRate->period_start?->format('d/m') }} &ndash; {{ $latestTaxRate->period_end?->format('d/m/Y') }}
                            </span>
                        @endif
                    </div>

                    @if ($latestTaxRate)
                        <div class="grid grid-cols-4 gap-2 text-[11px] tabular-nums">
                            <div>
                                <span class="text-[10px] font-semibold text-slate-400 block">USD</span>
                                <strong class="text-[#10141A] dark:text-white">{{ number_format((float) $latestTaxRate->usd_rate, 0, ',', '.') }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-semibold text-slate-400 block">EUR</span>
                                <strong class="text-[#10141A] dark:text-white">{{ number_format((float) $latestTaxRate->eur_rate, 0, ',', '.') }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-semibold text-slate-400 block">JPY</span>
                                <strong class="text-[#10141A] dark:text-white">{{ number_format((float) $latestTaxRate->jpy_rate, 2, ',', '.') }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-semibold text-slate-400 block">SGD</span>
                                <strong class="text-[#10141A] dark:text-white">{{ number_format((float) $latestTaxRate->sgd_rate, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    @else
                        <p class="text-[11px] text-amber-700 dark:text-amber-300 font-medium">
                            Belum diatur. Klik <strong>Atur Kurs Pajak Mingguan</strong> di pojok kanan atas agar Header Note Teks PR SAP terisi otomatis.
                        </p>
                    @endif
                </div>
            </div>
        </section>

        {{-- 2. 5 Kartu Status Stok Interaktif (PKT Liquid Glass Bento Cards — Klik untuk Saring) --}}
        @php
            $statusCards = [
                [
                    'key' => 'urgent',
                    'label' => 'Segera Buat PR',
                    'sub' => 'Stok kritis / melewati jadwal',
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'iconBg' => 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300',
                    'dot' => 'bg-[#CE6969]',
                    'text' => 'text-[#CE6969] dark:text-rose-400',
                ],
                [
                    'key' => 'soon',
                    'label' => 'Siapkan PR (≤ 30 Hr)',
                    'sub' => 'Mendekati jadwal terbit PR',
                    'icon' => 'heroicon-o-clock',
                    'iconBg' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                    'dot' => 'bg-amber-500',
                    'text' => 'text-amber-600 dark:text-amber-400',
                ],
                [
                    'key' => 'pr',
                    'label' => 'Sudah Ada PR / PO',
                    'sub' => 'Sedang dalam proses pengadaan',
                    'icon' => 'heroicon-o-clipboard-document-check',
                    'iconBg' => 'bg-[#0054A6]/12 text-[#0054A6] dark:bg-[#83A2DB]/15 dark:text-[#93C5FD]',
                    'dot' => 'bg-[#0054A6]',
                    'text' => 'text-[#0054A6] dark:text-[#83A2DB]',
                ],
                [
                    'key' => 'ok',
                    'label' => 'Stok Aman',
                    'sub' => 'Kecukupan di atas ROP',
                    'icon' => 'heroicon-o-check-badge',
                    'iconBg' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                    'dot' => 'bg-emerald-500',
                    'text' => 'text-emerald-600 dark:text-emerald-400',
                ],
                [
                    'key' => 'cek',
                    'label' => 'Cek Manual',
                    'sub' => 'Data pemakaian belum lengkap',
                    'icon' => 'heroicon-o-magnifying-glass-circle',
                    'iconBg' => 'bg-slate-200/80 dark:bg-white/10 text-slate-600 dark:text-slate-300',
                    'dot' => 'bg-slate-400',
                    'text' => 'text-slate-600 dark:text-slate-300',
                ],
            ];
        @endphp

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
            @foreach ($statusCards as $card)
                @php $activeSt = $statusFilter === $card['key']; @endphp
                <button
                    type="button"
                    wire:click="toggleStatusFilter('{{ $card['key'] }}')"
                    class="pkt-bento-card pkt-glass-card pkt-glass-card-interactive text-left p-4 cursor-pointer {{ $activeSt ? '!border-[#F47920] ring-2 ring-[#F47920]/25' : '' }}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="w-8 h-8 rounded-xl inline-flex items-center justify-center shrink-0 {{ $card['iconBg'] }}">
                            <x-filament::icon :icon="$card['icon']" class="w-4 h-4" />
                        </span>
                        @if ($activeSt)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920] text-white">Aktif</span>
                        @else
                            <span class="w-2 h-2 rounded-full {{ $card['dot'] }} shrink-0"></span>
                        @endif
                    </div>

                    <div class="mt-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">
                            {{ $card['label'] }}
                        </div>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="text-2xl font-extrabold tabular-nums {{ $card['text'] }}">
                                {{ $statusCounts[$card['key']] ?? 0 }}
                            </span>
                            <span class="text-xs font-medium text-slate-400">material</span>
                        </div>
                        <div class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-1 truncate">
                            {{ $card['sub'] }}
                        </div>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- 3. Layout 2 Kolom Terpadu: Kiri Sticky Daftar Material/PR, Kanan Detail & Formulir --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Panel Kiri (4 kolom, sticky di desktop) --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-24 pkt-bento-card pkt-glass-card overflow-hidden flex flex-col max-h-[80vh]">
                <div class="p-4 border-b border-black/[0.06] dark:border-white/[0.08] space-y-3 bg-white/40 dark:bg-white/[0.02]">
                    {{-- Apple Segmented Mode Switch: Per Material / Per PR --}}
                    <div class="pkt-segmented grid grid-cols-2 w-full">
                        <button
                            type="button"
                            wire:click="setMode('mat')"
                            class="py-2 rounded-[0.7rem] text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 {{ $viewMode === 'mat' ? 'bg-gradient-to-br from-[#FF8A34] to-[#F47920] text-white shadow-sm shadow-[#F47920]/30' : 'text-slate-600 dark:text-slate-300 hover:text-[#10141A] dark:hover:text-white' }}"
                        >
                            <x-heroicon-o-beaker class="w-3.5 h-3.5" />
                            <span>Per Material ({{ count($filteredMaterials) }})</span>
                        </button>
                        <button
                            type="button"
                            wire:click="setMode('pr')"
                            class="py-2 rounded-[0.7rem] text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 {{ $viewMode === 'pr' ? 'bg-gradient-to-br from-[#FF8A34] to-[#F47920] text-white shadow-sm shadow-[#F47920]/30' : 'text-slate-600 dark:text-slate-300 hover:text-[#10141A] dark:hover:text-white' }}"
                        >
                            <x-heroicon-o-document-text class="w-3.5 h-3.5" />
                            <span>Per PR ({{ count($filteredPrs) }})</span>
                        </button>
                    </div>

                    {{-- Frosted Search Input --}}
                    <div class="pkt-glass-input-wrap">
                        <span class="pl-3 text-slate-400 flex items-center">
                            <x-heroicon-o-magnifying-glass class="w-4 h-4" />
                        </span>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Cari kode SAP, nama kimia, atau No PR..."
                            class="pkt-glass-input !text-xs"
                        />
                        @if ($search !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="pr-2.5 text-slate-400 hover:text-[#F47920] cursor-pointer"
                                title="Bersihkan pencarian"
                            >
                                <x-heroicon-m-x-mark class="w-4 h-4" />
                            </button>
                        @endif
                    </div>

                    {{-- Filter Chips + Indikator Filter Status Aktif --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach (['all' => 'Semua', 'oe' => 'Ada OE', 'nopo' => 'Belum PO', 'surat' => 'Ada Surat'] as $ck => $cl)
                            <button
                                type="button"
                                wire:click="setFilterChip('{{ $ck }}')"
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer {{ $filterChip === $ck ? 'bg-[#0054A6] text-white border-[#0054A6] shadow-xs' : 'bg-white/70 dark:bg-white/[0.04] text-slate-600 dark:text-slate-300 border-black/[0.08] dark:border-white/[0.1] hover:border-[#F47920] hover:text-[#F47920]' }}"
                            >
                                {{ $cl }}
                            </button>
                        @endforeach

                        @if ($statusFilter !== 'all')
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'all')"
                                class="ml-auto inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-[#F47920]/15 text-[#F47920] border border-[#F47920]/30 hover:bg-[#F47920] hover:text-white transition-colors cursor-pointer"
                            >
                                Reset Status
                                <x-heroicon-m-x-mark class="w-3 h-3" />
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Daftar Scrollable --}}
                <div class="pkt-thin-scroll overflow-y-auto divide-y divide-black/[0.05] dark:divide-white/[0.06] flex-1">
                    @if ($viewMode === 'mat')
                        @forelse ($filteredMaterials as $row)
                            @php $isSel = $selectedMaterialCode === $row['code']; @endphp
                            <button
                                type="button"
                                wire:click="selectMaterial('{{ $row['code'] }}')"
                                class="w-full text-left px-4 py-3.5 transition-all cursor-pointer relative {{ $isSel ? 'bg-[#F47920]/10 dark:bg-[#F47920]/15' : 'hover:bg-white/60 dark:hover:bg-white/[0.04]' }}"
                            >
                                @if ($isSel)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#F47920]"></span>
                                @endif
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs font-bold text-[#10141A] dark:text-white leading-snug {{ $isSel ? 'text-[#F47920] dark:text-orange-300' : '' }}">
                                        {{ $row['name'] }}
                                    </span>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @if ($row['oe_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB]">
                                                {{ $row['oe_count'] }} OE
                                            </span>
                                        @endif
                                        @if ($row['pr_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#F47920]/15 text-[#F47920] dark:text-orange-300">
                                                {{ $row['pr_count'] }} PR
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <span class="font-mono text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                        {{ $row['code'] }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ match ($row['status']['key']) { 'urgent' => 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300', 'soon' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'pr' => 'bg-[#0054A6]/15 text-[#0054A6] dark:text-sky-300', 'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', default => 'bg-slate-200/70 dark:bg-white/10 text-slate-600 dark:text-slate-300' } }}">
                                        {{ $row['status']['label'] }}
                                    </span>
                                </div>
                            </button>
                        @empty
                            <div class="p-8 text-center space-y-2">
                                <x-heroicon-o-beaker class="w-8 h-8 text-slate-300 dark:text-slate-600 mx-auto" />
                                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Tidak ada material bahan kimia yang sesuai filter.
                                </p>
                            </div>
                        @endforelse
                    @else
                        @forelse ($filteredPrs as $row)
                            @php $isSel = $selectedPrNumber === $row['pr_number']; @endphp
                            <button
                                type="button"
                                wire:click="selectPr('{{ $row['pr_number'] }}')"
                                class="w-full text-left px-4 py-3.5 transition-all cursor-pointer relative {{ $isSel ? 'bg-[#F47920]/10 dark:bg-[#F47920]/15' : 'hover:bg-white/60 dark:hover:bg-white/[0.04]' }}"
                            >
                                @if ($isSel)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#F47920]"></span>
                                @endif
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-extrabold text-[#0054A6] dark:text-[#83A2DB]">
                                        PR {{ $row['pr_number'] }}
                                    </span>
                                    <div class="flex items-center gap-1">
                                        @if ($row['has_oe'])
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB]">OE</span>
                                        @endif
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold {{ $row['has_po'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                            {{ $row['has_po'] ? 'PO' : 'PR' }}
                                        </span>
                                        @if ($row['has_letters'])
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#F47920]/15 text-[#F47920]">Surat</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-1 text-xs font-semibold text-[#10141A] dark:text-white truncate">
                                    {{ $row['title'] }}
                                </div>
                                @if ($row['total_oe'] > 0)
                                    <div class="mt-1 text-[11px] font-bold text-slate-500 dark:text-slate-400 tabular-nums">
                                        Rp {{ number_format($row['total_oe'], 0, ',', '.') }}
                                    </div>
                                @endif
                            </button>
                        @empty
                            <div class="p-8 text-center space-y-2">
                                <x-heroicon-o-document-text class="w-8 h-8 text-slate-300 dark:text-slate-600 mx-auto" />
                                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Belum ada PR Bahan Kimia tercatat. Buat OE atau PR baru dari tab Per Material.
                                </p>
                            </div>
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
                        $boohVal = $mat->booh();
                        $ropVal = (float) $mat->rop;
                        $stockPct = $ropVal > 0 ? min(100, max(0, (int) round(($boohVal / $ropVal) * 100))) : 100;
                    @endphp

                    {{-- A. Hero Card Material --}}
                    <section class="pkt-bento-card pkt-glass-card p-5 sm:p-6 overflow-hidden">
                        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.06),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)]"></div>
                        <div class="relative z-10 flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB] border border-[#0054A6]/20">
                                        SAP {{ $mat->material_code }}
                                    </span>
                                    @if ($mat->spec_reference)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100/90 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                                            <x-heroicon-o-book-open class="w-3 h-3" />
                                            {{ $mat->spec_reference }}
                                        </span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ match ($activeMaterialDetail['status']['key']) { 'urgent' => 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300', 'soon' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'pr' => 'bg-[#0054A6]/15 text-[#0054A6] dark:text-sky-300', 'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', default => 'bg-slate-200/70 dark:bg-white/10 text-slate-600 dark:text-slate-300' } }}">
                                        {{ $activeMaterialDetail['status']['label'] }}
                                    </span>
                                </div>
                                <h2 class="text-xl sm:text-2xl font-extrabold text-[#10141A] dark:text-white mt-2 leading-tight">
                                    {{ $mat->name }}
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    {{ $activeMaterialDetail['status']['reason'] }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($activeMaterialDetail['has_spek'])
                                    <button
                                        type="button"
                                        wire:click="downloadSpekPdf('{{ $mat->material_code }}', 'SPEK_{{ $mat->material_code }}')"
                                        class="pkt-btn-blue"
                                    >
                                        <x-heroicon-o-document-arrow-down class="w-4 h-4" />
                                        Unduh SPEK (PDF)
                                    </button>
                                @endif
                                @if ($canDraft)
                                    <button
                                        type="button"
                                        wire:click="openNewOeForm('{{ $mat->material_code }}')"
                                        class="pkt-btn-primary"
                                    >
                                        <x-heroicon-o-calculator class="w-4 h-4" />
                                        Buat OE Baru
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Bar Visual Rasio BOOH terhadap ROP --}}
                        @if ($ropVal > 0)
                            <div class="relative z-10 mt-4 pt-4 border-t border-black/[0.05] dark:border-white/[0.07]">
                                <div class="flex items-center justify-between text-[11px] mb-1.5">
                                    <span class="font-semibold text-slate-500 dark:text-slate-400">
                                        Kecukupan BOOH terhadap ROP ({{ number_format($boohVal, 0, ',', '.') }} / {{ number_format($ropVal, 0, ',', '.') }} {{ $mat->uom }})
                                    </span>
                                    <span class="font-extrabold tabular-nums {{ $stockPct < 100 ? 'text-[#CE6969]' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ $stockPct }}%
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200/75 dark:bg-white/[0.08] overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-300 {{ $stockPct < 70 ? 'bg-[#CE6969]' : ($stockPct < 100 ? 'bg-amber-500' : 'bg-gradient-to-r from-[#0054A6] to-emerald-500') }}"
                                        style="width: {{ $stockPct }}%"
                                    ></div>
                                </div>
                            </div>
                        @endif

                        {{-- Grid Fakta Stok 2 Kelompok (12 Indikator) --}}
                        <div class="relative z-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 mt-4 pt-4 border-t border-black/[0.05] dark:border-white/[0.07]">
                            @php
                                $facts = [
                                    ['BOH (Gudang)', number_format((float) $mat->boh, 0, ',', '.').' '.$mat->uom, 'text-[#10141A] dark:text-white'],
                                    ['BOH + BOO', number_format($boohVal, 0, ',', '.').' '.$mat->uom, 'text-[#0054A6] dark:text-[#83A2DB]'],
                                    ['In QC', number_format((float) $mat->qc_qty, 0, ',', '.'), 'text-[#10141A] dark:text-white'],
                                    ['Pakai / Bln', number_format((float) $mat->monthly_usage, 0, ',', '.'), 'text-[#10141A] dark:text-white'],
                                    ['Batas ROP', number_format($ropVal, 0, ',', '.'), 'text-[#F47920]'],
                                    ['Max Stock', $mat->max_stock !== null ? number_format((float) $mat->max_stock, 0, ',', '.') : '–', 'text-[#10141A] dark:text-white'],
                                    ['Sisa Stok', $mat->monthsOfCoverageBoh() !== null ? $mat->monthsOfCoverageBoh().' bln' : '–', 'text-[#10141A] dark:text-white'],
                                    ['Habis (BOH)', $mat->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '–', 'text-[#10141A] dark:text-white'],
                                    ['Habis (BOOH)', $mat->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '–', 'text-emerald-700 dark:text-emerald-400'],
                                    ['Delivery Time', $mat->delivery_time_days ? $mat->delivery_time_days.' hari' : '–', 'text-[#10141A] dark:text-white'],
                                    ['Total Lead Time', $mat->total_lead_time_days ? $mat->total_lead_time_days.' hari' : '–', 'text-[#10141A] dark:text-white'],
                                    ['Rencana PR', $mat->planned_pr_date?->translatedFormat('d M Y') ?? '–', 'text-[#0054A6] dark:text-[#83A2DB]'],
                                ];
                            @endphp
                            @foreach ($facts as [$fl, $fv, $fc])
                                <div class="pkt-glass-inset p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 truncate">{{ $fl }}</div>
                                    <div class="text-xs font-extrabold mt-1 tabular-nums truncate {{ $fc }}">{{ $fv }}</div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- B. Form Kalkulator OE Baru (Liquid Glass Form Card — Non-Methanol & Methanol) --}}
                    @if ($showOeForm)
                        <section class="pkt-bento-card pkt-glass-card !border-[#F47920]/45 p-5 sm:p-6 space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-black/[0.06] dark:border-white/[0.08]">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#FF8A34] to-[#F47920] text-white flex items-center justify-center shadow-sm shadow-[#F47920]/30 shrink-0">
                                        <x-heroicon-o-calculator class="w-5 h-5" />
                                    </span>
                                    <div>
                                        <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">
                                            {{ $oeKind === 'methanol' ? 'Formula Methanol · Methanex' : 'Formula Non-Methanol · Present Value CIF' }}
                                        </span>
                                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                                            Kalkulator Owner Estimate (OE) Baru
                                        </h3>
                                    </div>
                                </div>

                                <button type="button" wire:click="$set('showOeForm', false)" class="pkt-btn-glass !py-1.5 !px-3">
                                    <x-heroicon-m-x-mark class="w-4 h-4" />
                                    Tutup
                                </button>
                            </div>

                            @if ($oeKind === 'non_methanol')
                                {{-- Kelompok 1: Identitas PR & Kuantitas --}}
                                <div class="space-y-3">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                                        1. Identitas Pengadaan &amp; Referensi PO Terakhir
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                                        <div>
                                            <label class="pkt-glass-label">No. PR SAP <span class="font-normal text-slate-400">(opsional)</span></label>
                                            <div class="pkt-glass-input-wrap">
                                                <span class="pkt-glass-affix">PR</span>
                                                <input type="text" wire:model.live="oeForm.pr_number" placeholder="Kosong = Draft" maxlength="10" class="pkt-glass-input font-mono" />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Qty Order <span class="text-[#CE6969]">*</span></label>
                                            <div class="pkt-glass-input-wrap">
                                                <input type="number" step="any" wire:model.live="oeForm.quantity" placeholder="0" class="pkt-glass-input tabular-nums" />
                                                <span class="pkt-glass-affix pkt-glass-affix-end">{{ $oeForm['uom'] ?? 'Kg' }}</span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Last PO / Referensi</label>
                                            <div class="pkt-glass-input-wrap">
                                                <input type="text" wire:model.live="oeForm.last_po_no" placeholder="53000xxxxx" class="pkt-glass-input font-mono" />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Last PO Price <span class="text-[#CE6969]">*</span></label>
                                            <div class="pkt-glass-input-wrap">
                                                <span class="pkt-glass-affix">Rp</span>
                                                <input type="number" step="any" wire:model.live="oeForm.last_po_price_idr" placeholder="0" class="pkt-glass-input tabular-nums" />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kelompok 2: Jadwal & Parameter Eskalasi CIF --}}
                                <div class="space-y-3">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                                        2. Tanggal Referensi, CIF &amp; Override Final
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                                        <div>
                                            <label class="pkt-glass-label">Tanggal PO Terakhir</label>
                                            <div class="pkt-glass-input-wrap">
                                                <input type="date" wire:model.live="oeForm.last_po_date" class="pkt-glass-input" />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Tanggal Estimasi</label>
                                            <div class="pkt-glass-input-wrap">
                                                <input type="date" wire:model.live="oeForm.estimation_date" class="pkt-glass-input" />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Target ETA <span class="font-normal text-slate-400">(N)</span></label>
                                            <div class="pkt-glass-input-wrap">
                                                <input type="date" wire:model.live="oeForm.eta_date" class="pkt-glass-input" />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Faktor CIF</label>
                                            <div class="pkt-glass-input-wrap">
                                                <input type="text" wire:model.live="oeForm.cif_percent" placeholder="3,17" class="pkt-glass-input tabular-nums" />
                                                <span class="pkt-glass-affix pkt-glass-affix-end">%</span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="pkt-glass-label">Override OE/Unit</label>
                                            <div class="pkt-glass-input-wrap">
                                                <span class="pkt-glass-affix">Rp</span>
                                                <input type="number" step="any" wire:model.live="oeForm.final_unit_price_idr" placeholder="Otomatis" class="pkt-glass-input tabular-nums" />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Pratinjau Perhitungan Live Non-Methanol --}}
                                @if ($oePreview)
                                    <div class="pkt-glass-inset p-4 space-y-3 border border-[#0054A6]/15 dark:border-[#83A2DB]/20">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                                                Pratinjau Hasil Kalkulasi Present Value CIF
                                            </span>
                                            @if ($oePreview['requires_tkdn'])
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F47920]/15 text-[#F47920] border border-[#F47920]/30">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                                    Wajib Form TKDN (&gt; Rp1 Miliar)
                                                </span>
                                            @endif
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">N (Tahun)</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white mt-0.5 block">
                                                    {{ $oePreview['n_years'] !== null ? number_format($oePreview['n_years'], 3, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Faktor PV</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white mt-0.5 block">
                                                    {{ $oePreview['pv_factor'] !== null ? number_format($oePreview['pv_factor'], 4, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">PV &times; Last PO</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white mt-0.5 block">
                                                    {{ $oePreview['calculated_unit_price_idr'] !== null ? 'Rp '.number_format($oePreview['calculated_unit_price_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Bulat Rp100</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#0054A6] dark:text-[#83A2DB] mt-0.5 block">
                                                    {{ $oePreview['suggested_rounded_idr'] !== null ? 'Rp '.number_format($oePreview['suggested_rounded_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-[#F47920]/10 dark:bg-[#F47920]/15 border border-[#F47920]/25 p-3">
                                                <span class="text-[10px] font-bold uppercase text-[#F47920] block">OE/Unit Final</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#F47920] mt-0.5 block">
                                                    {{ $oePreview['final_unit_price_idr'] !== null ? 'Rp '.number_format($oePreview['final_unit_price_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-[#0054A6]/10 dark:bg-[#0054A6]/20 border border-[#0054A6]/20 p-3">
                                                <span class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-[#83A2DB] block">Total OE</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#0054A6] dark:text-white mt-0.5 block">
                                                    {{ $oePreview['total_oe_idr'] !== null ? 'Rp '.number_format($oePreview['total_oe_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                {{-- Formula Methanol (Methanex) --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                                    <div>
                                        <label class="pkt-glass-label">No. PR SAP <span class="font-normal text-slate-400">(opsional)</span></label>
                                        <div class="pkt-glass-input-wrap">
                                            <span class="pkt-glass-affix">PR</span>
                                            <input type="text" wire:model.live="oeForm.pr_number" placeholder="Kosong = Draft" maxlength="10" class="pkt-glass-input font-mono" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Qty Order <span class="text-[#CE6969]">*</span></label>
                                        <div class="pkt-glass-input-wrap">
                                            <input type="number" step="any" wire:model.live="oeForm.quantity" placeholder="0" class="pkt-glass-input tabular-nums" />
                                            <span class="pkt-glass-affix pkt-glass-affix-end">Kg</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Periode Referensi Methanex</label>
                                        <div class="pkt-glass-input-wrap">
                                            <input type="text" wire:model.live="oeForm.methanex_period" placeholder="Desember 2026" class="pkt-glass-input" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Methanex Price <span class="text-[#CE6969]">*</span></label>
                                        <div class="pkt-glass-input-wrap">
                                            <input type="number" step="any" wire:model.live="oeForm.methanex_price_usd" placeholder="0" class="pkt-glass-input tabular-nums" />
                                            <span class="pkt-glass-affix pkt-glass-affix-end">USD/MT</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Margin</label>
                                        <div class="pkt-glass-input-wrap">
                                            <input type="number" step="any" wire:model.live="oeForm.margin_usd" placeholder="15" class="pkt-glass-input tabular-nums" />
                                            <span class="pkt-glass-affix pkt-glass-affix-end">USD/MT</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Hedging</label>
                                        <div class="pkt-glass-input-wrap">
                                            <input type="number" step="any" wire:model.live="oeForm.hedging_usd" placeholder="5" class="pkt-glass-input tabular-nums" />
                                            <span class="pkt-glass-affix pkt-glass-affix-end">USD/MT</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Kurs USD-IDR <span class="text-[#CE6969]">*</span></label>
                                        <div class="pkt-glass-input-wrap">
                                            <span class="pkt-glass-affix">Rp</span>
                                            <input type="number" step="any" wire:model.live="oeForm.usd_idr_rate" placeholder="16000" class="pkt-glass-input tabular-nums" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Tanggal Estimasi</label>
                                        <div class="pkt-glass-input-wrap">
                                            <input type="date" wire:model.live="oeForm.estimation_date" class="pkt-glass-input" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="pkt-glass-label">Override OE/Kg Final</label>
                                        <div class="pkt-glass-input-wrap">
                                            <span class="pkt-glass-affix">Rp</span>
                                            <input type="number" step="any" wire:model.live="oeForm.final_unit_price_idr" placeholder="Otomatis" class="pkt-glass-input tabular-nums" />
                                        </div>
                                    </div>
                                </div>

                                {{-- Pratinjau Perhitungan Live Methanol --}}
                                @if ($oeMethanolPreview)
                                    <div class="pkt-glass-inset p-4 space-y-3 border border-[#0054A6]/15 dark:border-[#83A2DB]/20">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                                                Pratinjau Hasil Kalkulasi Methanol (Methanex)
                                            </span>
                                            @if ($oeMethanolPreview['requires_tkdn'])
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F47920]/15 text-[#F47920] border border-[#F47920]/30">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                                    Wajib Form TKDN (&gt; Rp1 Miliar)
                                                </span>
                                            @endif
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Total USD/MT</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white mt-0.5 block">
                                                    {{ $oeMethanolPreview['total_usd'] !== null ? '$ '.number_format($oeMethanolPreview['total_usd'], 2, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">OE / MT</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white mt-0.5 block">
                                                    {{ $oeMethanolPreview['oe_per_mt_idr'] !== null ? 'Rp '.number_format($oeMethanolPreview['oe_per_mt_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">OE / Kg</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white mt-0.5 block">
                                                    {{ $oeMethanolPreview['oe_per_kg_idr'] !== null ? 'Rp '.number_format($oeMethanolPreview['oe_per_kg_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-white/80 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] p-3">
                                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Bulat Rp100</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#0054A6] dark:text-[#83A2DB] mt-0.5 block">
                                                    {{ $oeMethanolPreview['suggested_rounded_idr'] !== null ? 'Rp '.number_format($oeMethanolPreview['suggested_rounded_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-[#F47920]/10 dark:bg-[#F47920]/15 border border-[#F47920]/25 p-3">
                                                <span class="text-[10px] font-bold uppercase text-[#F47920] block">OE/Kg Final</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#F47920] mt-0.5 block">
                                                    {{ $oeMethanolPreview['final_unit_price_idr'] !== null ? 'Rp '.number_format($oeMethanolPreview['final_unit_price_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                            <div class="rounded-xl bg-[#0054A6]/10 dark:bg-[#0054A6]/20 border border-[#0054A6]/20 p-3">
                                                <span class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-[#83A2DB] block">Total OE</span>
                                                <strong class="text-sm font-extrabold tabular-nums text-[#0054A6] dark:text-white mt-0.5 block">
                                                    {{ $oeMethanolPreview['total_oe_idr'] !== null ? 'Rp '.number_format($oeMethanolPreview['total_oe_idr'], 0, ',', '.') : '–' }}
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endif

                            {{-- Catatan Opsional & Footer Aksi --}}
                            <div>
                                <label class="pkt-glass-label">Catatan / Keterangan OE <span class="font-normal text-slate-400">(opsional)</span></label>
                                <div class="pkt-glass-input-wrap">
                                    <input type="text" wire:model.live="oeForm.notes" placeholder="Catatan sumber harga, penyesuaian pasar, atau referensi memo..." class="pkt-glass-input" />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-black/[0.06] dark:border-white/[0.08]">
                                <button type="button" wire:click="$set('showOeForm', false)" class="pkt-btn-glass">
                                    Batal
                                </button>
                                <button type="button" wire:click="saveOe" class="pkt-btn-primary">
                                    <x-heroicon-o-check-circle class="w-4 h-4" />
                                    Simpan OE ke Rekap
                                </button>
                            </div>
                        </section>
                    @endif

                    {{-- C. Kartu Riwayat OE & Draft OE --}}
                    <section class="pkt-bento-card pkt-glass-card overflow-hidden">
                        <div class="px-5 sm:px-6 pt-5 pb-4 flex flex-wrap items-center justify-between gap-2 border-b border-black/[0.05] dark:border-white/[0.07]">
                            <div>
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Rekap Internal</span>
                                <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Riwayat OE / HPS</h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100/90 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300 tabular-nums">
                                {{ $activeMaterialDetail['oes']->count() }} rekaman
                            </span>
                        </div>

                        @if ($activeMaterialDetail['oes']->isEmpty())
                            <div class="p-6 text-center space-y-2">
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada riwayat OE untuk material ini. Klik <strong>Buat OE Baru</strong> di atas untuk menghitung dan mencetak PDF OE resmi.
                                </p>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-100/60 dark:bg-white/[0.03] text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-black/[0.06] dark:border-white/[0.08]">
                                        <tr>
                                            <th class="px-5 py-3 font-bold">No. PR / Draft</th>
                                            <th class="px-3 py-3 font-bold">Tgl Est.</th>
                                            <th class="px-3 py-3 font-bold">Metode</th>
                                            <th class="px-3 py-3 font-bold text-right">Qty</th>
                                            <th class="px-3 py-3 font-bold text-right">OE / Unit</th>
                                            <th class="px-3 py-3 font-bold text-right">Total OE</th>
                                            <th class="px-5 py-3 font-bold text-right">Dokumen</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                                        @foreach ($activeMaterialDetail['oes'] as $oe)
                                            <tr class="hover:bg-white/50 dark:hover:bg-white/[0.025] transition-colors">
                                                <td class="px-5 py-3 font-mono font-bold align-middle">
                                                    @if ($oe->is_draft)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px]">
                                                            {{ $oe->pr_number }}
                                                        </span>
                                                        @if ($canDraft)
                                                            <div class="mt-2 flex items-center gap-1.5">
                                                                <div class="pkt-glass-input-wrap w-32">
                                                                    <input
                                                                        type="text"
                                                                        wire:model.defer="draftPrInputs.{{ $oe->id }}"
                                                                        placeholder="24000xxxxx"
                                                                        maxlength="10"
                                                                        class="pkt-glass-input !py-1 !px-2 !text-[11px] font-mono"
                                                                    />
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    wire:click="assignDraftPr({{ $oe->id }})"
                                                                    class="pkt-btn-blue !py-1 !px-2.5 !text-[10.5px] !rounded-lg"
                                                                >
                                                                    Isi PR
                                                                </button>
                                                            </div>
                                                        @endif
                                                    @else
                                                        <button
                                                            type="button"
                                                            wire:click="selectPr('{{ $oe->pr_number }}')"
                                                            class="text-[#0054A6] dark:text-[#83A2DB] hover:text-[#F47920] hover:underline cursor-pointer"
                                                        >
                                                            {{ $oe->pr_number }}
                                                        </button>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-3 text-slate-600 dark:text-slate-300 tabular-nums align-middle">
                                                    {{ $oe->estimation_date?->format('d/m/Y') ?? '–' }}
                                                </td>
                                                <td class="px-3 py-3 align-middle">
                                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                                                        {{ $oe->method }}
                                                    </span>
                                                </td>
                                                <td class="px-3 py-3 text-right tabular-nums text-slate-700 dark:text-slate-200 align-middle">
                                                    {{ number_format((float) $oe->quantity, 0, ',', '.') }}
                                                </td>
                                                <td class="px-3 py-3 text-right font-bold tabular-nums text-[#10141A] dark:text-white align-middle">
                                                    Rp {{ number_format((float) $oe->final_unit_price_idr, 0, ',', '.') }}
                                                </td>
                                                <td class="px-3 py-3 text-right font-extrabold tabular-nums text-[#0054A6] dark:text-[#83A2DB] align-middle">
                                                    Rp {{ number_format((float) $oe->total_oe_idr, 0, ',', '.') }}
                                                </td>
                                                <td class="px-5 py-3 text-right align-middle">
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            wire:click="downloadOePdf('{{ $oe->pr_number }}', '{{ $oe->kind }}')"
                                                            class="pkt-btn-glass !py-1.5 !px-2.5 !text-[11px]"
                                                        >
                                                            <x-heroicon-o-document-arrow-down class="w-3.5 h-3.5" />
                                                            PDF OE
                                                        </button>
                                                        @if (! $oe->is_draft && (float) $oe->total_oe_idr > 1000000000 && $canDraft)
                                                            <button
                                                                type="button"
                                                                wire:click="openTkdnPreview('{{ $oe->pr_number }}')"
                                                                class="pkt-btn-primary !py-1.5 !px-2.5 !text-[11px]"
                                                            >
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

                    {{-- D. Panel Form TKDN (muncul saat dibuka) --}}
                    @if ($showTkdnForm)
                        @include('filament.planning-non-sp.partials.tkdn-form-card')
                    @endif

                    {{-- E. Form TKDN Terbit & Surat Klarifikasi Terkait Material (bila ada) --}}
                    @if ($activeMaterialDetail['tkdn_forms']->isNotEmpty() || $activeMaterialDetail['letters']->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            @if ($activeMaterialDetail['tkdn_forms']->isNotEmpty())
                                <section class="pkt-bento-card pkt-glass-card p-5 space-y-3">
                                    <div>
                                        <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-emerald-600 dark:text-emerald-400 block">Dokumen TKDN</span>
                                        <h3 class="text-sm font-bold text-[#10141A] dark:text-white">Form TKDN Terbit</h3>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach ($activeMaterialDetail['tkdn_forms'] as $tf)
                                            <div class="pkt-glass-inset px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                                                <div class="min-w-0">
                                                    <span class="font-mono font-bold text-[#0054A6] dark:text-[#83A2DB] block truncate">{{ $tf->form_number }}</span>
                                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">PR {{ $tf->pr_number }} &middot; {{ $tf->procurement_name }}</span>
                                                </div>
                                                <button type="button" wire:click="downloadTkdnPdf({{ $tf->id }})" class="pkt-btn-blue !py-1.5 !px-2.5 !text-[11px] shrink-0">
                                                    PDF
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            @if ($activeMaterialDetail['letters']->isNotEmpty())
                                <section class="pkt-bento-card pkt-glass-card p-5 space-y-3">
                                    <div>
                                        <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Korespondensi</span>
                                        <h3 class="text-sm font-bold text-[#10141A] dark:text-white">Riwayat Surat Klarifikasi</h3>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach ($activeMaterialDetail['letters'] as $ltr)
                                            <div class="pkt-glass-inset px-3.5 py-2.5 text-xs">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-bold text-[#10141A] dark:text-white truncate">{{ $ltr->sender }} &rarr; {{ $ltr->recipient }}</span>
                                                    <span class="font-mono text-[10.5px] text-[#0054A6] dark:text-[#83A2DB] shrink-0">{{ $ltr->letter_date?->format('d/m/Y') ?? '–' }}</span>
                                                </div>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2">{{ $ltr->subject }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endif
                        </div>
                    @endif

                    {{-- F. Kartu Teks PR SAP (Header Note + Item Text + Tab Switch & 1-Klik Salin) --}}
                    <section
                        x-data="{ activeTab: 'both', copiedHead: false, copiedItem: false }"
                        class="pkt-bento-card pkt-glass-card p-5 sm:p-6 space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">
                                    Buku Spesifikasi Rev 2 &amp; Kamus Persyaratan
                                </span>
                                <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">
                                    Teks PR SAP (Siap Salin)
                                </h3>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($prText['has_b3'])
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300 border border-[#CE6969]/25">
                                        Bahan B3
                                    </span>
                                @endif
                                @if ($prText['has_k3'])
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                        Syarat K3 Angkut
                                    </span>
                                @endif

                                <div class="pkt-segmented text-[11px] font-bold">
                                    <button type="button" @click="activeTab = 'both'" :class="activeTab === 'both' ? 'bg-white dark:bg-slate-800 text-[#10141A] dark:text-white shadow-xs' : 'text-slate-500 dark:text-slate-400'" class="px-2.5 py-1 rounded-lg transition-all cursor-pointer">
                                        Semua
                                    </button>
                                    <button type="button" @click="activeTab = 'head'" :class="activeTab === 'head' ? 'bg-white dark:bg-slate-800 text-[#10141A] dark:text-white shadow-xs' : 'text-slate-500 dark:text-slate-400'" class="px-2.5 py-1 rounded-lg transition-all cursor-pointer">
                                        Header
                                    </button>
                                    <button type="button" @click="activeTab = 'item'" :class="activeTab === 'item' ? 'bg-white dark:bg-slate-800 text-[#10141A] dark:text-white shadow-xs' : 'text-slate-500 dark:text-slate-400'" class="px-2.5 py-1 rounded-lg transition-all cursor-pointer">
                                        Item Text
                                    </button>
                                </div>
                            </div>
                        </div>

                        @foreach ($prText['warnings'] as $warn)
                            <div class="rounded-2xl bg-amber-500/10 border border-amber-500/30 px-4 py-3 text-xs text-amber-800 dark:text-amber-200 flex items-start gap-2.5">
                                <x-heroicon-o-exclamation-triangle class="w-4 h-4 text-amber-600 dark:text-amber-300 shrink-0 mt-0.5" />
                                <span>{{ $warn }}</span>
                            </div>
                        @endforeach

                        <div class="space-y-4">
                            <div x-show="activeTab === 'both' || activeTab === 'head'" class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#10141A] dark:text-white flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0054A6]"></span>
                                        Header Note
                                    </span>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard.writeText($refs.prHead.value); copiedHead = true; setTimeout(() => copiedHead = false, 2000)"
                                        class="pkt-btn-glass !py-1.5 !px-3 !text-[11px]"
                                    >
                                        <x-heroicon-o-clipboard-document class="w-3.5 h-3.5" />
                                        <span x-text="copiedHead ? 'Tersalin ke Clipboard' : 'Salin Header Note'">Salin Header Note</span>
                                    </button>
                                </div>
                                <div class="pkt-glass-input-wrap !rounded-2xl">
                                    <textarea
                                        x-ref="prHead"
                                        readonly
                                        rows="9"
                                        class="pkt-glass-input !p-4 font-mono !text-[11.5px] leading-relaxed resize-y"
                                    >{{ $prText['header_note'] }}</textarea>
                                </div>
                            </div>

                            <div x-show="activeTab === 'both' || activeTab === 'item'" class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#10141A] dark:text-white flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                        Item Text
                                    </span>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard.writeText($refs.prItem.value); copiedItem = true; setTimeout(() => copiedItem = false, 2000)"
                                        class="pkt-btn-glass !py-1.5 !px-3 !text-[11px]"
                                    >
                                        <x-heroicon-o-clipboard-document class="w-3.5 h-3.5" />
                                        <span x-text="copiedItem ? 'Tersalin ke Clipboard' : 'Salin Item Text'">Salin Item Text</span>
                                    </button>
                                </div>
                                <div class="pkt-glass-input-wrap !rounded-2xl">
                                    <textarea
                                        x-ref="prItem"
                                        readonly
                                        rows="15"
                                        class="pkt-glass-input !p-4 font-mono !text-[11.5px] leading-relaxed resize-y"
                                    >{{ $prText['item_text'] }}</textarea>
                                </div>
                            </div>
                        </div>
                    </section>
                @elseif ($viewMode === 'pr' && $activePrDetail)
                    {{-- ================= MODE PER PR ================= --}}
                    <section class="pkt-bento-card pkt-glass-card p-5 sm:p-6 overflow-hidden">
                        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.06),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)]"></div>
                        <div class="relative z-10 flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB] border border-[#0054A6]/20">
                                    PR {{ $activePrDetail['pr_number'] }}
                                </span>
                                <h2 class="text-xl sm:text-2xl font-extrabold text-[#10141A] dark:text-white mt-2 leading-tight">
                                    {{ $activePrDetail['title'] }}
                                </h2>
                                <div class="flex flex-wrap gap-1.5 mt-2.5">
                                    @foreach ($activePrDetail['codes'] as $c)
                                        <button
                                            type="button"
                                            wire:click="selectMaterial('{{ $c }}')"
                                            class="font-mono text-[11px] font-bold px-2.5 py-1 rounded-full bg-white/75 dark:bg-white/[0.07] border border-black/[0.07] dark:border-white/[0.1] hover:border-[#F47920] hover:text-[#F47920] transition-colors cursor-pointer"
                                        >
                                            SAP {{ $c }} &rarr;
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if (! empty($activePrDetail['spek_codes']))
                                    <button
                                        type="button"
                                        wire:click="downloadSpekPdf('{{ implode(',', $activePrDetail['spek_codes']) }}', 'SPEK_{{ $activePrDetail['pr_number'] }}')"
                                        class="pkt-btn-blue"
                                    >
                                        <x-heroicon-o-document-arrow-down class="w-4 h-4" />
                                        Unduh SPEK Gabungan (PDF)
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="relative z-10 grid grid-cols-1 sm:grid-cols-3 gap-3 mt-5 pt-4 border-t border-black/[0.05] dark:border-white/[0.07]">
                            <div class="pkt-glass-inset p-3.5">
                                <span class="text-[10.5px] uppercase tracking-wider text-slate-400 font-bold">Total Nilai OE</span>
                                <div class="text-lg font-extrabold text-[#10141A] dark:text-white mt-1 tabular-nums">
                                    Rp {{ number_format($activePrDetail['total_oe'], 0, ',', '.') }}
                                </div>
                            </div>
                            <div class="pkt-glass-inset p-3.5">
                                <span class="text-[10.5px] uppercase tracking-wider text-slate-400 font-bold">Status Form TKDN</span>
                                <div class="text-sm font-extrabold mt-1 {{ $activePrDetail['requires_tkdn'] ? 'text-[#F47920]' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $activePrDetail['tkdn_forms']->isNotEmpty() ? $activePrDetail['tkdn_forms']->first()->form_number : ($activePrDetail['requires_tkdn'] ? 'Wajib (> Rp1 Miliar)' : 'Tidak Wajib') }}
                                </div>
                            </div>
                            <div class="pkt-glass-inset p-3.5">
                                <span class="text-[10.5px] uppercase tracking-wider text-slate-400 font-bold">Surat Klarifikasi</span>
                                <div class="text-lg font-extrabold text-[#0054A6] dark:text-[#83A2DB] mt-1 tabular-nums">
                                    {{ $activePrDetail['letters']->count() }} surat
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Daftar OE pada PR ini --}}
                    @if ($activePrDetail['oes']->isNotEmpty())
                        <section class="pkt-bento-card pkt-glass-card overflow-hidden">
                            <div class="px-5 sm:px-6 pt-5 pb-4 flex items-center justify-between gap-2 border-b border-black/[0.05] dark:border-white/[0.07]">
                                <div>
                                    <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Rincian Item</span>
                                    <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Daftar OE / HPS dalam PR Ini</h3>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-100/60 dark:bg-white/[0.03] text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-black/[0.06] dark:border-white/[0.08]">
                                        <tr>
                                            <th class="px-5 py-3 font-bold">Material</th>
                                            <th class="px-3 py-3 font-bold">Metode</th>
                                            <th class="px-3 py-3 font-bold text-right">Qty</th>
                                            <th class="px-3 py-3 font-bold text-right">OE / Unit</th>
                                            <th class="px-3 py-3 font-bold text-right">Total OE</th>
                                            <th class="px-5 py-3 font-bold text-right">Cetak</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                                        @foreach ($activePrDetail['oes'] as $oe)
                                            <tr class="hover:bg-white/50 dark:hover:bg-white/[0.025]">
                                                <td class="px-5 py-3">
                                                    <span class="font-mono text-[11px] font-bold text-[#0054A6] dark:text-[#83A2DB] block">{{ $oe->material_code }}</span>
                                                    <span class="font-semibold text-[#10141A] dark:text-white">{{ $oe->material_name }}</span>
                                                </td>
                                                <td class="px-3 py-3 text-slate-600 dark:text-slate-300">{{ $oe->method }}</td>
                                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $oe->quantity, 0, ',', '.') }} {{ $oe->uom }}</td>
                                                <td class="px-3 py-3 text-right font-bold tabular-nums">Rp {{ number_format((float) $oe->final_unit_price_idr, 0, ',', '.') }}</td>
                                                <td class="px-3 py-3 text-right font-extrabold tabular-nums text-[#0054A6] dark:text-[#83A2DB]">Rp {{ number_format((float) $oe->total_oe_idr, 0, ',', '.') }}</td>
                                                <td class="px-5 py-3 text-right">
                                                    <button type="button" wire:click="downloadOePdf('{{ $oe->pr_number }}', '{{ $oe->kind }}')" class="pkt-btn-glass !py-1.5 !px-2.5 !text-[11px]">
                                                        <x-heroicon-o-document-arrow-down class="w-3.5 h-3.5" />
                                                        PDF OE
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif

                    {{-- Form TKDN Section pada Mode Per PR --}}
                    @if ($activePrDetail['requires_tkdn'] || $activePrDetail['tkdn_forms']->isNotEmpty())
                        <section class="pkt-bento-card pkt-glass-card p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Kewajiban P3DN</span>
                                    <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Form TKDN (Pengadaan &gt; Rp1 Miliar)</h3>
                                </div>
                                @if ($activePrDetail['tkdn_forms']->isEmpty() && $canDraft)
                                    <button type="button" wire:click="openTkdnPreview('{{ $activePrDetail['pr_number'] }}')" class="pkt-btn-primary">
                                        <x-heroicon-o-document-plus class="w-4 h-4" />
                                        Siapkan Form TKDN
                                    </button>
                                @endif
                            </div>

                            @foreach ($activePrDetail['tkdn_forms'] as $tf)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-emerald-500/10 border border-emerald-500/25 px-4 py-3 text-xs">
                                    <div>
                                        <span class="font-mono font-extrabold text-emerald-800 dark:text-emerald-300">{{ $tf->form_number }}</span>
                                        <span class="text-slate-600 dark:text-slate-300 ml-2">{{ $tf->procurement_name }}</span>
                                    </div>
                                    <button type="button" wire:click="downloadTkdnPdf({{ $tf->id }})" class="pkt-btn-blue !py-1.5 !px-3 !text-[11px]">
                                        <x-heroicon-o-document-arrow-down class="w-3.5 h-3.5" />
                                        Unduh PDF TKDN
                                    </button>
                                </div>
                            @endforeach

                            @if ($showTkdnForm)
                                @include('filament.planning-non-sp.partials.tkdn-form-card')
                            @endif
                        </section>
                    @endif

                    {{-- Riwayat Surat Klarifikasi PR --}}
                    @if ($activePrDetail['letters']->isNotEmpty())
                        <section class="pkt-bento-card pkt-glass-card p-5 sm:p-6 space-y-3">
                            <div>
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Korespondensi Lintas Unit</span>
                                <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Riwayat Surat Klarifikasi PR</h3>
                            </div>
                            <div class="space-y-2.5">
                                @foreach ($activePrDetail['letters'] as $ltr)
                                    <div class="pkt-glass-inset px-4 py-3 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-bold text-[#10141A] dark:text-white">{{ $ltr->sender }} &rarr; {{ $ltr->recipient }}</span>
                                            <span class="font-mono text-[11px] font-semibold text-[#0054A6] dark:text-[#83A2DB]">
                                                {{ $ltr->letter_number ?: $ltr->stage_code }} &middot; {{ $ltr->letter_date?->format('d/m/Y') ?? '–' }}
                                            </span>
                                        </div>
                                        <p class="text-slate-600 dark:text-slate-300 mt-1">{{ $ltr->subject }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @else
                    <section class="pkt-bento-card pkt-glass-card p-10 text-center space-y-2">
                        <div class="w-12 h-12 rounded-2xl bg-[#0054A6]/10 text-[#0054A6] dark:text-[#83A2DB] flex items-center justify-center mx-auto">
                            <x-heroicon-o-beaker class="w-6 h-6" />
                        </div>
                        <h3 class="text-base font-bold text-[#10141A] dark:text-white">Pilih Material atau PR di Panel Kiri</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Satu layar menampilkan evaluasi stok, kalkulator OE/HPS, Form TKDN otomatis, Teks PR SAP siap salin, PDF Buku Spesifikasi, dan riwayat surat klarifikasi.
                        </p>
                    </section>
                @endif
            </main>
        </div>
    </div>
</x-filament-panels::page>

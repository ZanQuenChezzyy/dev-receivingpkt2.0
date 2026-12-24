<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. Bento Grid 12 Kolom (8 Welcome Liquid Glass + 4 Kalender & Jam WITA, identik dengan Receiving) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8">
                <div class="pkt-bento-card pkt-bento-welcome relative h-full rounded-[24px] overflow-hidden p-4 sm:p-5 flex flex-col gap-4">
                    {{-- Subtle PKT Corporate Ambient Glow & Pattern Watermark --}}
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.08),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.09),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.20),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.16),transparent_50%)]"></div>
                    <div class="pointer-events-none absolute -top-10 -right-10 w-48 h-48 select-none overflow-hidden">
                        <img src="{{ asset('images/pattern/pkt-pattern-dark.png') }}" alt="" class="w-full h-full object-contain dark:hidden opacity-[0.065]" />
                        <img src="{{ asset('images/pattern/pkt-pattern-white.png') }}" alt="" class="w-full h-full object-contain hidden dark:block opacity-[0.055]" />
                    </div>

                    {{-- Row 1: Sapaan PKT + Cuaca Bontang --}}
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex flex-col min-w-0 gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                    Perencanaan Non-SP &amp; Jasa &bull; Departemen PP&amp;P
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 border border-[#F47920]/25">
                                    {{ $roleSummary }}
                                </span>
                            </div>

                            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                                {{ $greeting ?? 'Selamat Datang' }}, {{ $currentUser?->name ?? 'Pengguna' }}
                            </h2>

                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                Pantau antrean tugas PR, evaluasi stok 6 komoditas terhadap ROP, MR/SR, serta klarifikasi user hari ini.
                            </p>
                        </div>

                        {{-- Prakiraan Cuaca Area PKT Bontang (Komponen Bersama) --}}
                        @include('filament.components.bontang-weather-pill')
                    </div>

                    {{-- Row 2: Tugas Saya (Sesuai Role & PIC) --}}
                    <div class="relative z-10 flex flex-col gap-2.5 pt-1 border-t border-black/[0.05] dark:border-white/[0.06] flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                                Tugas Saya
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                                {{ count($myTasks) }} menunggu tindakan
                            </span>
                        </div>

                        @if (empty($myTasks))
                            <div class="pkt-glass-subcard rounded-2xl px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada item yang sedang menunggu tindakan langsung Anda saat ini.
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5">
                                @foreach ($myTasks as $task)
                                    <a
                                        href="{{ $task['url'] ?? '#' }}"
                                        wire:navigate
                                        class="pkt-glass-subcard group flex flex-col justify-between p-3 rounded-2xl hover:border-[#F47920]/60 dark:hover:border-[#F47920]/50 hover:-translate-y-0.5 transition-all duration-200"
                                    >
                                        <div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#F47920] dark:text-orange-400 truncate">
                                                    {{ $task['tag'] }}
                                                </span>
                                                <x-heroicon-m-arrow-right class="w-3.5 h-3.5 text-slate-400 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" />
                                            </div>
                                            <strong class="text-xs sm:text-sm font-bold text-[#10141A] dark:text-white block mt-1 leading-snug line-clamp-2">
                                                {{ $task['title'] }}
                                            </strong>
                                        </div>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1.5 truncate">
                                            {{ $task['subtitle'] }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Row 3: 3 Pintasan Cepat (Sinkron dengan Left Rail) --}}
                    <div class="relative z-10 mt-auto pt-3 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                                Pintasan Cepat
                            </span>

                            <button
                                type="button"
                                x-on:click="$dispatch('open-left-rail-settings')"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-[#F47920] dark:text-slate-400 dark:hover:text-orange-300 transition-colors cursor-pointer"
                            >
                                <x-heroicon-m-adjustments-horizontal class="w-3.5 h-3.5" />
                                Atur Pintasan
                            </button>
                        </div>

                        @if (! empty($shortcuts))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach ($shortcuts as $item)
                                    <a
                                        href="{{ $item['url'] }}"
                                        wire:navigate
                                        class="pkt-bento-shortcut pkt-glass-subcard group flex items-center gap-2.5 p-2.5 rounded-2xl hover:border-[#F47920]/45 transition-all duration-200"
                                    >
                                        <span class="w-8 h-8 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors duration-200">
                                            <x-filament::icon :icon="$item['icon']" class="w-4 h-4" />
                                        </span>
                                        <div class="flex flex-col min-w-0 flex-1 leading-tight">
                                            <span class="text-xs font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] dark:group-hover:text-orange-300 transition-colors">
                                                {{ $item['label'] }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                                {{ $item['group'] ?? 'Pintasan' }}
                                            </span>
                                        </div>
                                        <x-heroicon-m-chevron-right class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" />
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="pkt-glass-subcard rounded-2xl p-3 border-dashed text-xs text-slate-500 dark:text-slate-400">
                                Belum ada pintasan yang diatur. Klik tombol <strong>Atur Pintasan</strong> untuk memilih menu favorit Anda.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan (4 kol): Kalender & Waktu WITA (Identik dengan Receiving) --}}
            <div class="lg:col-span-4 h-full [&>div]:h-full">
                @livewire(\App\Filament\Widgets\DashboardCalendarClockWidget::class, [
                    'showPeriodBadge' => false,
                    'unitScope' => \App\Models\CalendarNote::UNIT_PERENCANAAN,
                ])
            </div>
        </div>

        {{-- 2. Filter 6 Komoditas (Apple Segmented Pill Bar dengan Warna Primary Oranye PKT) --}}
        <div class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:p-5 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">
                        Filter Komoditas Aktif
                    </span>
                    <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white mt-0.5">
                        Ringkasan Komoditas &amp; Pusat PR
                    </h3>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @foreach ($commodities as $key => $label)
                        <button
                            type="button"
                            wire:click="selectCommodity('{{ $key }}')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-all duration-150 cursor-pointer active:scale-[0.97] {{ $selectedCommodity === $key ? 'bg-[#F47920] text-white border-[#F47920] shadow-xs shadow-[#F47920]/30' : 'bg-slate-50/90 dark:bg-white/[0.04] text-slate-700 dark:text-slate-200 border-black/[0.07] dark:border-white/[0.09] hover:border-[#F47920]/50 hover:text-[#F47920]' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. 5 Kartu KPI Interaktif (Bento Metric Cards + Drill-down) --}}
        @if (! empty($kpis))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                @foreach ($kpis as $kpi)
                    @php
                        $isActiveKpi = $activeKpiDrilldown === $kpi['key'];
                        $toneDot = match ($kpi['tone']) {
                            'danger' => 'bg-[#CE6969]',
                            'warning' => 'bg-amber-500',
                            default => 'bg-[#0054A6]',
                        };
                        $toneValue = match ($kpi['tone']) {
                            'danger' => 'text-[#CE6969] dark:text-rose-400',
                            'warning' => 'text-amber-600 dark:text-amber-400',
                            default => 'text-[#10141A] dark:text-white',
                        };
                    @endphp
                    <button
                        type="button"
                        wire:click="toggleKpiDrilldown('{{ $kpi['key'] }}')"
                        class="pkt-bento-card group text-left rounded-[22px] p-4 sm:p-5 border transition-all duration-200 cursor-pointer bg-white dark:bg-[#151B24] hover:-translate-y-0.5 hover:shadow-md {{ $isActiveKpi ? 'border-[#F47920] ring-2 ring-[#F47920]/20' : 'border-black/[0.06] dark:border-white/[0.08] hover:border-[#F47920]/40' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">
                                {{ $kpi['label'] }}
                            </span>
                            <span class="w-2 h-2 rounded-full {{ $toneDot }} shrink-0"></span>
                        </div>
                        <span class="text-2xl sm:text-3xl font-extrabold tracking-tight block mt-2 tabular-nums {{ $toneValue }}">
                            {{ number_format((int) $kpi['value'], 0, ',', '.') }}
                        </span>
                        <span class="text-[11.5px] text-slate-500 dark:text-slate-400 block mt-1 truncate">
                            {{ $kpi['subtitle'] }}
                        </span>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-[#F47920] dark:text-orange-400 mt-3">
                            {{ $isActiveKpi ? 'Tutup rincian ↑' : 'Lihat daftar →' }}
                        </span>
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Panel Rincian KPI (Drilldown) --}}
        @if (! empty($drilldown))
            <div class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-[#F47920]/35 dark:border-[#F47920]/35 p-5 sm:p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 mb-3.5 pb-3 border-b border-black/[0.05] dark:border-white/[0.07]">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#F47920]"></span>
                        <h3 class="text-sm font-bold text-[#10141A] dark:text-white">{{ $drilldown['title'] }}</h3>
                    </div>
                    <button
                        type="button"
                        wire:click="toggleKpiDrilldown('{{ $activeKpiDrilldown }}')"
                        class="text-xs font-semibold px-3 py-1.5 rounded-full border border-black/[0.08] dark:border-white/[0.12] text-slate-600 dark:text-slate-300 hover:border-[#F47920] hover:text-[#F47920] transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
                <div class="divide-y divide-black/[0.05] dark:divide-white/[0.06] max-h-80 overflow-y-auto">
                    @forelse ($drilldown['rows'] as $row)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-[#10141A] dark:text-white truncate">
                                    <span class="font-mono text-xs font-bold text-[#0054A6] dark:text-[#83A2DB] mr-1">{{ $row['code'] }}</span>
                                    {{ $row['title'] }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $row['meta'] }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] shrink-0">
                                {{ $row['badge'] }}
                            </span>
                        </div>
                    @empty
                        <p class="py-3 text-xs text-slate-500">Belum ada data pada kategori ini.</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- 4. Grid 2 Kolom Bento: PR per Tahap (1-8) & Material Paling Dekat Habis --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Alur Pusat PR</span>
                        <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Sebaran PR per Tahap (Tahap 1–8)</h3>
                    </div>
                </div>
                <div class="space-y-3">
                    @forelse ($stages as $stage)
                        <div class="grid grid-cols-12 items-center gap-2.5 text-xs">
                            <span class="col-span-5 text-slate-700 dark:text-slate-300 font-medium truncate">{{ $stage['label'] }}</span>
                            <div class="col-span-6 h-2.5 rounded-full bg-slate-100 dark:bg-white/[0.08] overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920] transition-all duration-300" style="width: {{ $stage['width_percent'] }}%"></div>
                            </div>
                            <span class="col-span-1 text-right font-bold text-[#10141A] dark:text-white tabular-nums">{{ $stage['count'] }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada PR terdaftar.</p>
                    @endforelse
                </div>
            </div>

            <div class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Evaluasi Stok</span>
                        <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Material Paling Dekat Habis (BOH vs ROP)</h3>
                    </div>
                </div>
                <div class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                    @forelse ($nearestDepletedMaterials as $mat)
                        <div class="py-3 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-[#10141A] dark:text-white truncate">
                                    <span class="font-mono text-xs text-[#0054A6] dark:text-[#83A2DB]">{{ $mat['material_code'] }}</span> &middot; {{ $mat['name'] }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $mat['level'] === 'red' ? 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                    {{ $mat['status_label'] }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-32 h-2 rounded-full bg-slate-100 dark:bg-white/[0.08] overflow-hidden shrink-0">
                                    <div class="h-full rounded-full {{ $mat['level'] === 'red' ? 'bg-[#CE6969]' : 'bg-amber-500' }}" style="width: {{ $mat['ratio_percent'] }}%"></div>
                                </div>
                                <span class="text-xs text-slate-500 dark:text-slate-400 truncate tabular-nums">{{ $mat['summary'] }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-2 text-xs text-slate-500">Belum ada material di bawah ROP pada komoditas ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 5. Grid 2 Kolom Bento: Beban Kerja PIC & Surat Klarifikasi Terbaru --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs">
                <div class="mb-3">
                    <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Distribusi Tugas</span>
                    <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Beban Kerja per PIC Drafter</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-slate-500 dark:text-slate-400 border-b border-black/[0.06] dark:border-white/[0.08]">
                            <tr>
                                <th class="py-2 font-semibold">PIC</th>
                                <th class="py-2 text-right font-semibold">Draft</th>
                                <th class="py-2 text-right font-semibold">Review/Appr</th>
                                <th class="py-2 text-right font-semibold">Klarifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                            @forelse ($picWorkloads as $pic)
                                <tr>
                                    <td class="py-2.5">
                                        <span class="font-bold text-[#10141A] dark:text-white block">{{ $pic['name'] }}</span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $pic['commodities'] }}</span>
                                    </td>
                                    <td class="py-2.5 text-right font-bold tabular-nums text-[#10141A] dark:text-white">{{ $pic['draft_count'] }}</td>
                                    <td class="py-2.5 text-right font-bold tabular-nums text-[#0054A6] dark:text-[#83A2DB]">{{ $pic['review_count'] }}</td>
                                    <td class="py-2.5 text-right font-bold tabular-nums text-[#F47920]">{{ $pic['clarification_count'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-3 text-slate-500">Belum ada data beban kerja PIC.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (! empty($nextRoutineSrPic))
                    <div class="mt-4 px-4 py-2.5 rounded-2xl bg-[#F47920]/10 dark:bg-[#F47920]/15 border border-[#F47920]/25 text-xs text-[#10141A] dark:text-orange-200 flex items-center justify-between gap-2">
                        <span>Giliran SR jasa rutin berikutnya:</span>
                        <strong class="text-[#F47920] dark:text-orange-300">{{ $nextRoutineSrPic }}</strong>
                    </div>
                @endif
            </div>

            <div class="pkt-bento-card rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 sm:p-6 shadow-xs">
                <div class="mb-3">
                    <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Korespondensi Lintas Unit</span>
                    <h3 class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">Surat Klarifikasi Terbaru</h3>
                </div>
                <div class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                    @forelse ($recentClarificationLetters as $letter)
                        <div class="py-3 text-xs leading-relaxed">
                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                <span class="font-bold text-[#10141A] dark:text-white">{{ $letter['sender'] }} &rarr; {{ $letter['recipient'] }}</span>
                                <span class="font-mono text-[11px] font-semibold text-[#0054A6] dark:text-[#83A2DB]">PR {{ $letter['pr_number'] }}</span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-300">{{ $letter['subject'] }}</p>
                            <span class="text-[11px] text-slate-400 mt-0.5 block">{{ $letter['letter_date'] }}</span>
                        </div>
                    @empty
                        <p class="py-2 text-xs text-slate-500">Belum ada riwayat surat klarifikasi tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 6. Laporan Ramon D3 — Perencanaan Non-SP, Bahan Baku NPK & Karung --}}
        @if (! empty($ramonData))
            <div class="pt-2 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Laporan Ramon D3</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                            Proyeksi NPK, Material Kritis, Karung &amp; Sentralisasi Pengadaan
                        </h3>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $ramonData['snapshot']?->label ?? 'Baseline Ramon D3' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                    <div class="lg:col-span-12">
                        <x-ramon.widget-card widget-key="nonsp_npk_projection" :ramon-data="$ramonData" key-suffix="nonsp" />
                    </div>
                    <div class="lg:col-span-12">
                        <x-ramon.widget-card widget-key="nonsp_critical_materials" :ramon-data="$ramonData" key-suffix="nonsp" />
                    </div>
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="nonsp_karung_stock" :ramon-data="$ramonData" key-suffix="nonsp" />
                    </div>
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="nonsp_sentralisasi" :ramon-data="$ramonData" key-suffix="nonsp" />
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>

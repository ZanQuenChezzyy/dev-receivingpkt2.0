<x-filament-panels::page>
    <div class="space-y-6">
        {{-- 1. Kotak Tugas Saya (Dinamis sesuai Role & PIC) --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 border-l-4 border-l-[#0054A6] p-5 shadow-xs">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                    Tugas Saya &middot; {{ $currentUser?->name ?? 'Pengguna' }}
                </h2>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    {{ $roleSummary }} &middot; {{ count($myTasks) }} menunggu tindakan
                </span>
            </div>

            @if (empty($myTasks))
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Tidak ada item yang sedang menunggu tindakan langsung Anda saat ini.
                </p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    @foreach ($myTasks as $task)
                        <a href="{{ $task['url'] ?? '#' }}" class="block p-3.5 rounded-xl border border-slate-200 dark:border-white/10 hover:border-[#0054A6] dark:hover:border-sky-400 transition-colors">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-sky-400 block">
                                {{ $task['tag'] }}
                            </span>
                            <strong class="text-sm font-bold text-slate-900 dark:text-white block mt-0.5">
                                {{ $task['title'] }}
                            </strong>
                            <span class="text-xs text-slate-500 dark:text-slate-400 block mt-1">
                                {{ $task['subtitle'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- 2. Filter Komoditas --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Ringkasan Komoditas &amp; Pusat PR</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Pantauan PR berjalan, evaluasi stok terhadap ROP (BOH &amp; BOO), beban kerja PIC, serta surat klarifikasi.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($commodities as $key => $label)
                    <button
                        type="button"
                        wire:click="selectCommodity('{{ $key }}')"
                        class="px-3.5 py-2 rounded-full text-xs font-semibold border transition-colors cursor-pointer {{ $selectedCommodity === $key ? 'bg-[#0054A6] text-white border-[#0054A6]' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-white/10 hover:border-[#0054A6]' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- 3. 5 Kartu KPI Interaktif (Drill-down) --}}
        @if (! empty($kpis))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                @foreach ($kpis as $kpi)
                    <button
                        type="button"
                        wire:click="toggleKpiDrilldown('{{ $kpi['key'] }}')"
                        class="text-left rounded-2xl p-4 border transition-all cursor-pointer bg-white dark:bg-slate-900 {{ $activeKpiDrilldown === $kpi['key'] ? 'border-[#0054A6] ring-2 ring-[#0054A6]/20' : 'border-slate-200 dark:border-white/10 hover:border-slate-300' }}"
                    >
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 block">{{ $kpi['label'] }}</span>
                        <span class="text-2xl font-extrabold block mt-1 {{ $kpi['tone'] === 'danger' ? 'text-red-600 dark:text-red-400' : ($kpi['tone'] === 'warning' ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white') }}">
                            {{ number_format((int) $kpi['value'], 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1">{{ $kpi['subtitle'] }}</span>
                        <span class="text-[11px] font-bold text-[#0054A6] dark:text-sky-400 block mt-2">
                            {{ $activeKpiDrilldown === $kpi['key'] ? 'Tutup rincian ↑' : 'Lihat daftar →' }}
                        </span>
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Drilldown Panel --}}
        @if (! empty($drilldown))
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 border-t-4 border-t-[#0054A6] p-5 shadow-xs">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $drilldown['title'] }}</h3>
                    <button type="button" wire:click="toggleKpiDrilldown('{{ $activeKpiDrilldown }}')" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300">
                        Tutup
                    </button>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-white/5 max-h-80 overflow-y-auto">
                    @forelse ($drilldown['rows'] as $row)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                    <span class="font-mono text-xs text-[#0054A6] dark:text-sky-400">{{ $row['code'] }}</span>
                                    {{ $row['title'] }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $row['meta'] }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 shrink-0">
                                {{ $row['badge'] }}
                            </span>
                        </div>
                    @empty
                        <p class="py-3 text-xs text-slate-500">Belum ada data pada kategori ini.</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- 4. Grid 2 Kolom: PR per Tahap (1-8) & Material Paling Dekat Habis --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">PR per Tahap (Tahap 1–8 Pusat PR)</h3>
                <div class="space-y-3">
                    @forelse ($stages as $stage)
                        <div class="grid grid-cols-12 items-center gap-2 text-xs">
                            <span class="col-span-5 text-slate-700 dark:text-slate-300 font-medium truncate">{{ $stage['label'] }}</span>
                            <div class="col-span-6 h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-[#0054A6]" style="width: {{ $stage['width_percent'] }}%"></div>
                            </div>
                            <span class="col-span-1 text-right font-bold text-slate-900 dark:text-white">{{ $stage['count'] }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada PR terdaftar.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Material Paling Dekat Habis (BOH vs ROP)</h3>
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($nearestDepletedMaterials as $mat)
                        <div class="py-2.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-slate-900 dark:text-white truncate">
                                    <span class="font-mono text-xs text-slate-500">{{ $mat['material_code'] }}</span> &middot; {{ $mat['name'] }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $mat['level'] === 'red' ? 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' }}">
                                    {{ $mat['status_label'] }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-32 h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden shrink-0">
                                    <div class="h-full rounded-full {{ $mat['level'] === 'red' ? 'bg-red-600' : 'bg-amber-500' }}" style="width: {{ $mat['ratio_percent'] }}%"></div>
                                </div>
                                <span class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $mat['summary'] }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada material di bawah ROP pada komoditas ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 5. Grid 2 Kolom: Beban Kerja PIC (+ Giliran SR Jasa Rutin) & Surat Klarifikasi Terbaru --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Beban Kerja per PIC Drafter</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-slate-500 border-b border-slate-200 dark:border-white/10">
                            <tr>
                                <th class="py-2 font-semibold">PIC</th>
                                <th class="py-2 text-right font-semibold">Draft</th>
                                <th class="py-2 text-right font-semibold">Di Review</th>
                                <th class="py-2 text-right font-semibold">Klarifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse ($picWorkloads as $pic)
                                <tr>
                                    <td class="py-2.5">
                                        <span class="font-bold text-slate-900 dark:text-white block">{{ $pic['name'] }}</span>
                                        <span class="text-[11px] text-slate-500">{{ $pic['commodities'] }}</span>
                                    </td>
                                    <td class="py-2.5 text-right font-semibold">{{ $pic['draft_count'] }}</td>
                                    <td class="py-2.5 text-right font-semibold">{{ $pic['review_count'] }}</td>
                                    <td class="py-2.5 text-right font-semibold">{{ $pic['clarification_count'] }}</td>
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
                    <div class="mt-3 px-3.5 py-2.5 rounded-xl bg-[#0054A6]/10 dark:bg-[#0054A6]/20 text-xs text-[#0054A6] dark:text-sky-300">
                        Giliran SR jasa rutin berikutnya: <strong>{{ $nextRoutineSrPic }}</strong>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Surat Klarifikasi Terbaru</h3>
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($recentClarificationLetters as $letter)
                        <div class="py-2.5 text-xs leading-relaxed">
                            <strong class="text-slate-900 dark:text-white">{{ $letter['sender'] }}</strong>
                            ke <span class="font-medium text-slate-700 dark:text-slate-200">{{ $letter['recipient'] }}</span>:
                            {{ $letter['subject'] }}
                            <span class="text-slate-500">&middot; {{ $letter['letter_date'] }} &middot; PR {{ $letter['pr_number'] }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada riwayat surat klarifikasi tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>

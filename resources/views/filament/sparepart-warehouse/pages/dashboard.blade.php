<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header Sapaan & Hak Kelola --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-6 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        <span>Unit Pergudangan Sparepart · Departemen PP&amp;P</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        {{ $greeting }}, {{ $currentUser?->name ?? 'Pengguna' }}
                    </h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        Peran aktif: <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $roleSummary }}</span>
                        &middot;
                        Hak kelola: <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $canManageAll ? 'Seluruh 6 Gudang (GS1–GS3)' : $assignedGroupLabel.' (Gudang lain hanya baca)' }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($links['scan_receive'])
                        <a href="{{ $links['scan_receive'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-bold text-white transition-colors">
                            <span>Scan Terima Transmittal</span>
                        </a>
                    @endif
                    <a href="{{ $links['stocks'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-600 transition-colors">
                        <span>Stok Barang (6 SLoc)</span>
                    </a>
                    <a href="{{ $links['rutin_mir'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-600 transition-colors">
                        <span>MIR Rutin</span>
                    </a>
                    <a href="{{ $links['ta_mir'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-600 transition-colors">
                        <span>MIR TA</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- KPI Ringkas Operasional --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="{{ $links['stocks'] }}" class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-4 shadow-xs hover:border-emerald-500/60 transition-colors">
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Material Terdaftar</div>
                <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($kpis['total_sku'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1">Tersebar di 6 SLoc</div>
            </a>

            <a href="{{ $links['scan_receive'] ?? '#' }}" class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-4 shadow-xs hover:border-blue-500/60 transition-colors">
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Transmittal Masuk</div>
                <div class="text-2xl font-extrabold text-[#0054A6] dark:text-sky-400 mt-1 tabular-nums">{{ number_format($kpis['pending_transmittals'], 0, ',', '.') }}</div>
                <div class="text-[11px] {{ $kpis['discrepancy_transmittals'] > 0 ? 'text-red-600 font-bold' : 'text-slate-500' }} mt-1">
                    Selisih BOH: {{ $kpis['discrepancy_transmittals'] }} dokumen
                </div>
            </a>

            <a href="{{ $links['rutin_mir'] }}" class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-4 shadow-xs hover:border-amber-500/60 transition-colors">
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Antrean MIR Rutin &amp; TA</div>
                <div class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($kpis['pending_rutin_mir'] + $kpis['pending_ta_mir'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Rutin: {{ $kpis['pending_rutin_mir'] }} · TA: {{ $kpis['pending_ta_mir'] }}</div>
            </a>

            <a href="{{ $links['loans'] }}" class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-4 shadow-xs hover:border-emerald-500/60 transition-colors">
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Peminjaman Menunggu Terima</div>
                <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($kpis['waiting_loans'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Serah terima Receiving → Gudang</div>
            </a>

            <a href="{{ $links['stocks'] }}" class="rounded-2xl border {{ $kpis['negative_boh'] > 0 ? 'border-red-300 dark:border-red-700 bg-red-50/40 dark:bg-red-950/20' : 'border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900' }} p-4 shadow-xs">
                <div class="text-xs font-semibold {{ $kpis['negative_boh'] > 0 ? 'text-red-700 dark:text-red-300' : 'text-slate-500' }}">Alarm BOH Negatif</div>
                <div class="text-2xl font-extrabold {{ $kpis['negative_boh'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-slate-900 dark:text-white' }} mt-1 tabular-nums">{{ number_format($kpis['negative_boh'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Perlu rekonsiliasi posting SAP</div>
            </a>
        </div>

        {{-- Ringkasan 6 Storage Location (3 Grup Gudang) --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Ringkasan 6 Storage Location (3 Grup Gudang Sparepart)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Seluruh 6 gudang dapat dipantau bersama; hak ubah dan transaksi mengikuti penugasan grup gudang.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($warehouseCards as $card)
                    <div class="rounded-xl border {{ $card['can_manage'] ? 'border-emerald-300/80 dark:border-emerald-700/60 bg-emerald-50/30 dark:bg-emerald-950/15' : 'border-slate-200 dark:border-white/10 bg-slate-50/50 dark:bg-white/[0.02]' }} p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg font-mono text-xs font-extrabold bg-slate-900 text-white dark:bg-white dark:text-slate-900">
                                {{ $card['sloc'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $card['can_manage'] ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-slate-200/80 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                {{ $card['can_manage'] ? 'Kelola Penuh' : 'Hanya Baca' }}
                            </span>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $card['name'] }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $card['group_name'] }} ({{ $card['group_code'] }})</div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/70 dark:border-white/10 text-center">
                            <div>
                                <div class="text-xs font-extrabold text-slate-900 dark:text-white tabular-nums">{{ number_format($card['sku_count'], 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500">SKU</div>
                            </div>
                            <div>
                                <div class="text-xs font-extrabold {{ $card['neg_count'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }} tabular-nums">{{ number_format($card['neg_count'], 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500">BOH &lt; 0</div>
                            </div>
                            <div>
                                <div class="text-xs font-extrabold text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($card['open_mir'], 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500">MIR Aktif</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>

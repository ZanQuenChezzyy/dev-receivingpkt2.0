@php
    $totalOe = (float) ($totalOe ?? 0);
    $itemCount = (int) ($itemCount ?? 0);
    $poCount = (int) ($poCount ?? 0);
    $requiresTkdn = $totalOe > \App\Services\OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR;
    $hasPrNumber = trim((string) ($prNumber ?? '')) !== '';
    $placeholderCount = (int) ($placeholderCount ?? 0);
    $hasSapPrint = (bool) ($hasSapPrint ?? false);
    $oeFormat = (string) ($oeFormat ?? 'cif_pv');

    $checks = [
        [
            'label' => 'Nomor PR SAP terisi',
            'ok' => $hasPrNumber,
            'hint' => $hasPrNumber ? 'Siap diteruskan ke Review' : 'Boleh kosong selama tahap Draft OE',
        ],
        [
            'label' => 'Item & nilai OE valid',
            'ok' => $itemCount > 0 && $totalOe > 0,
            'hint' => $itemCount.' item tercatat',
        ],
        [
            'label' => 'Teks PR bebas tanda [ISI]',
            'ok' => $placeholderCount === 0,
            'hint' => $placeholderCount === 0 ? 'Seluruh teks sudah lengkap' : "Masih ada {$placeholderCount} tanda [ISI]",
        ],
        [
            'label' => 'Cetak PR SAP terlampir',
            'ok' => $hasSapPrint,
            'hint' => $hasSapPrint ? 'PRINT_PR_SAP siap' : 'Unggah PDF hasil cetak SAP',
        ],
    ];

    $passedChecks = collect($checks)->where('ok', true)->count();
    $progressPct = (int) round(($passedChecks / count($checks)) * 100);
@endphp

<div class="space-y-4">
    {{-- Kartu Total Owner Estimate (OE) & Status TKDN --}}
    <div class="pkt-bento-card relative rounded-[22px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 overflow-hidden shadow-xs">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_100%_0%,rgba(244,121,32,0.12),transparent_55%),radial-gradient(circle_at_0%_100%,rgba(0,84,166,0.08),transparent_55%)]"></div>

        <div class="relative z-10 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                    Ringkasan Owner Estimate
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                    {{ $oeFormat === 'import_mp' ? 'Impor (Kurs BI)' : 'Non-Impor (CIF PV)' }}
                </span>
            </div>

            <div>
                <div class="text-xs text-slate-500 dark:text-slate-400">Total Estimasi Nilai PR</div>
                <div class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums mt-0.5">
                    Rp {{ number_format($totalOe, 0, ',', '.') }}
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-1">
                <div class="rounded-xl bg-slate-50/90 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] px-3 py-2">
                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400">Item Material</div>
                    <div class="text-base font-extrabold text-[#10141A] dark:text-white tabular-nums">{{ $itemCount }}</div>
                </div>
                <div class="rounded-xl bg-slate-50/90 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07] px-3 py-2">
                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400">PO Terkait</div>
                    <div class="text-base font-extrabold text-[#0054A6] dark:text-[#83A2DB] tabular-nums">{{ $poCount }}</div>
                </div>
            </div>

            <div @class([
                'rounded-2xl px-3.5 py-2.5 border text-xs',
                'bg-[#F47920]/10 dark:bg-[#F47920]/15 border-[#F47920]/30 text-[#9A3412] dark:text-orange-200' => $requiresTkdn,
                'bg-emerald-500/10 dark:bg-emerald-500/15 border-emerald-500/25 text-emerald-800 dark:text-emerald-200' => ! $requiresTkdn,
            ])>
                <div class="font-bold flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full {{ $requiresTkdn ? 'bg-[#F47920]' : 'bg-emerald-500' }}"></span>
                    {{ $requiresTkdn ? 'Wajib Formulir TKDN (> Rp1 Miliar)' : 'Formulir TKDN Tidak Wajib' }}
                </div>
                <p class="text-[11px] opacity-85 mt-0.5">
                    {{ $requiresTkdn
                        ? 'Dokumen FORM_TKDN akan dibuat otomatis dalam Folder PR saat disimpan.'
                        : 'Nilai OE berada pada batas maksimal Rp1.000.000.000.' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Kartu Daftar Periksa Kesiapan Ajukan ke Reviewer --}}
    <div class="pkt-bento-card rounded-[22px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 shadow-xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                Kesiapan Ajukan Review
            </span>
            <span class="text-xs font-extrabold tabular-nums {{ $passedChecks === count($checks) ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#F47920]' }}">
                {{ $passedChecks }}/{{ count($checks) }}
            </span>
        </div>

        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/[0.08] overflow-hidden">
            <div class="h-full rounded-full transition-all duration-300 {{ $passedChecks === count($checks) ? 'bg-emerald-500' : 'bg-gradient-to-r from-[#0054A6] to-[#F47920]' }}" style="width: {{ $progressPct }}%"></div>
        </div>

        <div class="space-y-2 pt-1">
            @foreach ($checks as $check)
                <div class="flex items-start gap-2.5 text-xs">
                    <span @class([
                        'w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5',
                        'bg-emerald-500 text-white' => $check['ok'],
                        'bg-amber-500/20 text-amber-700 dark:text-amber-300' => ! $check['ok'],
                    ])>
                        {{ $check['ok'] ? '✓' : '!' }}
                    </span>
                    <div class="min-w-0">
                        <div class="font-semibold text-[#10141A] dark:text-white leading-tight">{{ $check['label'] }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $check['hint'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Daftar Berkas Folder PR Digital (jika record sudah tersimpan) --}}
    @if (! empty($documents))
        <div class="pkt-bento-card rounded-[22px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 shadow-xs space-y-2.5">
            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">
                Isi Folder PR Digital
            </span>
            <div class="space-y-1.5">
                @foreach ($documents as $doc)
                    <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50/90 dark:bg-white/[0.035] border border-black/[0.05] dark:border-white/[0.07] px-3 py-2 text-xs">
                        <div class="min-w-0">
                            <span class="font-bold text-[#10141A] dark:text-white block truncate">{{ $doc['doc_type'] }}</span>
                            <span class="text-[10.5px] text-slate-500 dark:text-slate-400 block truncate">{{ $doc['file_name'] }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 shrink-0">
                            Tersedia
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Linimasa Audit Trail Singkat (jika record sudah memiliki riwayat) --}}
    @if (! empty($histories))
        <div class="pkt-bento-card rounded-[22px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-5 shadow-xs space-y-2.5">
            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400 block">
                Riwayat Persetujuan Terbaru
            </span>
            <div class="space-y-2">
                @foreach ($histories as $hist)
                    <div class="text-xs border-l-2 border-[#F47920]/60 pl-3 py-0.5">
                        <div class="font-semibold text-[#10141A] dark:text-white">
                            {{ $hist['actor'] }} &middot; <span class="text-[#0054A6] dark:text-[#83A2DB]">{{ $hist['action'] }}</span>
                        </div>
                        @if (! empty($hist['notes']))
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $hist['notes'] }}</div>
                        @endif
                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $hist['at'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

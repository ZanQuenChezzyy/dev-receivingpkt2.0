@php
    $boh = (float) ($boh ?? 0);
    $boo = (float) ($boo ?? 0);
    $qcQty = (float) ($qcQty ?? 0);
    $rop = (float) ($rop ?? 0);
    $safety = (float) ($safetyStock ?? 0);
    $usage = (float) ($monthlyUsage ?? 0);
    $uom = trim((string) ($uom ?? 'Kg')) ?: 'Kg';
    $booh = max(0.0, $boh + $boo);

    $level = 'green';
    if ($rop > 0) {
        if ($booh < $rop) {
            $level = 'red';
        } elseif ($boh < $rop) {
            $level = 'amber';
        }
    } elseif ($safety > 0 && $booh < $safety) {
        $level = 'red';
    }

    $levelLabel = match ($level) {
        'red' => 'Perlu PR Baru (Kritis)',
        'amber' => 'Di Bawah ROP (Tertutup PR/PO)',
        default => 'Stok Aman',
    };

    $badgeClass = match ($level) {
        'red' => 'bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300 border-[#CE6969]/30',
        'amber' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
        default => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
    };

    $dotClass = match ($level) {
        'red' => 'bg-[#CE6969]',
        'amber' => 'bg-amber-500',
        default => 'bg-emerald-500',
    };

    $dailyUsage = $usage > 0 ? ($usage / 30.0) : 0.0;
    $bohDate = $dailyUsage > 0
        ? now()->startOfDay()->addDays((int) floor(max(0.0, $boh) / $dailyUsage))->translatedFormat('d M Y')
        : '—';
    $boohDate = $dailyUsage > 0
        ? now()->startOfDay()->addDays((int) floor($booh / $dailyUsage))->translatedFormat('d M Y')
        : '—';
@endphp

<div class="pkt-bento-card relative rounded-[22px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:p-5 overflow-hidden shadow-xs">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.06),transparent_50%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_50%)]"></div>

    <div class="relative z-10 flex flex-wrap items-center justify-between gap-3 mb-3.5">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full {{ $dotClass }}"></span>
            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                Pratinjau Evaluasi Stok &amp; ROP Langsung
            </span>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClass }}">
            {{ $levelLabel }}
        </span>
    </div>

    <div class="relative z-10 grid grid-cols-2 md:grid-cols-5 gap-2.5">
        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">BOH (Gudang)</div>
            <div class="mt-1 text-base font-extrabold text-[#10141A] dark:text-white tabular-nums">
                {{ number_format($boh, 0, ',', '.') }} <span class="text-[11px] font-semibold text-slate-500">{{ $uom }}</span>
            </div>
        </div>

        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">BOOH (BOH + BOO)</div>
            <div class="mt-1 text-base font-extrabold text-[#10141A] dark:text-white tabular-nums">
                {{ number_format($booh, 0, ',', '.') }} <span class="text-[11px] font-semibold text-slate-500">{{ $uom }}</span>
            </div>
        </div>

        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-[#F47920]">Batas ROP</div>
            <div class="mt-1 text-base font-extrabold text-[#10141A] dark:text-white tabular-nums">
                {{ number_format($rop, 0, ',', '.') }} <span class="text-[11px] font-semibold text-slate-500">{{ $uom }}</span>
            </div>
        </div>

        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Est. Habis (BOH)</div>
            <div class="mt-1 text-sm font-extrabold text-[#10141A] dark:text-white">
                {{ $bohDate }}
            </div>
        </div>

        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Est. Habis (BOOH)</div>
            <div class="mt-1 text-sm font-extrabold text-[#10141A] dark:text-white">
                {{ $boohDate }}
            </div>
        </div>
    </div>
</div>

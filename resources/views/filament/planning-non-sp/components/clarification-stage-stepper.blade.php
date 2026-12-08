@php
    $steps = \App\Models\PlanningClarification::STEP_LABELS;
    $currentStep = (int) ($currentStep ?? 1);
    $status = (string) ($status ?? 'Diterima Admin Surat');
    $referenceNo = trim((string) ($referenceNo ?? ''));
    $prNumber = trim((string) ($prNumber ?? ''));
    $isEtaOnly = (bool) ($isEtaOnly ?? false);
    $overdueDays = (int) ($overdueDays ?? 0);
    $isDone = $status === 'Selesai';
@endphp

<div class="pkt-bento-card relative rounded-[22px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:p-5 overflow-hidden shadow-xs">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.06),transparent_50%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_50%)]"></div>

    <div class="relative z-10 flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                <span class="w-2 h-2 rounded-full {{ $overdueDays > 0 ? 'bg-[#CE6969]' : ($isDone ? 'bg-emerald-500' : 'bg-[#F47920]') }}"></span>
                Alur Klarifikasi User (9 Langkah)
            </span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                {{ $referenceNo !== '' ? $referenceNo : 'REGISTRASI BARU' }}
            </span>
            @if ($prNumber !== '')
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-[#0054A6]/10 text-[#0054A6] dark:text-sky-300">
                    PR {{ $prNumber }}
                </span>
            @endif
            @if ($isEtaOnly)
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300">
                    Pintas ETA (1 &rarr; 6)
                </span>
            @endif
        </div>

        <div class="flex items-center gap-2">
            @if ($overdueDays > 0 && ! $isDone)
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#CE6969]/15 text-[#B42318] dark:text-rose-300">
                    Lewat SLA {{ $overdueDays }} hari
                </span>
            @endif
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $isDone ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-[#F47920]/15 text-[#F47920] dark:text-orange-300' }}">
                {{ $status }}
            </span>
        </div>
    </div>

    <div class="relative z-10 grid grid-cols-3 sm:grid-cols-3 lg:grid-cols-9 gap-1.5">
        @foreach ($steps as $stepNo => $fullLabel)
            @php
                $shortName = trim(preg_replace('/^\d+\.\s*/', '', $fullLabel) ?: $fullLabel);
                $shortName = \Illuminate\Support\Str::limit($shortName, 18);
                $isCompleted = $isDone || $stepNo < $currentStep;
                $isCurrent = ! $isDone && $stepNo === $currentStep;
            @endphp
            <div
                title="{{ $fullLabel }}"
                @class([
                    'rounded-2xl px-2 py-2 border transition-all flex items-center gap-1.5',
                    'bg-[#F47920] text-white border-[#F47920] shadow-xs shadow-[#F47920]/30' => $isCurrent,
                    'bg-emerald-500/10 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border-emerald-500/25' => $isCompleted,
                    'bg-slate-50/90 dark:bg-white/[0.03] text-slate-500 dark:text-slate-400 border-black/[0.05] dark:border-white/[0.07]' => ! $isCurrent && ! $isCompleted,
                ])
            >
                <span @class([
                    'w-5 h-5 rounded-full text-[10px] font-extrabold flex items-center justify-center shrink-0',
                    'bg-white/25 text-white' => $isCurrent,
                    'bg-emerald-500 text-white' => $isCompleted,
                    'bg-slate-200 dark:bg-white/10 text-slate-600 dark:text-slate-300' => ! $isCurrent && ! $isCompleted,
                ])>
                    @if ($isCompleted)
                        &check;
                    @else
                        {{ $stepNo }}
                    @endif
                </span>
                <span class="text-[10.5px] font-semibold leading-tight truncate">
                    {{ $shortName }}
                </span>
            </div>
        @endforeach
    </div>
</div>

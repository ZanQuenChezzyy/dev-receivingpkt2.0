<div class="space-y-4 animate-pulse" aria-busy="true" aria-label="Memuat ringkasan data">
    {{-- Skeleton Bento Card Utama --}}
    <div class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="space-y-1.5">
                <div class="h-3 w-36 rounded-full bg-slate-200 dark:bg-white/[0.08]"></div>
                <div class="h-5 w-52 rounded-lg bg-slate-200 dark:bg-white/[0.1]"></div>
            </div>
            <div class="h-6 w-60 rounded-full bg-slate-100 dark:bg-white/[0.06]"></div>
        </div>

        {{-- Skeleton 4 Kartu Ringkasan Utama --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="rounded-2xl p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl bg-slate-200 dark:bg-white/[0.08]"></div>
                            <div class="h-3 w-24 rounded bg-slate-200 dark:bg-white/[0.08]"></div>
                        </div>
                        <div class="h-5 w-12 rounded-full bg-slate-200/80 dark:bg-white/[0.06]"></div>
                    </div>
                    <div class="h-7 w-28 rounded-lg bg-slate-200 dark:bg-white/[0.1]"></div>
                    <div class="pt-2 border-t border-black/[0.05] dark:border-white/[0.06]">
                        <div class="h-3 w-36 rounded bg-slate-200/70 dark:bg-white/[0.06]"></div>
                    </div>
                </div>
            @endfor
        </div>

        {{-- Skeleton 4 Kartu Zona Aging --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @for ($j = 0; $j < 4; $j++)
                <div class="rounded-2xl p-3.5 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="h-3 w-28 rounded bg-slate-200 dark:bg-white/[0.08]"></div>
                        <div class="h-4 w-12 rounded-full bg-slate-200/80 dark:bg-white/[0.06]"></div>
                    </div>
                    <div class="flex items-baseline justify-between">
                        <div class="h-6 w-16 rounded bg-slate-200 dark:bg-white/[0.1]"></div>
                        <div class="h-4 w-20 rounded bg-slate-200/80 dark:bg-white/[0.08]"></div>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-slate-200/70 dark:bg-white/[0.06]"></div>
                </div>
            @endfor
        </div>
    </div>

    {{-- Skeleton Rekap per Unit Peminta --}}
    <div class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
            <div class="h-4 w-44 rounded bg-slate-200 dark:bg-white/[0.1]"></div>
            <div class="h-5 w-24 rounded-full bg-slate-100 dark:bg-white/[0.06]"></div>
        </div>
        <div class="space-y-2.5 pt-1">
            @for ($r = 0; $r < 4; $r++)
                <div class="grid grid-cols-6 gap-3">
                    <div class="col-span-2 h-4 rounded bg-slate-200 dark:bg-white/[0.08]"></div>
                    <div class="h-4 rounded bg-slate-100 dark:bg-white/[0.06]"></div>
                    <div class="h-4 rounded bg-slate-100 dark:bg-white/[0.06]"></div>
                    <div class="h-4 rounded bg-slate-200 dark:bg-white/[0.08]"></div>
                    <div class="h-4 rounded bg-slate-100 dark:bg-white/[0.06]"></div>
                </div>
            @endfor
        </div>
    </div>
</div>

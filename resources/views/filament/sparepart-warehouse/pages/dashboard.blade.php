<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-slate-900 p-6 shadow-xs">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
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
            </div>
        </div>
    </div>
</x-filament-panels::page>

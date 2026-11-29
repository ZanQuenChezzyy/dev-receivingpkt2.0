@php
    $isImpersonating = \App\Services\UserImpersonationService::isImpersonating();
    $currentUser = auth()->user();
    $impersonatorName = \App\Services\UserImpersonationService::impersonatorName() ?? 'Developer';
    $primaryRole = null;

    if ($isImpersonating && $currentUser instanceof \App\Models\User) {
        try {
            $primaryRole = $currentUser->getRoleNames()->first();
        } catch (\Throwable) {
            $primaryRole = null;
        }
    }
@endphp

@if ($isImpersonating && $currentUser instanceof \App\Models\User)
    <div
        role="status"
        aria-live="polite"
        class="fixed bottom-20 lg:bottom-5 left-1/2 -translate-x-1/2 z-[99990] w-[calc(100%-1.5rem)] max-w-xl pointer-events-auto"
    >
        <div class="rounded-2xl bg-[#151B24]/95 dark:bg-[#0E1520]/95 text-white border border-[#F47920]/45 shadow-[0_20px_50px_-12px_rgba(0,0,0,0.65)] backdrop-blur-md px-3.5 py-2.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="relative flex h-2.5 w-2.5 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F47920] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#F47920]"></span>
                </span>

                <div class="flex flex-col min-w-0 leading-tight">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-orange-300">
                            Mode Impersonate
                        </span>
                        @if ($primaryRole)
                            <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[9px] font-semibold bg-white/10 text-slate-200">
                                {{ $primaryRole }}
                            </span>
                        @endif
                    </div>
                    <span class="text-xs text-slate-200 truncate mt-0.5">
                        Masuk sebagai <strong class="font-bold text-white">{{ $currentUser->name }}</strong>
                        <span class="hidden sm:inline text-slate-400">&bull; Asal: {{ $impersonatorName }}</span>
                    </span>
                </div>
            </div>

            <form
                id="pkt-leave-impersonation-form"
                method="POST"
                action="{{ route('filament.admin.impersonate.leave') }}"
                class="shrink-0"
            >
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F47920] hover:bg-[#e06a14] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer"
                >
                    <x-heroicon-m-arrow-left-start-on-rectangle class="w-3.5 h-3.5 shrink-0" />
                    <span>Kembali</span>
                </button>
            </form>
        </div>
    </div>
@endif

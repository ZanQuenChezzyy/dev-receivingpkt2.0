@php
    $currentUser = auth()->user();
    $portalService = app(\App\Services\PortalAccessService::class);
    $showSwitcher = $currentUser instanceof \App\Models\User && $portalService->shouldShowPortalSwitcher($currentUser);
    $portals = $showSwitcher ? $portalService->accessiblePortals($currentUser) : [];
    $activePortal = collect($portals)->firstWhere('is_current', true) ?? ($portals[0] ?? null);
    $otherPendingTotal = collect($portals)
        ->where('is_current', false)
        ->sum(fn (array $p): int => (int) ($p['pending_badge'] ?? 0));
@endphp

@if ($showSwitcher && $activePortal)
    <div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" class="pkt-portal-switcher-wrap relative ml-1.5 sm:ml-2 2xl:ml-3 shrink-0 z-50">
        <button
            type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            class="relative inline-flex items-center justify-center gap-1 sm:gap-1.5 h-9 w-9 sm:h-auto sm:w-auto sm:px-2.5 sm:py-1.5 2xl:px-3 rounded-full text-xs font-bold border border-slate-200/90 dark:border-white/15 bg-slate-100/90 dark:bg-white/10 text-slate-800 dark:text-slate-100 hover:border-[#F47920]/50 hover:text-[#F47920] dark:hover:text-[#F47920] transition-all cursor-pointer shadow-xs"
            title="Pindah Portal: {{ $activePortal['short_label'] }}"
            aria-label="Pindah Portal ({{ $activePortal['short_label'] }})"
        >
            {{-- Mobile (< sm): Compact icon switcher agar topbar & avatar tidak terpotong --}}
            <svg class="w-4 h-4 sm:hidden text-[#F47920] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
            </svg>
            @if ($otherPendingTotal > 0)
                <span class="sm:hidden absolute -top-1 -right-1 min-w-[16px] h-4 px-1 inline-flex items-center justify-center text-[9px] font-extrabold rounded-full bg-[#B42318] text-white leading-none">
                    {{ $otherPendingTotal }}
                </span>
            @endif

            {{-- Tablet & Desktop (>= sm): Full portal pill --}}
            <span class="hidden sm:inline-block w-2 h-2 rounded-full bg-[#F47920] shrink-0"></span>
            <span class="hidden 2xl:inline text-[11px] font-semibold text-slate-500 dark:text-slate-400">Portal:</span>
            <span class="hidden sm:inline truncate max-w-[80px] xl:max-w-[100px] 2xl:max-w-[150px]">{{ $activePortal['short_label'] }}</span>
            @if ($otherPendingTotal > 0)
                <span class="hidden sm:inline-flex px-1.5 py-0.5 text-[10px] font-extrabold rounded-full bg-[#B42318] text-white leading-none">
                    {{ $otherPendingTotal }}
                </span>
            @endif
            <svg :class="{ 'rotate-180': open }" class="hidden sm:block w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div
            x-show="open"
            x-cloak
            style="display: none;"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            class="fixed inset-x-3 top-[4.25rem] sm:absolute sm:inset-x-auto sm:left-0 sm:top-auto sm:mt-2 sm:w-72 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/15 shadow-2xl p-2 z-[200]"
        >
            <div class="px-2.5 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                Pindah Portal Departemen PP&amp;P
            </div>

            <div class="flex flex-col gap-1">
                @foreach ($portals as $portal)
                    <a
                        href="{{ $portal['url'] }}"
                        class="flex items-start justify-between gap-2.5 px-3 py-2.5 rounded-xl transition-colors {{ $portal['is_current'] ? 'bg-[#0054A6]/10 dark:bg-[#0054A6]/25 text-[#0054A6] dark:text-sky-300' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/10' }}"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 text-xs font-bold">
                                <span>{{ $portal['label'] }}</span>
                                @if ($portal['is_current'])
                                    <span class="px-1.5 py-0.5 text-[9px] font-extrabold uppercase rounded-full bg-[#0054A6] text-white">Aktif</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                                {{ $portal['description'] }}
                            </p>
                        </div>

                        @if (! empty($portal['pending_badge']))
                            <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-[#B42318] text-white shrink-0" title="Menunggu persetujuan">
                                {{ $portal['pending_badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="mt-1.5 pt-1.5 border-t border-slate-200/80 dark:border-white/10">
                <a
                    href="{{ route('home') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10 transition-colors"
                >
                    <span>Beranda Utama Departemen PP&amp;P</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
@endif

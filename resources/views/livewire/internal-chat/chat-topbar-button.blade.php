<div wire:poll.visible.15s="refreshUnreadCount" class="relative flex items-center">
    <button
        type="button"
        x-on:click="$dispatch('open-internal-chat')"
        title="Chat Internal"
        aria-label="Buka Chat Internal"
        class="pkt-topbar-chat-btn relative inline-flex items-center justify-center w-9 h-9 rounded-full text-slate-600 dark:text-slate-300 hover:text-[#0054A6] dark:hover:text-white hover:bg-slate-100/90 dark:hover:bg-white/[0.08] border border-transparent hover:border-slate-200/80 dark:hover:border-white/[0.1] transition-all duration-150 hover:scale-105 active:scale-90 cursor-pointer"
    >
        <span
            wire:key="topbar-chat-icon-{{ $unreadCount }}"
            class="{{ $unreadCount > 0 ? 'pkt-chat-icon-nudge inline-flex' : 'inline-flex' }}"
        >
            <x-heroicon-o-chat-bubble-left-right class="w-5 h-5" />
        </span>

        @if ($unreadCount > 0)
            <span class="pointer-events-none absolute -top-0.5 -right-0.5 flex items-center justify-center min-w-[1.125rem] h-[1.125rem]">
                <span class="pkt-chat-badge-halo absolute inset-0 rounded-full bg-[#F47920]"></span>
                <span
                    wire:key="topbar-chat-badge-{{ $unreadCount }}"
                    class="pkt-chat-badge-pop relative min-w-[1.125rem] h-[1.125rem] px-1 rounded-full bg-[#F47920] text-white text-[10px] font-bold leading-none flex items-center justify-center ring-2 ring-white dark:ring-[#151B24] tabular-nums shadow-xs"
                >
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            </span>
        @endif
    </button>
</div>

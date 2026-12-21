<div
    x-data="{
        lastTypingPingAt: 0,
        scrollToBottom(smooth = true) {
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                if (!container) {
                    return;
                }
                if (smooth && typeof container.scrollTo === 'function') {
                    container.scrollTo({ top: container.scrollHeight, behavior: 'smooth' });
                } else {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },
        handleTypingInput(val) {
            const trimmed = String(val || '').trim();
            if (trimmed === '') {
                this.lastTypingPingAt = 0;
                $wire.stopTyping();
                return;
            }
            const now = Date.now();
            if (now - this.lastTypingPingAt >= 2500) {
                this.lastTypingPingAt = now;
                $wire.notifyTyping();
            }
        }
    }"
    x-on:internal-chat-scroll-bottom.window="scrollToBottom(true)"
    x-on:internal-chat-message-sent.window="lastTypingPingAt = 0; scrollToBottom(true); $nextTick(() => { $refs.messageInput?.focus(); })"
    x-on:keydown.escape.window="if ($wire.isOpen) { $wire.closeChat(); }"
>
    @if ($isOpen && $currentUser)
        <div
            wire:poll.visible.2500ms="pollActive"
            class="fixed inset-0 z-[65] flex {{ $isExpanded ? 'items-center justify-center p-2 sm:p-4' : 'justify-end' }}"
            role="dialog"
            aria-modal="true"
            aria-label="Chat Internal"
        >
            {{-- Backdrop --}}
            <div
                class="pkt-chat-backdrop-in fixed inset-0 bg-slate-950/45 backdrop-blur-[2px]"
                wire:click="closeChat"
            ></div>

            {{-- Panel Chat --}}
            <div
                class="pkt-chat-panel-in {{ $isExpanded ? 'pkt-chat-panel-expanded' : 'pkt-chat-panel-slide' }} relative z-10 flex flex-col bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] shadow-2xl overflow-hidden transition-all duration-300 ease-out {{ $isExpanded ? 'w-full max-w-6xl h-[94vh] sm:h-[88vh] rounded-2xl' : 'w-full max-w-full sm:max-w-[780px] h-full sm:h-[100dvh]' }}"
            >
                {{-- Top Header Bar --}}
                <div class="shrink-0 px-4 py-3 border-b border-black/[0.06] dark:border-white/[0.08] bg-slate-50/90 dark:bg-[#10151D] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-[#0054A6]/12 dark:bg-[#0054A6]/25 text-[#0054A6] dark:text-sky-300 flex items-center justify-center shrink-0">
                            <x-heroicon-o-chat-bubble-left-right class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-[#10141A] dark:text-white truncate">Chat Internal</h2>
                                @if ($totalUnread > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-[#F47920] text-white text-[10px] font-bold leading-none tabular-nums">
                                        {{ $totalUnread > 99 ? '99+' : $totalUnread }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                Pesan pribadi antar pengguna lintas portal
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            type="button"
                            wire:click="toggleExpand"
                            title="{{ $isExpanded ? 'Kecilkan jendela' : 'Perbesar jendela' }}"
                            aria-label="{{ $isExpanded ? 'Kecilkan jendela chat' : 'Perbesar jendela chat' }}"
                            class="hidden sm:inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-[#10141A] dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-white/[0.08] transition-colors cursor-pointer"
                        >
                            @if ($isExpanded)
                                <x-heroicon-o-arrows-pointing-in class="w-4 h-4" />
                            @else
                                <x-heroicon-o-arrows-pointing-out class="w-4 h-4" />
                            @endif
                        </button>

                        <button
                            type="button"
                            wire:click="closeChat"
                            title="Tutup chat"
                            aria-label="Tutup chat"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors cursor-pointer"
                        >
                            <x-heroicon-m-x-mark class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                @if (! $hasTables)
                    <div class="flex-1 flex items-center justify-center p-6 text-center">
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            Tabel chat internal belum tersedia. Silakan jalankan migrasi database terlebih dahulu.
                        </p>
                    </div>
                @else
                    {{-- Split Workspace: Sidebar Daftar Chat & Ruang Percakapan --}}
                    <div class="flex-1 flex min-h-0 overflow-hidden">
                        {{-- Panel Kiri: Daftar Percakapan + Pengguna Aktif --}}
                        <aside class="{{ $activeConversation ? 'hidden sm:flex' : 'flex' }} w-full sm:w-72 md:w-80 shrink-0 flex-col border-r border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                            <div class="p-3 border-b border-black/[0.05] dark:border-white/[0.06]">
                                <div class="relative">
                                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        type="text"
                                        wire:model.live.debounce.300ms="search"
                                        placeholder="Cari nama, NPK, atau role..."
                                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-100/90 dark:bg-white/[0.06] border border-transparent focus:border-[#0054A6] dark:focus:border-sky-400 focus:bg-white dark:focus:bg-[#10151D] text-[#10141A] dark:text-white placeholder:text-slate-400 focus:outline-none transition-colors"
                                    />
                                </div>
                            </div>

                            <div class="flex-1 overflow-y-auto divide-y divide-black/[0.04] dark:divide-white/[0.05]">
                                {{-- Percakapan Terbaru --}}
                                @if ($conversations->isNotEmpty())
                                    <div class="py-1.5">
                                        <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                            Percakapan Terbaru
                                        </div>

                                        @foreach ($conversations as $conv)
                                            @php
                                                $participant = $conv->otherParticipant((int) $currentUser->id);
                                                if (! $participant) {
                                                    continue;
                                                }
                                                $isSelected = $activeConversation && $activeConversation->id === $conv->id;
                                                $convUnread = (int) ($conv->unread_count ?? 0);
                                                $isOnline = $participant->isOnline();
                                                $lastMsg = $conv->lastMessage;
                                                $previewText = 'Belum ada pesan';
                                                if ($lastMsg) {
                                                    if ($lastMsg->trashed()) {
                                                        $previewText = 'Pesan ini telah dihapus';
                                                    } elseif (filled($lastMsg->body)) {
                                                        $previewText = $lastMsg->body;
                                                    } elseif (filled($lastMsg->attachment_name)) {
                                                        $previewText = $lastMsg->hasExpiredAttachment()
                                                            ? 'Lampiran telah dihapus otomatis'
                                                            : 'Lampiran: '.$lastMsg->attachment_name;
                                                    }
                                                    if ((int) $lastMsg->sender_id === (int) $currentUser->id && ! $lastMsg->trashed()) {
                                                        $previewText = 'Anda: '.$previewText;
                                                    }
                                                }
                                                $avatar = $participant->getFilamentAvatarUrl();
                                                $initials = strtoupper(substr(trim($participant->name), 0, 1));
                                            @endphp
                                            <button
                                                type="button"
                                                wire:key="conv-{{ $conv->id }}"
                                                wire:click="selectConversation({{ $conv->id }})"
                                                class="w-full px-3.5 py-2.5 flex items-center gap-3 text-left transition-all duration-150 active:scale-[0.99] cursor-pointer {{ $isSelected ? 'bg-[#0054A6]/10 dark:bg-[#0054A6]/20' : 'hover:bg-slate-50 dark:hover:bg-white/[0.04]' }}"
                                            >
                                                <div class="relative shrink-0">
                                                    @if ($avatar)
                                                        <img src="{{ $avatar }}" alt="{{ $participant->name }}" class="w-10 h-10 rounded-full object-cover ring-1 ring-black/[0.06] dark:ring-white/[0.1]" />
                                                    @else
                                                        <div class="w-10 h-10 rounded-full bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 font-bold text-sm flex items-center justify-center">
                                                            {{ $initials }}
                                                        </div>
                                                    @endif
                                                    @if ($isOnline)
                                                        <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]" title="Online"></span>
                                                    @endif
                                                </div>

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="text-xs font-semibold text-[#10141A] dark:text-white truncate">
                                                            {{ $participant->name }}
                                                        </span>
                                                        @if ($conv->last_message_at)
                                                            <span class="text-[10px] text-slate-400 shrink-0 tabular-nums">
                                                                {{ $conv->last_message_at->timezone('Asia/Makassar')->isToday() ? $conv->last_message_at->timezone('Asia/Makassar')->format('H:i') : $conv->last_message_at->timezone('Asia/Makassar')->format('d/m') }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="flex items-center justify-between gap-2 mt-0.5">
                                                        <p class="text-[11px] truncate {{ $convUnread > 0 ? 'font-semibold text-[#10141A] dark:text-slate-100' : 'text-slate-500 dark:text-slate-400' }}">
                                                            {{ $previewText }}
                                                        </p>
                                                        @if ($convUnread > 0)
                                                            <span
                                                                wire:key="conv-unread-{{ $conv->id }}-{{ $convUnread }}"
                                                                class="pkt-chat-badge-pop min-w-[1.125rem] h-[1.125rem] px-1 rounded-full bg-[#F47920] text-white text-[10px] font-bold flex items-center justify-center shrink-0 tabular-nums"
                                                            >
                                                                {{ $convUnread > 99 ? '99+' : $convUnread }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Daftar Pengguna Aktif untuk Mulai Chat Baru --}}
                                <div class="py-1.5">
                                    <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                        Mulai Chat Baru
                                    </div>

                                    @forelse ($availableUsers as $member)
                                        @php
                                            $memberAvatar = $member->getFilamentAvatarUrl();
                                            $memberInitial = strtoupper(substr(trim($member->name), 0, 1));
                                            $memberRole = $member->roles->first()?->name;
                                            $memberOnline = $member->isOnline();
                                        @endphp
                                        <button
                                            type="button"
                                            wire:key="user-{{ $member->id }}"
                                            wire:click="startChatWith({{ $member->id }})"
                                            class="w-full px-3.5 py-2 flex items-center gap-3 text-left hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors cursor-pointer"
                                        >
                                            <div class="relative shrink-0">
                                                @if ($memberAvatar)
                                                    <img src="{{ $memberAvatar }}" alt="{{ $member->name }}" class="w-9 h-9 rounded-full object-cover ring-1 ring-black/[0.06] dark:ring-white/[0.1]" />
                                                @else
                                                    <div class="w-9 h-9 rounded-full bg-slate-200/80 dark:bg-white/[0.1] text-slate-600 dark:text-slate-300 font-bold text-xs flex items-center justify-center">
                                                        {{ $memberInitial }}
                                                    </div>
                                                @endif
                                                @if ($memberOnline)
                                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]" title="Online"></span>
                                                @endif
                                            </div>

                                            <div class="flex-1 min-w-0">
                                                <div class="text-xs font-semibold text-[#10141A] dark:text-white truncate">
                                                    {{ $member->name }}
                                                </div>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                                    {{ $memberRole ?? 'Pengguna' }}{{ $member->npk ? ' • '.$member->npk : '' }}
                                                </div>
                                            </div>
                                        </button>
                                    @empty
                                        <div class="px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                            {{ $search !== '' ? 'Pengguna tidak ditemukan.' : 'Semua pengguna aktif sudah ada di daftar percakapan.' }}
                                        </div>
                                    @endforelse

                                    {{-- Indikator Lawan Bicara Sedang Mengetik --}}
                                    @if ($isOtherTyping)
                                        <div wire:key="typing-indicator-{{ $activeConversation->id }}" class="flex items-end gap-1.5 justify-start pkt-chat-msg-other">
                                            <div class="px-3.5 py-2.5 rounded-2xl rounded-bl-md bg-white dark:bg-[#1B222D] border border-black/[0.05] dark:border-white/[0.06] shadow-2xs inline-flex items-center gap-2">
                                                <span class="pkt-typing-wave" aria-label="{{ $otherUser->name }} sedang mengetik">
                                                    <span></span><span></span><span></span>
                                                </span>
                                                <span class="text-[11px] text-slate-400 dark:text-slate-400 font-medium">mengetik...</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </aside>

                        {{-- Panel Kanan: Ruang Percakapan Aktif --}}
                        <section class="{{ $activeConversation ? 'flex' : 'hidden sm:flex' }} flex-1 flex-col min-w-0 min-h-0 bg-slate-50/50 dark:bg-[#0F141C]">
                            @if ($activeConversation && $otherUser)
                                @php
                                    $otherAvatar = $otherUser->getFilamentAvatarUrl();
                                    $otherInitial = strtoupper(substr(trim($otherUser->name), 0, 1));
                                    $otherRole = $otherUser->roles->first()?->name;
                                    $otherOnline = $otherUser->isOnline();
                                @endphp

                                {{-- Header Lawan Bicara --}}
                                <div class="shrink-0 px-3.5 py-2.5 bg-white dark:bg-[#151B24] border-b border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <button
                                            type="button"
                                            wire:click="backToList"
                                            aria-label="Kembali ke daftar chat"
                                            class="sm:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-white/[0.08] cursor-pointer"
                                        >
                                            <x-heroicon-m-arrow-left class="w-4 h-4" />
                                        </button>

                                        <div class="relative shrink-0">
                                            @if ($otherAvatar)
                                                <img src="{{ $otherAvatar }}" alt="{{ $otherUser->name }}" class="w-9 h-9 rounded-full object-cover ring-1 ring-black/[0.06] dark:ring-white/[0.1]" />
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 font-bold text-xs flex items-center justify-center">
                                                    {{ $otherInitial }}
                                                </div>
                                            @endif
                                            @if ($otherOnline)
                                                <span class="absolute bottom-0 right-0 flex h-2.5 w-2.5">
                                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]"></span>
                                                </span>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            <div class="text-xs sm:text-sm font-bold text-[#10141A] dark:text-white truncate">
                                                {{ $otherUser->name }}
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                                @if ($isOtherTyping)
                                                    <span class="pkt-chat-typing-label inline-flex items-center gap-1 text-[#0054A6] dark:text-sky-400 font-semibold">
                                                        Sedang mengetik
                                                        <span class="pkt-typing-dots-inline" aria-hidden="true"><span></span><span></span><span></span></span>
                                                    </span>
                                                @else
                                                    <span class="{{ $otherOnline ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : '' }}">
                                                        {{ $otherOnline ? 'Online' : 'Offline' }}
                                                    </span>
                                                    @if ($otherRole)
                                                        <span>•</span>
                                                        <span class="truncate">{{ $otherRole }}</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    @if ($otherUserProfileUrl)
                                        <a
                                            href="{{ $otherUserProfileUrl }}"
                                            wire:navigate
                                            x-on:click="$wire.closeChat()"
                                            class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:text-[#0054A6] dark:hover:text-white bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.1] transition-colors"
                                        >
                                            <x-heroicon-o-user class="w-3.5 h-3.5" />
                                            <span>Profil</span>
                                        </a>
                                    @endif
                                </div>

                                {{-- Area Pesan --}}
                                <div
                                    x-ref="messagesContainer"
                                    class="flex-1 overflow-y-auto px-3.5 py-4 space-y-2.5 min-h-0"
                                >
                                    @if ($hasOlderMessages)
                                        <div class="flex justify-center pb-2">
                                            <button
                                                type="button"
                                                wire:click="loadOlderMessages"
                                                class="px-3 py-1 rounded-full text-[11px] font-semibold bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/[0.08] transition-colors cursor-pointer"
                                            >
                                                Muat pesan sebelumnya
                                            </button>
                                        </div>
                                    @endif

                                    @php
                                        $lastDateKey = null;
                                    @endphp

                                    @forelse ($messages as $message)
                                        @php
                                            $localCreatedAt = $message->created_at?->timezone('Asia/Makassar');
                                            $dateKey = $localCreatedAt?->toDateString();
                                            $isMine = (int) $message->sender_id === (int) $currentUser->id;
                                            $isReadByOther = $isMine && $message->id <= $otherLastReadMessageId;
                                            $hasActiveAttachment = $message->hasActiveAttachment();
                                            $hasExpiredAttachment = $message->hasExpiredAttachment();
                                            $replyTarget = $message->replyTo;
                                            $dateLabel = '';
                                            if ($localCreatedAt) {
                                                if ($localCreatedAt->isToday()) {
                                                    $dateLabel = 'Hari ini';
                                                } elseif ($localCreatedAt->isYesterday()) {
                                                    $dateLabel = 'Kemarin';
                                                } else {
                                                    $dateLabel = $localCreatedAt->translatedFormat('d M Y');
                                                }
                                            }
                                        @endphp

                                        @if ($dateKey && $dateKey !== $lastDateKey)
                                            @php $lastDateKey = $dateKey; @endphp
                                            <div class="flex justify-center my-2">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200/75 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300">
                                                    {{ $dateLabel }}
                                                </span>
                                            </div>
                                        @endif

                                        <div
                                            wire:key="chat-msg-{{ $message->id }}"
                                            class="group flex items-end gap-1.5 {{ $isMine ? 'justify-end pkt-chat-msg-mine' : 'justify-start pkt-chat-msg-other' }}"
                                        >
                                            @if ($isMine && ! $message->trashed())
                                                <div class="opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity flex items-center gap-0.5 mb-1">
                                                    <button
                                                        type="button"
                                                        wire:click="setReplyTo({{ $message->id }})"
                                                        title="Balas pesan"
                                                        class="p-1 rounded-md text-slate-400 hover:text-[#0054A6] dark:hover:text-sky-300 hover:bg-slate-200/70 dark:hover:bg-white/[0.08] cursor-pointer"
                                                    >
                                                        <x-heroicon-o-arrow-uturn-left class="w-3.5 h-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="deleteMessage({{ $message->id }})"
                                                        wire:confirm="Hapus pesan ini?"
                                                        title="Hapus pesan"
                                                        class="p-1 rounded-md text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 cursor-pointer"
                                                    >
                                                        <x-heroicon-o-trash class="w-3.5 h-3.5" />
                                                    </button>
                                                </div>
                                            @endif

                                            <div class="max-w-[82%] sm:max-w-[74%] rounded-2xl px-3.5 py-2 shadow-2xs {{ $isMine ? 'bg-[#0054A6] text-white rounded-br-md' : 'bg-white dark:bg-[#1B222D] text-[#10141A] dark:text-slate-100 border border-black/[0.05] dark:border-white/[0.06] rounded-bl-md' }}">
                                                @if ($message->trashed())
                                                    <p class="text-xs italic {{ $isMine ? 'text-white/75' : 'text-slate-400 dark:text-slate-500' }}">
                                                        Pesan ini telah dihapus
                                                    </p>
                                                @else
                                                    {{-- Quote Reply --}}
                                                    @if ($replyTarget)
                                                        <div class="mb-1.5 px-2.5 py-1.5 rounded-lg border-l-2 text-[11px] {{ $isMine ? 'bg-white/15 border-white/70 text-white/90' : 'bg-slate-100 dark:bg-white/[0.06] border-[#0054A6] text-slate-600 dark:text-slate-300' }}">
                                                            <div class="font-bold truncate">
                                                                {{ (int) $replyTarget->sender_id === (int) $currentUser->id ? 'Anda' : ($replyTarget->sender?->name ?? 'Pengguna') }}
                                                            </div>
                                                            <div class="truncate">
                                                                @if ($replyTarget->trashed())
                                                                    Pesan ini telah dihapus
                                                                @elseif (filled($replyTarget->body))
                                                                    {{ \Illuminate\Support\Str::limit($replyTarget->body, 90) }}
                                                                @elseif (filled($replyTarget->attachment_name))
                                                                    Lampiran: {{ $replyTarget->attachment_name }}
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif

                                                    {{-- Lampiran Aktif --}}
                                                    @if ($hasActiveAttachment)
                                                        @php
                                                            $attachmentUrl = route('internal-chat.attachments.show', ['message' => $message->id]);
                                                            $downloadUrl = route('internal-chat.attachments.show', ['message' => $message->id, 'download' => 1]);
                                                            $expiresAtLocal = $message->attachment_expires_at?->timezone('Asia/Makassar');
                                                            $remainingMinutes = $expiresAtLocal ? max(1, (int) ceil(now()->diffInSeconds($message->attachment_expires_at, false) / 60)) : null;
                                                        @endphp
                                                        <div class="mb-1.5 space-y-1">
                                                            @if ($message->isImageAttachment())
                                                                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border {{ $isMine ? 'border-white/20' : 'border-black/[0.08] dark:border-white/[0.1]' }}">
                                                                    <img src="{{ $attachmentUrl }}" alt="{{ $message->attachment_name }}" class="max-h-56 w-auto object-cover" loading="lazy" />
                                                                </a>
                                                            @else
                                                                <a
                                                                    href="{{ $downloadUrl }}"
                                                                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl border transition-colors {{ $isMine ? 'bg-white/15 border-white/20 hover:bg-white/20 text-white' : 'bg-slate-50 dark:bg-white/[0.05] border-black/[0.07] dark:border-white/[0.08] hover:bg-slate-100 dark:hover:bg-white/[0.1] text-[#10141A] dark:text-slate-100' }}"
                                                                >
                                                                    <x-heroicon-o-document-arrow-down class="w-5 h-5 shrink-0" />
                                                                    <div class="min-w-0 flex-1">
                                                                        <div class="text-xs font-semibold truncate">{{ $message->attachment_name }}</div>
                                                                        <div class="text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-500 dark:text-slate-400' }}">{{ $message->formattedAttachmentSize() }}</div>
                                                                    </div>
                                                                </a>
                                                            @endif

                                                            @if ($expiresAtLocal && $remainingMinutes !== null)
                                                                <div class="text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-500 dark:text-slate-400' }}">
                                                                    Tersedia s/d {{ $expiresAtLocal->format('H:i') }} ({{ $remainingMinutes }} menit lagi, terhapus otomatis)
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @elseif ($hasExpiredAttachment)
                                                        <div class="mb-1.5 px-2.5 py-1.5 rounded-lg text-[11px] flex items-center gap-1.5 {{ $isMine ? 'bg-white/10 text-white/80' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-500 dark:text-slate-400' }}">
                                                            <x-heroicon-o-clock class="w-3.5 h-3.5 shrink-0" />
                                                            <span>Lampiran {{ $message->attachment_name }} telah dihapus otomatis setelah 30 menit</span>
                                                        </div>
                                                    @endif

                                                    {{-- Isi Teks --}}
                                                    @if (filled($message->body))
                                                        <p class="text-[13px] leading-relaxed whitespace-pre-wrap break-words">{{ $message->body }}</p>
                                                    @endif
                                                @endif

                                                {{-- Waktu & Status Baca --}}
                                                <div class="mt-1 flex items-center justify-end gap-1 text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-400' }} tabular-nums">
                                                    <span>{{ $localCreatedAt?->format('H:i') }}</span>
                                                    @if ($isMine && ! $message->trashed())
                                                        @if ($isReadByOther)
                                                            <span
                                                                wire:key="receipt-{{ $message->id }}-read"
                                                                title="Dibaca"
                                                                class="pkt-chat-check-read inline-block text-sky-200 font-bold tracking-tighter"
                                                            >✓✓</span>
                                                        @else
                                                            <span
                                                                wire:key="receipt-{{ $message->id }}-sent"
                                                                title="Terkirim"
                                                                class="pkt-chat-check-sent inline-block font-bold"
                                                            >✓</span>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>

                                            @if (! $isMine && ! $message->trashed())
                                                <div class="opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity flex items-center mb-1">
                                                    <button
                                                        type="button"
                                                        wire:click="setReplyTo({{ $message->id }})"
                                                        title="Balas pesan"
                                                        class="p-1 rounded-md text-slate-400 hover:text-[#0054A6] dark:hover:text-sky-300 hover:bg-slate-200/70 dark:hover:bg-white/[0.08] cursor-pointer"
                                                    >
                                                        <x-heroicon-o-arrow-uturn-left class="w-3.5 h-3.5" />
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="h-full flex flex-col items-center justify-center text-center py-10 px-4">
                                            <div class="w-12 h-12 rounded-2xl bg-[#0054A6]/10 dark:bg-sky-500/15 text-[#0054A6] dark:text-sky-300 flex items-center justify-center mb-3">
                                                <x-heroicon-o-chat-bubble-oval-left-ellipsis class="w-6 h-6" />
                                            </div>
                                            <p class="text-sm font-semibold text-[#10141A] dark:text-white">
                                                Mulai percakapan dengan {{ $otherUser->name }}
                                            </p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-xs">
                                                Kirim pesan teks atau lampiran dokumen untuk koordinasi kerja.
                                            </p>
                                        </div>
                                    @endforelse

                                    {{-- Indikator Lawan Bicara Sedang Mengetik --}}
                                    @if ($isOtherTyping)
                                        <div wire:key="typing-indicator-{{ $activeConversation->id }}" class="flex items-end gap-1.5 justify-start pkt-chat-msg-other">
                                            <div class="px-3.5 py-2.5 rounded-2xl rounded-bl-md bg-white dark:bg-[#1B222D] border border-black/[0.05] dark:border-white/[0.06] shadow-2xs inline-flex items-center gap-2">
                                                <span class="pkt-typing-wave" aria-label="{{ $otherUser->name }} sedang mengetik">
                                                    <span></span><span></span><span></span>
                                                </span>
                                                <span class="text-[11px] text-slate-400 dark:text-slate-400 font-medium">mengetik...</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Composer Input --}}
                                <div class="shrink-0 bg-white dark:bg-[#151B24] border-t border-black/[0.06] dark:border-white/[0.08] p-3 space-y-2">
                                    @if ($feedbackError !== '')
                                        <div class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-300">
                                            {{ $feedbackError }}
                                        </div>
                                    @endif

                                    @error('messageBody')
                                        <div class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</div>
                                    @enderror

                                    @error('attachment')
                                        <div class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</div>
                                    @enderror

                                    @if ($replyToMessage)
                                        <div class="pkt-chat-composer-pill-in px-3 py-2 rounded-xl bg-slate-100 dark:bg-white/[0.06] border-l-2 border-[#0054A6] flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-[#0054A6] dark:text-sky-300 truncate">
                                                    Membalas {{ (int) $replyToMessage->sender_id === (int) $currentUser->id ? 'Anda sendiri' : ($replyToMessage->sender?->name ?? 'Pengguna') }}
                                                </div>
                                                <div class="text-slate-600 dark:text-slate-300 truncate">
                                                    {{ filled($replyToMessage->body) ? \Illuminate\Support\Str::limit($replyToMessage->body, 100) : ('Lampiran: '.$replyToMessage->attachment_name) }}
                                                </div>
                                            </div>
                                            <button type="button" wire:click="cancelReply" class="p-1 rounded-md text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                                                <x-heroicon-m-x-mark class="w-4 h-4" />
                                            </button>
                                        </div>
                                    @endif

                                    @if ($attachment)
                                        <div class="pkt-chat-composer-pill-in px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 flex items-center justify-between gap-2 text-xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <x-heroicon-o-paper-clip class="w-4 h-4 text-amber-600 dark:text-amber-300 shrink-0" />
                                                <span class="font-semibold text-[#10141A] dark:text-white truncate">{{ $attachment->getClientOriginalName() }}</span>
                                            </div>
                                            <button type="button" wire:click="clearAttachment" class="p-1 rounded-md text-slate-400 hover:text-rose-600 cursor-pointer">
                                                <x-heroicon-m-x-mark class="w-4 h-4" />
                                            </button>
                                        </div>
                                    @endif

                                    <div wire:loading wire:target="attachment" class="text-[11px] text-[#0054A6] dark:text-sky-300 font-medium">
                                        Mengunggah lampiran...
                                    </div>

                                    <form wire:submit="sendMessage" class="flex items-end gap-2">
                                        <label
                                            title="Lampirkan file (maks. 10 MB, terhapus otomatis setelah 30 menit)"
                                            class="shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.1] text-slate-600 dark:text-slate-300 cursor-pointer transition-colors"
                                        >
                                            <x-heroicon-o-paper-clip class="w-5 h-5" />
                                            <input
                                                type="file"
                                                wire:model="attachment"
                                                accept=".jpg,.jpeg,.png,.webp,.pdf,.xlsx,.xls,.docx,.csv"
                                                class="hidden"
                                            />
                                        </label>

                                        <textarea
                                            x-ref="messageInput"
                                            wire:model="messageBody"
                                            rows="1"
                                            placeholder="Tulis pesan..."
                                            x-on:input="handleTypingInput($event.target.value)"
                                            x-on:blur="$wire.stopTyping()"
                                            x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }"
                                            class="flex-1 resize-none max-h-32 px-3.5 py-2.5 text-sm rounded-xl bg-slate-100/90 dark:bg-white/[0.06] border border-transparent focus:border-[#0054A6] dark:focus:border-sky-400 focus:bg-white dark:focus:bg-[#10151D] text-[#10141A] dark:text-white placeholder:text-slate-400 focus:outline-none transition-colors"
                                        ></textarea>

                                        <button
                                            type="submit"
                                            wire:loading.attr="disabled"
                                            wire:target="sendMessage,attachment"
                                            aria-label="Kirim pesan"
                                            class="pkt-chat-send-btn group shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[#F47920] hover:bg-[#e06512] disabled:opacity-60 active:scale-90 text-white shadow-xs transition-all duration-150 cursor-pointer"
                                        >
                                            <svg wire:loading wire:target="sendMessage" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                            </svg>
                                            <x-heroicon-m-paper-airplane wire:loading.remove wire:target="sendMessage" class="w-4 h-4 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform duration-150" />
                                        </button>
                                    </form>

                                    <p class="text-[10px] text-slate-400 dark:text-slate-500">
                                        Enter untuk kirim • Shift+Enter baris baru • Lampiran maks. 10 MB dan terhapus otomatis setelah 30 menit.
                                    </p>
                                </div>
                            @else
                                {{-- Empty State (Belum Memilih Percakapan) --}}
                                <div class="flex-1 flex flex-col items-center justify-center p-8 text-center">
                                    <div class="w-14 h-14 rounded-2xl bg-[#0054A6]/10 dark:bg-sky-500/15 text-[#0054A6] dark:text-sky-300 flex items-center justify-center mb-4">
                                        <x-heroicon-o-chat-bubble-left-right class="w-7 h-7" />
                                    </div>
                                    <h3 class="text-base font-bold text-[#10141A] dark:text-white">Pilih Percakapan</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 max-w-sm leading-relaxed">
                                        Pilih pengguna di panel sebelah kiri untuk memulai chat pribadi satu per satu. File lampiran yang dikirim akan terhapus otomatis setelah 30 menit.
                                    </p>
                                </div>
                            @endif
                        </section>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

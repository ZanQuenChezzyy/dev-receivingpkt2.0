@php
    $notifications = $this->getNotifications();
    $unreadNotificationsCount = $this->getUnreadNotificationsCount();
    $hasNotifications = $notifications->count() > 0;
    $isPaginated = $notifications instanceof \Illuminate\Contracts\Pagination\Paginator && $notifications->hasPages();
    $pollingInterval = $this->getPollingInterval();
@endphp

<div class="fi-no-database">
    <x-filament::modal
        close-button
        id="database-notifications"
        slide-over
        sticky-header
        teleport="body"
        width="md"
        class="fi-no-database pkt-notifications-modal"
        :attributes="
            new \Illuminate\View\ComponentAttributeBag([
                'wire:poll.' . $pollingInterval => $pollingInterval ? '' : false,
            ])
        "
    >
        @if ($trigger = $this->getTrigger())
            <x-slot name="trigger">
                {{ $trigger->with(['unreadNotificationsCount' => $unreadNotificationsCount]) }}
            </x-slot>
        @endif

        <x-slot name="header">
            <div class="pkt-no-header-inner w-full">
                <div class="flex flex-col gap-1 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                        Pusat Notifikasi
                    </span>
                    <div class="inline-flex items-center gap-2">
                        <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-[#10141A] dark:text-white leading-tight m-0">
                            {{ __('filament-notifications::database.modal.heading') }}
                        </h2>
                        @if ($unreadNotificationsCount > 0)
                            <span class="pkt-no-count-pill inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full text-[11px] font-extrabold tabular-nums bg-[#F47920] text-white shadow-2xs">
                                {{ $unreadNotificationsCount }}
                            </span>
                        @endif
                    </div>
                </div>

                @if ($hasNotifications)
                    <div class="fi-ac pkt-no-header-actions mt-3 flex flex-wrap items-center gap-2">
                        @if ($unreadNotificationsCount && $this->markAllNotificationsAsReadAction?->isVisible())
                            {{ $this->markAllNotificationsAsReadAction }}
                        @endif

                        @if ($this->clearNotificationsAction?->isVisible())
                            {{ $this->clearNotificationsAction }}
                        @endif
                    </div>
                @endif
            </div>
        </x-slot>

        @if ($hasNotifications)
            <div class="pkt-no-list space-y-2.5">
                @foreach ($notifications as $notification)
                    <div
                        @class([
                            'pkt-no-item',
                            'fi-no-notification-read-ctn pkt-no-item-read' => ! $notification->unread(),
                            'fi-no-notification-unread-ctn pkt-no-item-unread' => $notification->unread(),
                        ])
                    >
                        {{ $this->getNotification($notification)->inline() }}
                    </div>
                @endforeach
            </div>

            @if ($isPaginated)
                <x-slot name="footer">
                    <x-filament::pagination :paginator="$notifications" />
                </x-slot>
            @endif
        @else
            <div class="pkt-no-empty-state">
                <div class="pkt-no-empty-card">
                    <div class="pkt-no-empty-icon">
                        <x-heroicon-o-bell-slash class="w-7 h-7" />
                    </div>
                    <h3 class="text-base font-extrabold tracking-tight text-[#10141A] dark:text-white">
                        {{ __('filament-notifications::database.modal.empty.heading') }}
                    </h3>
                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400 max-w-[260px]">
                        {{ __('filament-notifications::database.modal.empty.description') }}. Aktivitas terbaru dan hadiah badge Anda akan muncul di sini.
                    </p>
                </div>
            </div>
        @endif

        @if ($broadcastChannel = $this->getBroadcastChannel())
            @script
                <script>
                    window.addEventListener('EchoLoaded', () => {
                        window.Echo.private(@js($broadcastChannel)).listen(
                            '.database-notifications.sent',
                            () => {
                                setTimeout(
                                    () => $wire.call('$refresh'),
                                    500,
                                )
                            },
                        )
                    })

                    if (window.Echo) {
                        window.dispatchEvent(new CustomEvent('EchoLoaded'))
                    }
                </script>
            @endscript
        @endif
    </x-filament::modal>
</div>

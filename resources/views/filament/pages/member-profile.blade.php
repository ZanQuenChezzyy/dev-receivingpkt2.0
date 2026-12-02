<x-filament-panels::page>
    @php
        $member = $this->profileUser;
        $isOwnProfile = (int) filament()->auth()->id() === (int) $member->getKey();
        $badgeStyle = $member->resolvedDeveloperBadgeStyle();
        $roleLabel = $member->primaryAnimatedBadgeRole() ?? ($member->roles->first()?->name ?? 'User');
        $avatarUrl = $member->getFilamentAvatarUrl()
            ?? 'https://ui-avatars.com/api/?name='.urlencode($member->name).'&color=FFFFFF&background=F47920';
        $coverUrl = $member->getCoverPhotoUrl();
        $coverPosterUrl = $member->getCoverPosterUrl();
        $coverPreset = $member->cover_preset;
        $profileTitle = filled($member->profile_title) ? trim((string) $member->profile_title) : null;
        $isOnline = $member->isOnline();
        $summary = $this->summaryCounts;
        $feed = $this->activityFeed;
        $badgeProgress = $this->badgeProgress;
        $standing = $this->monthlyStanding;
        $heatmap = $this->activityHeatmap;
        $appreciation = $this->appreciationSummary;

        $unlockedBadges = $member->unlockedExclusiveBadges();
        $exclusiveBadgeOptions = \App\Models\User::exclusiveAnimatedBadgeOptions();
        $totalExclusiveCount = count($exclusiveBadgeOptions);
        $badgeTabUrl = (filament()->getProfileUrl() ?? \App\Filament\Pages\EditProfile::getUrl()).'?tab=gaya-badge';

        // Target Mokondo Coin berikutnya untuk progress bar ringkas di Etalase Badge
        $coinName = (string) ($badgeProgress['coin_name'] ?? \App\Services\BadgeMilestoneService::COIN_NAME);
        $coinBalance = (int) ($badgeProgress['coin_balance'] ?? 0);
        $earnedCoins = (int) ($badgeProgress['earned_coins'] ?? 0);
        $coinsPerActivity = (int) ($badgeProgress['coins_per_activity'] ?? \App\Services\BadgeMilestoneService::COINS_PER_ACTIVITY);

        $nextCoinTarget = null;
        $nextCoinLabel = null;
        if (! $badgeProgress['has_full_access']) {
            if ((int) ($badgeProgress['unclaimed_standard_count'] ?? 0) > 0) {
                $nextCoinTarget = \App\Services\BadgeMilestoneService::EXCLUSIVE_BADGE_COST;
                $nextCoinLabel = 'Badge Eksklusif';
            } elseif ((int) ($badgeProgress['unclaimed_mythic_count'] ?? 0) > 0) {
                $nextCoinTarget = \App\Services\BadgeMilestoneService::MYTHIC_BADGE_COST;
                $nextCoinLabel = 'Badge Tier Tertinggi';
            }
        }
        $nextCoinRemaining = $nextCoinTarget !== null ? max(0, $nextCoinTarget - $coinBalance) : 0;
        $nextActivitiesRemaining = $nextCoinRemaining > 0 ? (int) ceil($nextCoinRemaining / max(1, $coinsPerActivity)) : 0;
        $nextCoinPercent = $nextCoinTarget !== null && $nextCoinTarget > 0
            ? min(100.0, round(($coinBalance / $nextCoinTarget) * 100, 1))
            : 100.0;
    @endphp

    <div
        class="space-y-5"
        x-data="{
            avatarPreviewOpen: false,
            openAvatarPreview() {
                this.avatarPreviewOpen = true;
                document.documentElement.classList.add('overflow-hidden');
            },
            closeAvatarPreview() {
                this.avatarPreviewOpen = false;
                document.documentElement.classList.remove('overflow-hidden');
            },
        }"
        x-on:keydown.escape.window="if (avatarPreviewOpen) closeAvatarPreview()"
        x-on:livewire:navigating.window="closeAvatarPreview()"
    >
        {{-- 1. Hero Profile Banner Card (Cover Photo / Preset Cover + Title + Top Kontributor + Tombol Apresiasi) --}}
        <div class="pkt-fx-scope rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-sm overflow-hidden">
            {{-- Cover Photo / Corporate Preset Cover --}}
            <div class="relative w-full h-36 sm:h-52 overflow-hidden bg-slate-900">
                {!! \App\Support\ProfileRewardCatalog::renderCoverHtml($coverUrl, $coverPreset, 'Foto Sampul '.$member->name, $coverPosterUrl) !!}

                {{-- Top Floating Action Bar --}}
                <div class="absolute top-3.5 left-4 right-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            x-on:click="document.referrer ? window.history.back() : Livewire.navigate('{{ \App\Filament\Pages\MemberDirectory::getUrl() }}')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-black/35 hover:bg-black/55 text-white backdrop-blur-md border border-white/15 transition-colors cursor-pointer"
                        >
                            <x-heroicon-m-arrow-left class="w-3.5 h-3.5" />
                            Kembali
                        </button>
                        <a
                            href="{{ \App\Filament\Pages\MemberDirectory::getUrl() }}"
                            wire:navigate
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-black/35 hover:bg-black/55 text-white backdrop-blur-md border border-white/15 transition-colors"
                        >
                            <x-heroicon-m-user-group class="w-3.5 h-3.5" />
                            Daftar Anggota
                        </a>
                    </div>

                    @if ($isOwnProfile)
                        <a
                            href="{{ filament()->getProfileUrl() ?? \App\Filament\Pages\EditProfile::getUrl() }}"
                            wire:navigate
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#F47920] hover:bg-[#e06512] text-white shadow-sm transition-colors"
                        >
                            <x-heroicon-m-pencil-square class="w-3.5 h-3.5" />
                            Ubah Profil Saya
                        </a>
                    @endif
                </div>
            </div>

            {{-- Identity Strip --}}
            <div class="px-5 sm:px-7 pt-4 pb-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex flex-col sm:flex-row items-center sm:items-center gap-4 sm:gap-5 min-w-0">
                    {{-- Avatar + Online Dot (Klik untuk pratinjau foto profil) --}}
                    <div class="relative shrink-0 -mt-14 sm:-mt-16 z-10">
                        <button
                            type="button"
                            x-on:click="openAvatarPreview()"
                            aria-label="Lihat pratinjau foto profil {{ $member->name }}"
                            title="Klik untuk memperbesar foto profil"
                            class="group/avatar relative block rounded-full cursor-zoom-in focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F47920] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#151B24] transition-transform duration-200 hover:scale-[1.03] active:scale-95"
                        >
                            {!! \App\Support\DeveloperBadgeRenderer::renderAvatar(
                                avatarUrl: $avatarUrl,
                                alt: $member->name,
                                style: $badgeStyle,
                                imgClasses: 'w-24 h-24',
                                size: 'lg',
                                fallbackRingClasses: 'ring-4 ring-white dark:ring-[#151B24] rounded-full shadow-xl',
                            ) !!}
                            <span
                                aria-hidden="true"
                                class="pointer-events-none absolute inset-0 z-10 rounded-full bg-black/35 opacity-0 group-hover/avatar:opacity-100 transition-opacity duration-200 flex items-center justify-center"
                            >
                                <x-heroicon-o-magnifying-glass-plus class="w-6 h-6 text-white drop-shadow" />
                            </span>
                        </button>
                        @if ($isOnline)
                            <span class="pointer-events-none absolute bottom-2 right-2 z-20 flex h-3.5 w-3.5 items-center justify-center" title="Sedang Online">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]"></span>
                            </span>
                        @endif
                    </div>

                    {{-- Name, Roles, Custom Title, Top Kontributor Pill & Contact --}}
                    <div class="flex flex-col items-center sm:items-start text-center sm:text-left min-w-0 gap-1.5">
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-[#10141A] dark:text-white tracking-tight leading-tight">
                                {{ $member->name }}
                            </h1>
                            {!! \App\Support\DeveloperBadgeRenderer::renderUserRoles($member, 'md') !!}

                            @if ($standing['is_last_month_champion'] && $standing['last_month_top'])
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 shadow-2xs">
                                    <svg class="w-3.5 h-3.5 text-amber-500 dark:text-amber-300 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 18h18v2H3v-2zm0-2L1.5 7l5.25 3.5L12 4l5.25 6.5L22.5 7 21 16H3z" /></svg>
                                    Top Kontributor {{ $standing['last_month_top']['month_label'] }}
                                </span>
                            @endif
                        </div>

                        @if ($profileTitle)
                            <div class="text-xs sm:text-sm font-semibold text-[#0054A6] dark:text-[#93C5FD]">
                                {{ $profileTitle }}
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-2.5 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">
                                NPK {{ $member->npk ?: '-' }}
                            </span>
                            <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                            <span class="break-all">{{ $member->email }}</span>
                            @if ($member->created_at)
                                <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                <span>Bergabung {{ $member->created_at->translatedFormat('M Y') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right Action Cluster: Apresiasi Rekan Kerja + Online Status --}}
                <div class="flex flex-wrap items-center justify-center md:justify-end gap-2 shrink-0">
                    @if (! $isOwnProfile)
                        @if ($appreciation['can_appreciate'])
                            <button
                                type="button"
                                wire:click="appreciateMember"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#F47920] hover:bg-[#e06512] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-60"
                                title="Berikan apresiasi terima kasih (maks. 1x per hari)"
                            >
                                <x-heroicon-m-hand-thumb-up class="w-3.5 h-3.5 shrink-0" />
                                <span>Apresiasi</span>
                                <span class="px-1.5 py-0.2 rounded-full bg-white/20 text-[10px] font-extrabold tabular-nums">
                                    {{ number_format($appreciation['total'], 0, ',', '.') }}
                                </span>
                            </button>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25"
                                title="Anda sudah memberikan apresiasi hari ini"
                            >
                                <x-heroicon-m-check-circle class="w-3.5 h-3.5 shrink-0" />
                                <span>Diapresiasi Hari Ini</span>
                                <span class="px-1.5 py-0.2 rounded-full bg-emerald-500/15 text-[10px] font-extrabold tabular-nums">
                                    {{ number_format($appreciation['total'], 0, ',', '.') }}
                                </span>
                            </span>
                        @endif
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#F47920]/10 dark:bg-[#F47920]/15 text-[#F47920] dark:text-orange-300 border border-[#F47920]/25 tabular-nums">
                            <x-heroicon-m-hand-thumb-up class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ number_format($appreciation['total'], 0, ',', '.') }} Apresiasi</span>
                        </span>
                    @endif

                    @if ($isOnline)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Online
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-500/10 text-slate-600 dark:text-slate-400 border border-slate-500/20">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            Offline
                        </span>
                    @endif

                    @if (! $member->is_active)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-500/12 text-rose-600 dark:text-rose-400 border border-rose-500/25">
                            Nonaktif
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- 2. Summary KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 sm:p-5 rounded-[20px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total Aktivitas</div>
                <div class="mt-1.5 text-2xl font-extrabold text-[#10141A] dark:text-white tabular-nums">
                    {{ number_format($summary['total'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Tercatat di seluruh modul</div>
            </div>

            <div class="p-4 sm:p-5 rounded-[20px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#F47920]">Penerimaan &amp; GRS</div>
                <div class="mt-1.5 text-2xl font-extrabold text-[#10141A] dark:text-white tabular-nums">
                    {{ number_format($summary['receiving_grs'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">DO, GRS/RDTV, &amp; QC</div>
            </div>

            <div class="p-4 sm:p-5 rounded-[20px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">Gudang &amp; MIR</div>
                <div class="mt-1.5 text-2xl font-extrabold text-[#10141A] dark:text-white tabular-nums">
                    {{ number_format($summary['warehouse_mir'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Transmittal, MB51, &amp; MIR</div>
            </div>

            <div class="p-4 sm:p-5 rounded-[20px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Invoice &amp; Monitoring</div>
                <div class="mt-1.5 text-2xl font-extrabold text-[#10141A] dark:text-white tabular-nums">
                    {{ number_format($summary['invoice_monitoring'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Invoice, Kasir, &amp; Monitoring</div>
            </div>
        </div>

        {{-- 3. Bento Row: Etalase Koleksi Badge & Progres Misi (Left) + Peringkat Kontributor Bulanan & Apresiasi (Right) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Left (7 cols): Etalase Koleksi Badge & Progres Misi --}}
            <div class="lg:col-span-7 rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs p-5 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-sparkles class="w-4 h-4" />
                            </span>
                            <div class="leading-tight">
                                <h2 class="text-sm font-extrabold text-[#10141A] dark:text-white">
                                    {{ $isOwnProfile ? 'Etalase Koleksi Badge & '.$coinName : 'Etalase Koleksi Badge' }}
                                </h2>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $isOwnProfile ? 'Koleksi badge eksklusif dan saldo '.$coinName.' dari aktivitas Anda' : 'Koleksi badge eksklusif milik '.$member->name }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25 tabular-nums"
                                title="1 Aktivitas = {{ $coinsPerActivity }} {{ $coinName }}"
                            >
                                <svg class="w-3 h-3 text-amber-500 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.39-2.1 1.39-1.6 0-2.23-.72-2.32-1.64H8.04c.1 1.7 1.36 2.66 2.86 2.97V19h2.34v-1.67c1.52-.29 2.72-1.16 2.73-2.77-.01-2.2-1.9-2.96-3.66-3.42z" /></svg>
                                {{ number_format($badgeProgress['has_full_access'] ? $earnedCoins : $coinBalance, 0, ',', '.') }} {{ $coinName }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-white/[0.07] text-slate-700 dark:text-slate-200 tabular-nums">
                                {{ count($unlockedBadges) }}/{{ $totalExclusiveCount }} Terbuka
                            </span>
                            @if ($isOwnProfile && $badgeProgress['has_any_pending_gift'])
                                <a
                                    href="{{ $badgeTabUrl }}"
                                    wire:navigate
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F47920] hover:bg-[#e06512] text-white transition-colors"
                                >
                                    <x-heroicon-m-sparkles class="w-3 h-3" />
                                    Tukar Coin
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Badge Showcase Grid --}}
                    @if ($unlockedBadges !== [])
                        <div class="pkt-fx-scope pkt-badge-showcase rounded-2xl p-3.5 bg-slate-50/90 dark:bg-white/[0.025] border border-black/[0.05] dark:border-white/[0.06] flex flex-wrap items-center gap-2.5">
                            @foreach ($unlockedBadges as $unlockedKey)
                                @php
                                    $unlockedTitle = $exclusiveBadgeOptions[$unlockedKey] ?? $unlockedKey;
                                    $isActiveBadge = $badgeStyle === $unlockedKey;
                                @endphp
                                <div
                                    class="inline-flex flex-col items-center gap-1 px-2.5 py-2 rounded-xl {{ $isActiveBadge ? 'bg-white dark:bg-[#1B2432] ring-1 ring-[#F47920]/45 shadow-2xs' : 'bg-white/70 dark:bg-white/[0.03] border border-black/[0.04] dark:border-white/[0.05]' }}"
                                    title="{{ $unlockedTitle }}{{ $isActiveBadge ? ' (Dipakai)' : '' }}"
                                >
                                    <div class="py-0.5">
                                        {!! \App\Support\DeveloperBadgeRenderer::render($unlockedKey, $unlockedTitle, 'sm') !!}
                                    </div>
                                    @if ($isActiveBadge)
                                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#F47920] dark:text-orange-300">Dipakai</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-2xl px-4 py-3.5 bg-slate-50/85 dark:bg-white/[0.025] border border-dashed border-black/[0.08] dark:border-white/[0.08] text-xs text-slate-500 dark:text-slate-400">
                            @if (! $isOwnProfile)
                                {{ $member->name }} belum membuka badge Eksklusif.
                            @elseif ($badgeProgress['has_any_pending_gift'])
                                Belum ada badge Eksklusif yang dibuka. Saldo <strong>{{ number_format($coinBalance, 0, ',', '.') }} {{ $coinName }}</strong> Anda sudah mencukupi; klik <strong>Tukar Coin</strong> untuk membuka badge Eksklusif pertama.
                            @else
                                Belum ada badge Eksklusif yang dibuka. Kumpulkan <strong>{{ number_format(\App\Services\BadgeMilestoneService::EXCLUSIVE_BADGE_COST, 0, ',', '.') }} {{ $coinName }}</strong> ({{ number_format((int) ceil(\App\Services\BadgeMilestoneService::EXCLUSIVE_BADGE_COST / max(1, $coinsPerActivity)), 0, ',', '.') }} aktivitas) untuk menukar badge Eksklusif pertama, atau <strong>{{ number_format(\App\Services\BadgeMilestoneService::MYTHIC_BADGE_COST, 0, ',', '.') }} {{ $coinName }}</strong> untuk badge Tier Tertinggi.
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Compact Mokondo Coin Progress (Own Profile) or Neutral Summary (Other Profile) --}}
                <div class="pt-3 border-t border-black/[0.05] dark:border-white/[0.07] space-y-2">
                    @if ($badgeProgress['has_full_access'])
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-emerald-700 dark:text-emerald-300">
                                {{ $isOwnProfile ? 'Akses Penuh Seluruh Koleksi Badge & Cover' : $member->name.' memiliki akses penuh koleksi badge & cover' }}
                            </span>
                            <span class="font-bold text-slate-500 dark:text-slate-400 tabular-nums shrink-0">{{ number_format($summary['total'], 0, ',', '.') }} Aktivitas</span>
                        </div>
                    @elseif (! $isOwnProfile)
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-500 dark:text-slate-400">
                                @if ($nextCoinTarget === null)
                                    <span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ $member->name }} telah membuka seluruh koleksi badge Eksklusif &amp; Tier Tertinggi.</span>
                                @else
                                    Total aktivitas tercatat milik <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ $member->name }}</strong>
                                @endif
                            </span>
                            <span class="font-bold text-slate-600 dark:text-slate-300 tabular-nums shrink-0">{{ number_format($badgeProgress['mission_count'], 0, ',', '.') }} Aktivitas</span>
                        </div>
                    @elseif ($nextCoinTarget !== null)
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-[#10141A] dark:text-slate-200">
                                Menuju {{ number_format($nextCoinTarget, 0, ',', '.') }} {{ $coinName }}
                                <span class="text-slate-500 dark:text-slate-400 font-normal">({{ $nextCoinLabel }})</span>
                            </span>
                            @if ($nextCoinRemaining > 0)
                                <span class="font-bold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                                    Kurang {{ number_format($nextCoinRemaining, 0, ',', '.') }} Coin ({{ number_format($nextActivitiesRemaining, 0, ',', '.') }} aktivitas)
                                </span>
                            @else
                                <span class="font-bold text-[#F47920] dark:text-orange-300">
                                    Saldo cukup untuk menukar!
                                </span>
                            @endif
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-[#0054A6] via-[#0B67C2] to-[#F47920] transition-all duration-500"
                                style="width: {{ $nextCoinPercent }}%"
                            ></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                            <span>{{ number_format($coinBalance, 0, ',', '.') }} / {{ number_format($nextCoinTarget, 0, ',', '.') }} {{ $coinName }} &bull; 1 Aktivitas = {{ $coinsPerActivity }} Coin</span>
                            <span>{{ number_format($nextCoinPercent, 1, ',', '.') }}%</span>
                        </div>
                    @else
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-emerald-700 dark:text-emerald-300">Seluruh koleksi Badge Eksklusif dan Tier Tertinggi telah terbuka.</span>
                            <span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">100%</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right (5 cols): Peringkat Kontributor Bulanan (Reset Setiap Bulan) & Apresiasi --}}
            <div class="lg:col-span-5 rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs p-5 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-[#0054A6]/12 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-trophy class="w-4 h-4" />
                            </span>
                            <div class="leading-tight">
                                <h2 class="text-sm font-extrabold text-[#10141A] dark:text-white">
                                    Peringkat Bulan Ini
                                </h2>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $standing['month_label'] }} &bull; Reset tiap awal bulan
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Current User Monthly Rank Summary --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Peringkat Umum
                            </div>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span class="text-xl font-extrabold text-[#10141A] dark:text-white tabular-nums">
                                    {{ $standing['overall_rank'] ? '#'.$standing['overall_rank'] : '—' }}
                                </span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                    / {{ $standing['overall_total'] }}
                                </span>
                            </div>
                            <div class="mt-0.5 text-[11px] font-semibold text-[#F47920] dark:text-orange-300 tabular-nums">
                                {{ number_format($standing['monthly_count'], 0, ',', '.') }} aktivitas bulan ini
                            </div>
                        </div>

                        <div class="rounded-2xl p-3 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 truncate" title="{{ $standing['role_name'] }}">
                                Role {{ $standing['role_name'] }}
                            </div>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span class="text-xl font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                                    {{ $standing['role_rank'] ? '#'.$standing['role_rank'] : '—' }}
                                </span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                    / {{ $standing['role_total'] }}
                                </span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                Posisi di tim role ini
                            </div>
                        </div>
                    </div>

                    {{-- Top 3 Bulan Ini --}}
                    @if ($standing['top_three'] !== [])
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Top 3 Bulan {{ $standing['month_label'] }}
                            </span>
                            <div class="space-y-1">
                                @foreach ($standing['top_three'] as $leader)
                                    @php
                                        $isCurrentMember = $leader['user_id'] === (int) $member->getKey();
                                        $medalClass = match ($leader['rank']) {
                                            1 => 'bg-[#F47920] text-white',
                                            2 => 'bg-[#0054A6] text-white',
                                            default => 'bg-slate-600 text-white',
                                        };
                                    @endphp
                                    <a
                                        href="{{ \App\Filament\Pages\MemberProfile::getUrl(['user' => $leader['user_id']]) }}"
                                        wire:navigate
                                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl border transition-colors {{ $isCurrentMember ? 'bg-[#F47920]/8 border-[#F47920]/30 dark:bg-[#F47920]/12' : 'bg-slate-50/75 dark:bg-white/[0.02] border-black/[0.04] dark:border-white/[0.06] hover:bg-slate-100/80 dark:hover:bg-white/[0.05]' }}"
                                    >
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-5 h-5 rounded-md inline-flex items-center justify-center text-[10px] font-extrabold shrink-0 {{ $medalClass }}">
                                                {{ $leader['rank'] }}
                                            </span>
                                            <span class="text-xs font-semibold text-[#10141A] dark:text-white truncate">
                                                {{ $leader['name'] }}
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300 tabular-nums shrink-0">
                                            {{ number_format($leader['count'], 0, ',', '.') }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Footer: Apresiasi Terbaru --}}
                @if ($appreciation['recent_senders'] !== [])
                    <div class="pt-2.5 border-t border-black/[0.05] dark:border-white/[0.07] text-[11px] text-slate-500 dark:text-slate-400 flex items-center justify-between gap-2">
                        <span class="truncate">
                            Apresiasi terbaru:
                            <strong class="font-semibold text-slate-700 dark:text-slate-200">
                                {{ collect($appreciation['recent_senders'])->pluck('name')->take(2)->implode(', ') }}
                            </strong>
                            @if (count($appreciation['recent_senders']) > 2)
                                &amp; lainnya
                            @endif
                        </span>
                        <span class="font-bold text-[#F47920] dark:text-orange-300 shrink-0 tabular-nums">
                            {{ number_format($appreciation['total'], 0, ',', '.') }}x
                        </span>
                    </div>
                @endif
            </div>
        </div>

        {{-- 4. Kalender Intensitas Aktivitas (Heatmap 90 Hari) --}}
        <div class="pkt-defer-section rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs p-5 space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-emerald-500/12 dark:bg-emerald-400/15 text-emerald-700 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                        <x-heroicon-m-calendar-days class="w-4 h-4" />
                    </span>
                    <div class="leading-tight">
                        <h2 class="text-sm font-extrabold text-[#10141A] dark:text-white">
                            Kalender Intensitas Aktivitas (90 Hari Terakhir)
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Konsistensi kontribusi harian di sistem Receiving PKT
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-[11px] tabular-nums">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-700 dark:text-slate-200">
                        {{ number_format($heatmap['total_90d'], 0, ',', '.') }} aktivitas
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full font-semibold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD]">
                        {{ $heatmap['active_days'] }} hari aktif
                    </span>
                    @if ($heatmap['current_streak'] > 0)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300">
                            Beruntun {{ $heatmap['current_streak'] }} hari
                        </span>
                    @endif
                </div>
            </div>

            <div class="w-full">
                <div class="flex flex-col gap-1.5 w-full">
                    {{-- Month Markers --}}
                    <div class="flex items-center gap-1 pl-8">
                        @foreach ($heatmap['month_markers'] as $mLabel)
                            <span class="flex-1 min-w-0 truncate text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                                {{ $mLabel }}
                            </span>
                        @endforeach
                    </div>

                    <div class="flex items-start gap-2 w-full">
                        {{-- Day of Week Labels --}}
                        <div class="grid grid-rows-7 gap-1 text-[10px] font-semibold text-slate-400 dark:text-slate-500 w-6 shrink-0 pt-0.5">
                            <span class="h-3.5 leading-[14px]">Sen</span>
                            <span class="h-3.5 leading-[14px]"></span>
                            <span class="h-3.5 leading-[14px]">Rab</span>
                            <span class="h-3.5 leading-[14px]"></span>
                            <span class="h-3.5 leading-[14px]">Jum</span>
                            <span class="h-3.5 leading-[14px]"></span>
                            <span class="h-3.5 leading-[14px]">Min</span>
                        </div>

                        {{-- 13 Weeks Grid (minmax(0, 1fr) + hover ring without scale overflow -> zero horizontal scrollbar) --}}
                        <div class="flex-1 min-w-0 grid gap-1" style="grid-template-columns: repeat({{ count($heatmap['weeks']) }}, minmax(0, 1fr));">
                            @foreach ($heatmap['weeks'] as $week)
                                <div class="grid grid-rows-7 gap-1 min-w-0">
                                    @foreach ($week as $cell)
                                        @php
                                            $heatClass = match ($cell['level']) {
                                                -1 => 'bg-transparent',
                                                0 => 'bg-slate-100 dark:bg-white/[0.05]',
                                                1 => 'bg-[#F47920]/25 dark:bg-[#F47920]/30',
                                                2 => 'bg-[#F47920]/50 dark:bg-[#F47920]/55',
                                                3 => 'bg-[#F47920]/75 dark:bg-[#F47920]/80',
                                                default => 'bg-[#F47920] shadow-[0_0_6px_rgba(244,121,32,0.45)]',
                                            };
                                            $cellTooltip = $cell['in_range']
                                                ? $cell['date_label'].': '.number_format($cell['count'], 0, ',', '.').' aktivitas'
                                                : '';
                                        @endphp
                                        <span
                                            @if ($cellTooltip !== '') title="{{ $cellTooltip }}" @endif
                                            class="h-3.5 w-full rounded-[4px] transition-all duration-150 {{ $heatClass }} {{ $cell['in_range'] ? 'hover:brightness-110 hover:ring-1 hover:ring-[#F47920]/75 dark:hover:ring-orange-300/80' : '' }} {{ $cell['is_today'] ? 'ring-1 ring-[#0054A6] dark:ring-white' : '' }}"
                                        ></span>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Legend & Best Day --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        <span>
                            @if ($heatmap['best_day_count'] > 0)
                                Hari paling aktif: <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ $heatmap['best_day_label'] }}</strong> ({{ number_format($heatmap['best_day_count'], 0, ',', '.') }} aktivitas)
                            @else
                                Belum ada aktivitas tercatat dalam 90 hari terakhir.
                            @endif
                        </span>

                        <div class="inline-flex items-center gap-1.5">
                            <span class="text-[10px]">Sedikit</span>
                            <span class="w-3 h-3 rounded-[3px] bg-slate-100 dark:bg-white/[0.05]"></span>
                            <span class="w-3 h-3 rounded-[3px] bg-[#F47920]/25 dark:bg-[#F47920]/30"></span>
                            <span class="w-3 h-3 rounded-[3px] bg-[#F47920]/50 dark:bg-[#F47920]/55"></span>
                            <span class="w-3 h-3 rounded-[3px] bg-[#F47920]/75 dark:bg-[#F47920]/80"></span>
                            <span class="w-3 h-3 rounded-[3px] bg-[#F47920]"></span>
                            <span class="text-[10px]">Banyak</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Activity Log Timeline --}}
        <div class="pkt-defer-section rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-sm overflow-hidden">
            {{-- Header & Controls --}}
            <div class="p-5 sm:p-6 border-b border-black/[0.06] dark:border-white/[0.08] space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#10141A] dark:text-white tracking-tight">
                            Log Aktivitas Sistem
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Riwayat tindakan terbaru yang dilakukan oleh {{ $member->name }} di sistem Receiving PKT.
                        </p>
                    </div>

                    {{-- Search Box --}}
                    <div class="relative w-full sm:w-72">
                        <x-heroicon-m-magnifying-glass class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari no. DO, PO, GRS, Transmittal..."
                            class="w-full pl-9 pr-4 py-2 text-xs rounded-full bg-slate-50 dark:bg-[#0F141C] border border-black/[0.09] dark:border-white/[0.1] text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-[#F47920] focus:ring-2 focus:ring-[#F47920]/20 focus:outline-none"
                        />
                    </div>
                </div>

                {{-- Category Filter Pills --}}
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none">
                    @foreach ($this->categoryOptions as $catKey => $catLabel)
                        <button
                            type="button"
                            wire:click="setCategory('{{ $catKey }}')"
                            @class([
                                'px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0',
                                'bg-[#F47920] text-white shadow-xs' => $category === $catKey,
                                'bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 hover:bg-slate-200/80 dark:hover:bg-white/[0.1]' => $category !== $catKey,
                            ])
                        >
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Timeline Items --}}
            <div class="divide-y divide-black/[0.05] dark:divide-white/[0.06]" wire:loading.class="opacity-60">
                @forelse ($feed['items'] as $item)
                    @php
                        $iconColorClass = match ($item['accent']) {
                            'orange' => 'bg-[#F47920]/12 text-[#F47920] dark:bg-[#F47920]/20 dark:text-orange-300',
                            'blue' => 'bg-[#0054A6]/12 text-[#0054A6] dark:bg-[#83A2DB]/20 dark:text-[#93C5FD]',
                            'emerald' => 'bg-emerald-500/12 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300',
                            'amber' => 'bg-amber-500/12 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300',
                            default => 'bg-violet-500/12 text-violet-600 dark:bg-violet-500/20 dark:text-violet-300',
                        };
                        $rawTimestamp = $item['timestamp'] ?? null;
                        $itemTimestamp = match (true) {
                            $rawTimestamp instanceof \Illuminate\Support\Carbon => $rawTimestamp,
                            $rawTimestamp instanceof \DateTimeInterface => \Illuminate\Support\Carbon::instance($rawTimestamp),
                            is_string($rawTimestamp) && $rawTimestamp !== '' => \Illuminate\Support\Carbon::parse($rawTimestamp),
                            is_int($rawTimestamp) => \Illuminate\Support\Carbon::createFromTimestamp($rawTimestamp),
                            default => now(),
                        };
                    @endphp
                    <div wire:key="act-{{ $item['id'] }}" class="px-5 sm:px-6 py-4 flex items-start gap-3.5 hover:bg-slate-50/70 dark:hover:bg-white/[0.02] transition-colors">
                        <span class="w-9 h-9 rounded-2xl inline-flex items-center justify-center shrink-0 mt-0.5 {{ $iconColorClass }}">
                            <x-filament::icon :icon="$item['icon']" class="w-4 h-4" />
                        </span>

                        <div class="flex-1 min-w-0">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-1 sm:gap-4">
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-[#10141A] dark:text-white leading-snug">
                                        {{ $item['title'] }}
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                                        {{ $item['subtitle'] }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 sm:text-right">
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 whitespace-nowrap" title="{{ $itemTimestamp->format('d/m/Y H:i:s') }}">
                                        <span class="font-medium text-slate-600 dark:text-slate-300">{{ $itemTimestamp->translatedFormat('d M Y, H:i') }}</span>
                                        <span class="hidden sm:inline"> &bull; {{ $itemTimestamp->diffForHumans() }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                                        {{ $item['category_label'] }}
                                    </span>
                                    @foreach ($item['meta'] as $chip)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-slate-50 dark:bg-white/[0.04] text-slate-500 dark:text-slate-400 border border-black/[0.05] dark:border-white/[0.07]">
                                            {{ $chip }}
                                        </span>
                                    @endforeach
                                </div>

                                @if ($item['url'])
                                    <a
                                        href="{{ $item['url'] }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0054A6] dark:text-[#83A2DB] hover:text-[#F47920] dark:hover:text-orange-300 transition-colors"
                                    >
                                        <span>Buka Dokumen</span>
                                        <x-heroicon-m-arrow-top-right-on-square class="w-3.5 h-3.5" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-12 text-center">
                        <x-heroicon-o-clipboard-document-list class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-2" />
                        <div class="text-sm font-semibold text-slate-700 dark:text-slate-300">
                            Belum ada aktivitas ditemukan
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Coba ubah filter kategori atau kata kunci pencarian Anda.
                        </p>
                    </div>
                @endforelse
            </div>

            @if ($feed['has_more'])
                <div class="px-5 py-3.5 border-t border-black/[0.06] dark:border-white/[0.08] bg-slate-50/70 dark:bg-white/[0.02] text-center">
                    <button
                        type="button"
                        wire:click="loadMore"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-[#1B2432] border border-black/[0.09] dark:border-white/[0.1] text-slate-700 dark:text-slate-200 hover:border-[#F47920] hover:text-[#F47920] transition-colors cursor-pointer"
                    >
                        <span>Muat Aktivitas Lainnya</span>
                        <x-heroicon-m-chevron-down class="w-3.5 h-3.5" />
                    </button>
                </div>
            @endif
        </div>

        {{-- Pratinjau Foto Profil (Lightbox Modal) --}}
        <template x-teleport="body">
            <div
                x-show="avatarPreviewOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                x-on:click.self="closeAvatarPreview()"
                role="dialog"
                aria-modal="true"
                aria-label="Pratinjau foto profil {{ $member->name }}"
                class="fixed inset-0 z-[99999] flex items-center justify-center p-4 sm:p-6 bg-black/80 backdrop-blur-md"
            >
                <div
                    x-show="avatarPreviewOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-90 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                    class="relative w-full max-w-md flex flex-col items-center gap-3.5"
                >
                    <button
                        type="button"
                        x-on:click="closeAvatarPreview()"
                        aria-label="Tutup pratinjau foto"
                        class="self-end inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/12 hover:bg-white/25 text-white border border-white/15 backdrop-blur-md transition-colors cursor-pointer"
                    >
                        <x-heroicon-m-x-mark class="w-5 h-5" />
                    </button>

                    <div class="w-full overflow-hidden rounded-[28px] bg-[#0F141C] border border-white/15 shadow-2xl">
                        <img
                            src="{{ $avatarUrl }}"
                            alt="Foto profil {{ $member->name }}"
                            class="w-full max-h-[68dvh] object-contain bg-[#0B1017] mx-auto select-none"
                        />

                        <div class="px-4 py-3 bg-[#151B24]/95 border-t border-white/10 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-white truncate">
                                    {{ $member->name }}
                                </div>
                                <div class="text-[11px] text-slate-400 truncate">
                                    {{ $roleLabel }}@if (filled($member->npk)) &bull; NPK {{ $member->npk }}@endif
                                </div>
                            </div>

                            <a
                                href="{{ $avatarUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-[11px] font-semibold bg-white/10 hover:bg-[#F47920] text-white transition-colors shrink-0"
                            >
                                <span>Buka Asli</span>
                                <x-heroicon-m-arrow-top-right-on-square class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-filament-panels::page>

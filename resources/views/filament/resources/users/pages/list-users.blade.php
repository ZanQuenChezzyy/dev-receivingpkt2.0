<x-filament-panels::page>
    @php
        $canManage = $this->canManageUsers;
        $canCreate = $this->canCreateUser;
        $activeViewMode = $this->resolvedViewMode;
        $stats = $this->directoryStats;
        $filtered = $activeViewMode === 'cards' ? $this->filteredMembers : null;
        $roleCounts = $activeViewMode === 'cards' ? $this->roleCounts : [];
        $hasActiveFilters = trim($directorySearch) !== ''
            || $roleFilter !== 'all'
            || ($canManage && $statusFilter !== 'active')
            || $onlyOnline
            || $sortBy !== 'online';
    @endphp

    <div class="space-y-4 sm:space-y-5">
        {{-- 1. Unified Header & Controls Card --}}
        <div class="relative overflow-hidden rounded-2xl sm:rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs">
            {{-- Subtle PKT Corporate Top Accent Bar --}}
            <div class="h-1 w-full bg-gradient-to-r from-[#0054A6] via-[#0B67C2] to-[#F47920]"></div>

            <div class="p-4 sm:p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-gradient-to-br from-[#0054A6] to-[#0B67C2] text-white inline-flex items-center justify-center shrink-0 shadow-sm">
                            <x-heroicon-o-user-group class="w-5 h-5 sm:w-6 sm:h-6" />
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-xl font-extrabold text-[#10141A] dark:text-white tracking-tight leading-tight">
                                Daftar Pengguna
                            </h1>
                            <p class="text-xs sm:text-[13px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                                {{ $canManage
                                    ? 'Lihat profil rekan kerja lintas unit dan kelola akun, peran, serta status pengguna Departemen PP&P PKT.'
                                    : 'Lihat profil, peran, koleksi badge, apresiasi, dan aktivitas rekan kerja lintas unit Departemen PP&P PKT.' }}
                            </p>
                        </div>
                    </div>

                    {{-- Right Side: Live Counters + Management Controls (Permission-Gated) --}}
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
                            <div class="flex items-center justify-between sm:justify-start gap-2.5 px-3.5 py-2 rounded-xl sm:rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07]">
                                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Pengguna Aktif</span>
                                <span class="text-sm font-extrabold text-[#10141A] dark:text-white tabular-nums">
                                    {{ number_format($stats['total_active'], 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between sm:justify-start gap-2.5 px-3.5 py-2 rounded-xl sm:rounded-2xl bg-emerald-500/10 dark:bg-emerald-500/12 border border-emerald-500/20">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                    <span class="relative flex h-2 w-2">
                                        @if ($stats['online'] > 0)
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                        @endif
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                    </span>
                                    Online
                                </span>
                                <span class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300 tabular-nums">
                                    {{ number_format($stats['online'], 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        @if ($canManage)
                            <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                                {{-- Kartu / Tabel Kelola View Switcher --}}
                                <div class="inline-flex items-center p-1 rounded-xl sm:rounded-2xl bg-slate-100 dark:bg-white/[0.06] border border-black/[0.06] dark:border-white/[0.08]">
                                    <button
                                        type="button"
                                        wire:click="setViewMode('cards')"
                                        @class([
                                            'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg sm:rounded-xl text-xs font-bold transition-all cursor-pointer',
                                            'bg-white dark:bg-[#1B2432] text-[#0054A6] dark:text-white shadow-xs' => $activeViewMode === 'cards',
                                            'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' => $activeViewMode !== 'cards',
                                        ])
                                    >
                                        <x-heroicon-m-squares-2x2 class="w-3.5 h-3.5" />
                                        <span>Kartu</span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setViewMode('table')"
                                        @class([
                                            'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg sm:rounded-xl text-xs font-bold transition-all cursor-pointer',
                                            'bg-white dark:bg-[#1B2432] text-[#0054A6] dark:text-white shadow-xs' => $activeViewMode === 'table',
                                            'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' => $activeViewMode !== 'table',
                                        ])
                                    >
                                        <x-heroicon-m-table-cells class="w-3.5 h-3.5" />
                                        <span>Tabel Kelola</span>
                                    </button>
                                </div>

                                @if ($canCreate)
                                    <a
                                        href="{{ \App\Filament\Resources\Users\UserResource::getUrl('create') }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl sm:rounded-2xl text-xs font-bold bg-[#F47920] hover:bg-[#e06512] text-white shadow-xs transition-colors shrink-0"
                                    >
                                        <x-heroicon-m-user-plus class="w-4 h-4" />
                                        <span>{{ __('user.create_user') }}</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Card Mode Filter Toolbar --}}
                @if ($activeViewMode === 'cards')
                    <div class="mt-4 pt-4 border-t border-black/[0.06] dark:border-white/[0.08] space-y-3">
                        <div class="flex flex-col lg:flex-row items-stretch lg:items-center gap-2.5">
                            {{-- Search Input --}}
                            <div class="relative flex-1 min-w-0">
                                <x-heroicon-m-magnifying-glass class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="search"
                                    wire:model.live.debounce.250ms="directorySearch"
                                    placeholder="Cari nama pengguna, NPK, email, atau role..."
                                    class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-[13px] rounded-xl sm:rounded-2xl bg-slate-50 dark:bg-[#0F141C] border border-black/[0.08] dark:border-white/[0.1] text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-[#F47920] focus:ring-2 focus:ring-[#F47920]/20 focus:outline-none transition-colors"
                                />
                            </div>

                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0">
                                {{-- Online Toggle --}}
                                <button
                                    type="button"
                                    wire:click="toggleOnlyOnline"
                                    @class([
                                        'inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl sm:rounded-2xl text-xs font-semibold border transition-all cursor-pointer',
                                        'bg-emerald-600 text-white border-emerald-600 shadow-xs' => $onlyOnline,
                                        'bg-slate-50 dark:bg-[#0F141C] text-slate-600 dark:text-slate-300 border-black/[0.08] dark:border-white/[0.1] hover:border-emerald-500/40' => ! $onlyOnline,
                                    ])
                                >
                                    <span @class([
                                        'w-2 h-2 rounded-full shrink-0',
                                        'bg-white' => $onlyOnline,
                                        'bg-emerald-500' => ! $onlyOnline,
                                    ])></span>
                                    <span>Online Saja</span>
                                </button>

                                {{-- Admin Status Filter (Permission-Gated) --}}
                                @if ($canManage)
                                    <select
                                        wire:model.live="statusFilter"
                                        aria-label="Filter status akun"
                                        class="px-3 sm:px-3.5 py-2.5 rounded-xl sm:rounded-2xl text-xs font-semibold bg-slate-50 dark:bg-[#0F141C] border border-black/[0.08] dark:border-white/[0.1] text-slate-700 dark:text-slate-200 focus:border-[#F47920] focus:ring-2 focus:ring-[#F47920]/20 focus:outline-none cursor-pointer"
                                    >
                                        <option value="active">Status: Aktif ({{ $stats['total_active'] }})</option>
                                        <option value="all">Status: Semua ({{ $stats['total_active'] + $stats['total_inactive'] }})</option>
                                        <option value="inactive">Status: Nonaktif ({{ $stats['total_inactive'] }})</option>
                                    </select>
                                @endif

                                {{-- Sort Selector --}}
                                <select
                                    wire:model.live="sortBy"
                                    aria-label="Urutkan pengguna"
                                    class="px-3 sm:px-3.5 py-2.5 rounded-xl sm:rounded-2xl text-xs font-semibold bg-slate-50 dark:bg-[#0F141C] border border-black/[0.08] dark:border-white/[0.1] text-slate-700 dark:text-slate-200 focus:border-[#F47920] focus:ring-2 focus:ring-[#F47920]/20 focus:outline-none cursor-pointer"
                                >
                                    <option value="online">Urutkan: Online Dahulu</option>
                                    <option value="today">Urutkan: Aktivitas Hari Ini</option>
                                    <option value="activity">Urutkan: Total Aktivitas</option>
                                    <option value="badges">Urutkan: Koleksi Badge</option>
                                    <option value="name">Urutkan: Nama (A–Z)</option>
                                </select>

                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetDirectoryFilters"
                                        class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1 px-3 py-2.5 rounded-xl sm:rounded-2xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.12] transition-colors cursor-pointer"
                                    >
                                        <x-heroicon-m-x-mark class="w-3.5 h-3.5" />
                                        Reset Filter
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Role Filter Chips --}}
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none">
                            <button
                                type="button"
                                wire:click="setRoleFilter('all')"
                                @class([
                                    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0',
                                    'bg-[#F47920] text-white shadow-xs' => $roleFilter === 'all',
                                    'bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 hover:bg-slate-200/80 dark:hover:bg-white/[0.1]' => $roleFilter !== 'all',
                                ])
                            >
                                <span>Semua Role</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold tabular-nums {{ $roleFilter === 'all' ? 'bg-white/20 text-white' : 'bg-black/[0.06] dark:bg-white/[0.08]' }}">
                                    {{ $stats['scoped_total'] }}
                                </span>
                            </button>

                            @foreach ($roleCounts as $roleName => $roleTotal)
                                <button
                                    type="button"
                                    wire:click="setRoleFilter('{{ addslashes($roleName) }}')"
                                    @class([
                                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0',
                                        'bg-[#0054A6] text-white shadow-xs' => $roleFilter === $roleName,
                                        'bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 hover:bg-slate-200/80 dark:hover:bg-white/[0.1]' => $roleFilter !== $roleName,
                                    ])
                                >
                                    <span>{{ $roleName }}</span>
                                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold tabular-nums {{ $roleFilter === $roleName ? 'bg-white/20 text-white' : 'bg-black/[0.06] dark:bg-white/[0.08]' }}">
                                        {{ $roleTotal }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 2A. Management Table Mode (Hanya untuk pengguna yang memiliki izin Kelola Pengguna) --}}
        @if ($activeViewMode === 'table' && $canManage)
            <div wire:key="users-management-table">
                {{ $this->table }}
            </div>
        @elseif ($filtered !== null)
            {{-- 2B. Modern User Cards Grid (2 Columns on Mobile, 3 on Tablet, 4 on Desktop) --}}
            @if ($filtered['items'] === [])
                <div class="rounded-2xl sm:rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-10 sm:p-12 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-white/[0.06] text-slate-400 inline-flex items-center justify-center mb-3">
                        <x-heroicon-o-users class="w-6 h-6" />
                    </div>
                    <h2 class="text-sm font-bold text-[#10141A] dark:text-white">Tidak ada pengguna yang sesuai</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Ubah kata kunci pencarian atau pilih filter role lainnya.
                    </p>
                    @if ($hasActiveFilters)
                        <button
                            type="button"
                            wire:click="resetDirectoryFilters"
                            class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-[#F47920] hover:bg-[#e06512] text-white transition-colors cursor-pointer"
                        >
                            Tampilkan Semua Pengguna
                        </button>
                    @endif
                </div>
            @else
                <div class="flex items-center justify-between text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 px-1">
                    <span>
                        Menampilkan <strong class="font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $filtered['from'] }}–{{ $filtered['to'] }}</strong>
                        dari <strong class="font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $filtered['total_matched'] }}</strong> pengguna
                    </span>
                    <span class="hidden sm:inline">Pilih kartu untuk melihat profil lengkap</span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4" wire:loading.class="opacity-65">
                    @foreach ($filtered['items'] as $entry)
                        <div
                            wire:key="member-card-{{ $entry['id'] }}"
                            class="pkt-fx-scope pkt-defer-section group relative flex flex-col rounded-2xl sm:rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-[0_2px_10px_-4px_rgba(15,23,42,0.08)] hover:shadow-[0_14px_30px_-10px_rgba(0,84,166,0.18)] dark:hover:shadow-[0_14px_30px_-10px_rgba(0,0,0,0.55)] hover:border-[#F47920]/45 dark:hover:border-[#F47920]/50 hover:-translate-y-1 transition-all duration-200 overflow-hidden {{ ! $entry['is_active'] ? 'opacity-75' : '' }}"
                        >
                            {{-- Cover Strip (Progressive Animated WebP/GIF) --}}
                            <a href="{{ $entry['profile_url'] }}" wire:navigate class="relative h-[74px] sm:h-28 w-full overflow-hidden bg-slate-900 shrink-0 block">
                                {!! \App\Support\ProfileRewardCatalog::renderCoverHtml(
                                    coverUrl: $entry['cover_url'],
                                    coverPreset: $entry['cover_preset'],
                                    alt: 'Sampul '.$entry['name'],
                                    posterUrl: $entry['cover_poster_url'],
                                    deferUntilVisible: true,
                                    staticPosterOnly: false,
                                ) !!}

                                <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-black/10 to-transparent pointer-events-none"></div>

                                {{-- Top Left: Self / Inactive Pill --}}
                                <div class="absolute top-2 left-2 sm:top-2.5 sm:left-2.5 z-10 flex items-center gap-1">
                                    @if ($entry['is_self'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9.5px] sm:text-[10px] font-bold bg-[#0054A6]/85 text-white backdrop-blur-md border border-white/15">
                                            Anda
                                        </span>
                                    @endif
                                    @if (! $entry['is_active'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9.5px] sm:text-[10px] font-bold bg-rose-600/90 text-white backdrop-blur-md border border-white/15">
                                            Nonaktif
                                        </span>
                                    @endif
                                </div>

                                {{-- Top Right: Online / Offline Status --}}
                                <span @class([
                                    'absolute top-2 right-2 sm:top-2.5 sm:right-2.5 z-10 inline-flex items-center gap-1 px-1.5 sm:px-2 py-0.5 rounded-full text-[9.5px] sm:text-[10px] font-semibold backdrop-blur-md border',
                                    'bg-emerald-950/70 text-emerald-200 border-emerald-400/35' => $entry['is_online'],
                                    'bg-black/45 text-slate-200 border-white/15' => ! $entry['is_online'],
                                ])>
                                    <span @class([
                                        'w-1.5 h-1.5 rounded-full shrink-0',
                                        'bg-emerald-400' => $entry['is_online'],
                                        'bg-slate-400' => ! $entry['is_online'],
                                    ])></span>
                                    <span class="{{ $entry['is_online'] ? '' : 'hidden sm:inline' }}">{{ $entry['is_online'] ? 'Online' : 'Offline' }}</span>
                                </span>
                            </a>

                            {{-- Card Body --}}
                            <div class="px-2.5 sm:px-4 pb-3 sm:pb-4 flex-1 flex flex-col text-center">
                                {{-- Clickable Profile Area --}}
                                <a href="{{ $entry['profile_url'] }}" wire:navigate class="flex-1 flex flex-col">
                                    {{-- Centered Avatar Overlapping Cover --}}
                                    <div class="flex justify-center -mt-8 sm:-mt-11 mb-2 sm:mb-2.5 relative z-10">
                                        <div class="relative shrink-0">
                                            {!! \App\Support\DeveloperBadgeRenderer::renderAvatar(
                                                avatarUrl: $entry['avatar_url'],
                                                alt: $entry['name'],
                                                style: $entry['badge_style'],
                                                imgClasses: 'w-14 h-14 sm:w-[72px] sm:h-[72px]',
                                                size: 'md',
                                                fallbackRingClasses: 'ring-[3px] sm:ring-4 ring-white dark:ring-[#151B24] rounded-full shadow-md',
                                            ) !!}
                                            @if ($entry['is_online'])
                                                <span class="absolute bottom-0.5 right-0.5 z-20 flex h-3 w-3 sm:h-3.5 sm:w-3.5 items-center justify-center">
                                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 sm:h-3 sm:w-3 bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]"></span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Name, Title, NPK --}}
                                    <div class="min-w-0 space-y-0.5">
                                        <h2 class="text-[13px] sm:text-[15px] font-extrabold text-[#10141A] dark:text-white tracking-tight truncate group-hover:text-[#F47920] transition-colors">
                                            {{ $entry['name'] }}
                                        </h2>

                                        @if ($entry['profile_title'])
                                            <p class="text-[10px] sm:text-[11.5px] font-semibold text-[#0054A6] dark:text-[#93C5FD] truncate">
                                                {{ $entry['profile_title'] }}
                                            </p>
                                        @endif

                                        <p class="text-[10px] sm:text-[11px] font-mono text-slate-400 dark:text-slate-500 truncate">
                                            NPK {{ $entry['npk'] !== '' ? $entry['npk'] : '-' }}
                                        </p>
                                    </div>

                                    {{-- Primary Role Badge Only --}}
                                    <div class="mt-2 sm:mt-2.5 flex items-center justify-center min-h-[24px] scale-[0.92] sm:scale-100 origin-top">
                                        {!! \App\Support\DeveloperBadgeRenderer::renderPrimaryUserRole($entry['user'], 'sm') !!}
                                    </div>

                                    {{-- Metrics Bar: Hari Ini & Total (Coin Disembunyikan) --}}
                                    <div class="mt-auto pt-2.5 sm:pt-3.5">
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-1 sm:gap-1.5 p-1.5 sm:p-2 rounded-xl sm:rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.04] dark:border-white/[0.06] text-center">
                                            <div class="min-w-0 px-0.5">
                                                <div class="text-[9.5px] sm:text-[10px] font-semibold text-slate-400 dark:text-slate-500 truncate">Hari Ini</div>
                                                <div @class([
                                                    'text-[11px] sm:text-xs font-extrabold tabular-nums truncate',
                                                    'text-[#F47920] dark:text-orange-300' => $entry['today_activity_count'] > 0,
                                                    'text-slate-500 dark:text-slate-400' => $entry['today_activity_count'] === 0,
                                                ])>
                                                    {{ number_format($entry['today_activity_count'], 0, ',', '.') }}
                                                </div>
                                            </div>

                                            <div class="min-w-0 border-l sm:border-x border-black/[0.05] dark:border-white/[0.06] px-1">
                                                <div class="text-[9.5px] sm:text-[10px] font-semibold text-slate-400 dark:text-slate-500 truncate">Total</div>
                                                <div class="text-[11px] sm:text-xs font-extrabold text-[#10141A] dark:text-white tabular-nums truncate">
                                                    {{ number_format($entry['activity_count'], 0, ',', '.') }}
                                                </div>
                                            </div>

                                            <div class="hidden sm:block min-w-0 px-0.5">
                                                <div class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 truncate">Badge</div>
                                                <div class="text-xs font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                                                    {{ $entry['unlocked_badge_count'] }}/{{ $entry['total_badge_count'] }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>

                                {{-- Card Footer --}}
                                <div class="mt-2.5 sm:mt-3 pt-2 sm:pt-2.5 border-t border-black/[0.05] dark:border-white/[0.06] flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                                    <span class="inline-flex items-center gap-1 text-slate-500 dark:text-slate-400 tabular-nums truncate">
                                        <x-heroicon-m-hand-thumb-up class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-[#F47920]/80 shrink-0" />
                                        <span>{{ number_format($entry['appreciation_count'], 0, ',', '.') }}<span class="hidden sm:inline"> Apresiasi</span></span>
                                    </span>

                                    <div class="inline-flex items-center gap-2 shrink-0">
                                        @if ($entry['can_edit'] && $entry['edit_url'])
                                            <a
                                                href="{{ $entry['edit_url'] }}"
                                                wire:navigate
                                                title="Ubah Pengguna"
                                                class="inline-flex items-center gap-0.5 font-semibold text-slate-500 dark:text-slate-400 hover:text-[#F47920] transition-colors"
                                            >
                                                <x-heroicon-m-pencil-square class="w-3.5 h-3.5" />
                                                <span class="hidden sm:inline">Ubah</span>
                                            </a>
                                        @endif

                                        <a
                                            href="{{ $entry['profile_url'] }}"
                                            wire:navigate
                                            class="inline-flex items-center gap-0.5 sm:gap-1 font-bold text-[#0054A6] dark:text-[#93C5FD] hover:text-[#F47920] transition-colors"
                                        >
                                            <span class="sm:hidden">Profil</span>
                                            <span class="hidden sm:inline">Lihat Profil</span>
                                            <x-heroicon-m-arrow-right class="w-3 h-3 transition-transform group-hover:translate-x-0.5" />
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Pagination Controls (Tombol Kiri & Kanan) --}}
                @if ($filtered['last_page'] > 1)
                    <div class="flex items-center justify-center gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="previousDirectoryPage"
                            x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            @disabled(! $filtered['has_prev'])
                            aria-label="Halaman sebelumnya"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] text-[#10141A] dark:text-white shadow-xs transition-all hover:border-[#F47920] hover:text-[#F47920] disabled:opacity-35 disabled:pointer-events-none cursor-pointer"
                        >
                            <x-heroicon-m-chevron-left class="w-5 h-5" />
                        </button>

                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] text-slate-700 dark:text-slate-200 tabular-nums">
                            {{ $filtered['current_page'] }} / {{ $filtered['last_page'] }}
                        </span>

                        <button
                            type="button"
                            wire:click="nextDirectoryPage"
                            x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            @disabled(! $filtered['has_next'])
                            aria-label="Halaman berikutnya"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] text-[#10141A] dark:text-white shadow-xs transition-all hover:border-[#F47920] hover:text-[#F47920] disabled:opacity-35 disabled:pointer-events-none cursor-pointer"
                        >
                            <x-heroicon-m-chevron-right class="w-5 h-5" />
                        </button>
                    </div>
                @endif
            @endif
        @endif
    </div>
</x-filament-panels::page>

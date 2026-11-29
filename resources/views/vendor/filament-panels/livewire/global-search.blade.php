@php
    use Illuminate\Support\Arr;
    use Illuminate\Support\Str;

    $debounce = filament()->getGlobalSearchDebounce();
    $keyBindings = filament()->getGlobalSearchKeyBindings();
    $suffix = filament()->getGlobalSearchFieldSuffix();

    $resolveCategoryIcon = static function (string $categoryName): string {
        $lower = Str::lower($categoryName);

        return match (true) {
            str_contains($lower, 'menu') || str_contains($lower, 'halaman') => 'heroicon-o-squares-2x2',
            str_contains($lower, 'penerimaan do') || str_contains($lower, 'delivery order') || str_contains($lower, 'detail do') => 'heroicon-o-inbox-arrow-down',
            str_contains($lower, 'purchase order') || str_contains($lower, 'po terbit') => 'heroicon-o-document-text',
            str_contains($lower, 'grs') || str_contains($lower, 'rdtv') => 'heroicon-o-document-check',
            str_contains($lower, 'invoice') || str_contains($lower, 'kasir') => 'heroicon-o-receipt-percent',
            str_contains($lower, 'aging') => 'heroicon-o-clock',
            str_contains($lower, 'gudang') || str_contains($lower, 'mb51') || str_contains($lower, 'transmittal') => 'heroicon-o-truck',
            str_contains($lower, 'material issue') || str_contains($lower, 'pengeluaran') || str_contains($lower, 'mir') => 'heroicon-o-cube',
            str_contains($lower, 'monitoring') || str_contains($lower, 'chemical') || str_contains($lower, 'karung') || str_contains($lower, 'npk') => 'heroicon-o-chart-bar-square',
            str_contains($lower, 'vendor') || str_contains($lower, 'unit') => 'heroicon-o-building-office-2',
            str_contains($lower, 'pengguna') || str_contains($lower, 'user') || str_contains($lower, 'role') || str_contains($lower, 'pic') => 'heroicon-o-users',
            default => 'heroicon-o-folder',
        };
    };

    $isMonoField = static function (string $label): bool {
        $lower = Str::lower($label);

        return str_contains($lower, 'po')
            || str_contains($lower, 'grs')
            || str_contains($lower, 'rdtv')
            || str_contains($lower, 'do')
            || str_contains($lower, 'kode')
            || str_contains($lower, 'npk')
            || str_contains($lower, 'no.');
    };

    $isWideField = static function (string $label, mixed $value): bool {
        $lower = Str::lower($label);
        $len = mb_strlen((string) $value);

        return $len > 26
            || str_contains($lower, 'material')
            || str_contains($lower, 'barang')
            || str_contains($lower, 'grs/rdtv')
            || str_contains($lower, 'deskripsi')
            || str_contains($lower, 'keterangan')
            || str_contains($lower, 'grup');
    };
@endphp

<div class="fi-global-search-ctn">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::GLOBAL_SEARCH_START) }}

    <div
        x-on:focus-first-global-search-result.stop="$el.querySelector('.fi-global-search-result-link')?.focus()"
        class="fi-global-search"
    >
        <div x-id="['input']" class="fi-global-search-field">
            <label x-bind:for="$id('input')" class="fi-sr-only">
                {{ __('filament-panels::global-search.field.label') }}
            </label>

            <x-filament::input.wrapper
                :prefix-icon="\Filament\Support\Icons\Heroicon::MagnifyingGlass"
                :prefix-icon-alias="\Filament\View\PanelsIconAlias::GLOBAL_SEARCH_FIELD"
                inline-prefix
                :suffix="$suffix"
                inline-suffix
                wire:target="search"
            >
                <input
                    autocomplete="off"
                    maxlength="1000"
                    placeholder="{{ __('filament-panels::global-search.field.placeholder') }}"
                    type="search"
                    wire:key="global-search.field.input"
                    x-bind:id="$id('input')"
                    x-on:focus="$dispatch('open-global-search-results')"
                    x-on:keydown.escape.prevent.stop="$dispatch('close-global-search-results'); $el.blur()"
                    x-on:keydown.down.prevent.stop="$dispatch('focus-first-global-search-result')"
                    wire:model.live.debounce.{{ $debounce }}="search"
                    x-mousetrap.global.{{ collect($keyBindings)->map(fn (string $keyBinding): string => str_replace('+', '-', $keyBinding))->implode('.') }}="document.getElementById($id('input'))?.focus()"
                    class="fi-input fi-input-has-inline-prefix"
                />
            </x-filament::input.wrapper>
        </div>

        @if ($results !== null)
            @php
                $categories = $results->getCategories();
                $categoryList = [];
                $totalResults = 0;

                foreach ($categories as $groupName => $groupedResults) {
                    $items = collect($groupedResults)->values();
                    if ($items->isEmpty()) {
                        continue;
                    }

                    $count = $items->count();
                    $totalResults += $count;
                    $categoryList[] = [
                        'name' => (string) $groupName,
                        'count' => $count,
                        'icon' => $resolveCategoryIcon((string) $groupName),
                        'items' => $items,
                    ];
                }

                $categoryCount = count($categoryList);
            @endphp

            <div
                wire:key="pkt-gs-results-{{ md5((string) $search . '|' . $totalResults . '|' . $categoryCount) }}"
                x-data="{
                    isOpen: false,
                    activeIndex: 0,
                    totalCategories: {{ $categoryCount }},

                    open() {
                        this.isOpen = true;
                        if (this.activeIndex >= this.totalCategories) {
                            this.activeIndex = 0;
                        }
                    },

                    close() {
                        this.isOpen = false;
                    },

                    selectCategory(index) {
                        this.activeIndex = index;
                    },

                    stepCategory(delta) {
                        if (this.totalCategories <= 0) return;
                        this.activeIndex = (this.activeIndex + delta + this.totalCategories) % this.totalCategories;
                    },
                }"
                x-init="$nextTick(() => open())"
                x-cloak
                x-on:click.away="if (! $event.target.closest('.fi-global-search-field')) { close(); }"
                x-on:keydown.escape.window="close()"
                x-on:close-global-search-results.window="close()"
                x-on:livewire:navigated.window="close()"
                x-on:open-global-search-results.window="$nextTick(() => open())"
                x-show="isOpen"
                x-transition:enter-start="fi-transition-enter-start"
                x-transition:leave-end="fi-transition-leave-end"
                class="fi-global-search-results-ctn pkt-gs-palette"
            >
                @if ($categoryCount === 0)
                    <div class="pkt-gs-empty">
                        <div class="pkt-gs-empty-icon">
                            <x-heroicon-o-magnifying-glass class="w-6 h-6" />
                        </div>
                        <p class="text-sm font-bold text-[#10141A] dark:text-white">
                            {{ __('filament-panels::global-search.no_results_message') }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xs">
                            Coba cari menggunakan nomor PO, nomor DO, GRS/RDTV, nama vendor, kode material, atau nama menu.
                        </p>
                    </div>
                @else
                    {{-- Header Ringkasan Pencarian --}}
                    <div class="pkt-gs-topbar">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920] shrink-0"></span>
                            <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#0054A6] dark:text-[#83A2DB] truncate">
                                Pencarian
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-slate-100 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300 shrink-0">
                                {{ $totalResults }} hasil &bull; {{ $categoryCount }} kategori
                            </span>
                        </div>
                        <span class="hidden sm:inline-flex items-center gap-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-400 shrink-0">
                            <span>Arahkan kursor ke kategori</span>
                            <button
                                type="button"
                                x-on:click="close()"
                                title="Tutup pencarian (Esc)"
                                class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 dark:bg-white/[0.08] dark:hover:bg-white/[0.15] font-mono text-[9px] text-slate-500 dark:text-slate-300 transition-colors cursor-pointer"
                            >ESC</button>
                        </span>
                    </div>

                    {{-- Mobile Category Pill Bar (< md) --}}
                    <div class="pkt-gs-mobile-tabs md:hidden">
                        @foreach ($categoryList as $idx => $cat)
                            <button
                                type="button"
                                x-on:click="selectCategory({{ $idx }})"
                                :class="activeIndex === {{ $idx }} ? 'pkt-gs-mobile-tab-active' : ''"
                                class="pkt-gs-mobile-tab"
                            >
                                <span class="truncate max-w-[140px]">{{ $cat['name'] }}</span>
                                <span class="pkt-gs-count-badge">{{ $cat['count'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Body 2-Panel: Kiri (Grouping Kategori) + Kanan (Jendela Detail Hasil) --}}
                    <div class="pkt-gs-body">
                        {{-- Panel Kiri: Daftar Kategori (Hover / Klik untuk membuka jendela detail di kanan) --}}
                        <aside class="pkt-gs-sidebar hidden md:flex" aria-label="Kategori Pencarian">
                            <div class="pkt-gs-sidebar-label">
                                Kategori Ditemukan
                            </div>
                            <ul class="pkt-gs-cat-list">
                                @foreach ($categoryList as $idx => $cat)
                                    <li>
                                        <button
                                            type="button"
                                            x-on:mouseenter="selectCategory({{ $idx }})"
                                            x-on:focus="selectCategory({{ $idx }})"
                                            x-on:click="selectCategory({{ $idx }})"
                                            :class="activeIndex === {{ $idx }} ? 'pkt-gs-cat-btn-active' : ''"
                                            :aria-selected="activeIndex === {{ $idx }} ? 'true' : 'false'"
                                            class="pkt-gs-cat-btn"
                                        >
                                            <span class="pkt-gs-cat-icon">
                                                <x-filament::icon :icon="$cat['icon']" class="w-4 h-4" />
                                            </span>
                                            <span class="pkt-gs-cat-name">{{ $cat['name'] }}</span>
                                            <span class="pkt-gs-count-badge">{{ $cat['count'] }}</span>
                                            <x-heroicon-m-chevron-right class="pkt-gs-cat-chevron w-3.5 h-3.5 shrink-0" />
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </aside>

                        {{-- Panel Kanan: Jendela Detail Hasil untuk Kategori Aktif --}}
                        <section class="pkt-gs-detail-pane" aria-live="polite">
                            @foreach ($categoryList as $idx => $cat)
                                <div
                                    x-show="activeIndex === {{ $idx }}"
                                    @if ($idx !== 0) x-cloak @endif
                                    class="pkt-gs-pane-content"
                                >
                                    <div class="pkt-gs-pane-header">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-7 h-7 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0">
                                                <x-filament::icon :icon="$cat['icon']" class="w-4 h-4" />
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="text-xs sm:text-[13px] font-extrabold tracking-tight text-[#10141A] dark:text-white truncate">
                                                    {{ $cat['name'] }}
                                                </h3>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] shrink-0">
                                            {{ $cat['count'] }} data
                                        </span>
                                    </div>

                                    <ul class="pkt-gs-cards">
                                        @foreach ($cat['items'] as $result)
                                            @php
                                                $resultVisibleActions = $result->getVisibleActions();
                                                $details = is_array($result->details) ? $result->details : [];
                                                $isAssocDetails = $details !== [] ? Arr::isAssoc($details) : false;
                                            @endphp

                                            <li class="pkt-gs-card-item">
                                                <div class="pkt-gs-card">
                                                    <a
                                                        {{ \Filament\Support\generate_href_html($result->url) }}
                                                        x-on:click="close()"
                                                        class="fi-global-search-result-link pkt-gs-card-link"
                                                    >
                                                        <div class="flex items-start justify-between gap-2 pr-7">
                                                            <h4 class="fi-global-search-result-heading text-[13px] font-bold text-[#10141A] dark:text-white leading-snug break-words">
                                                                {{ $result->title }}
                                                            </h4>
                                                        </div>

                                                        @if ($details !== [])
                                                            <dl class="pkt-gs-meta-grid">
                                                                @foreach ($details as $label => $value)
                                                                    @php
                                                                        $labelStr = (string) $label;
                                                                        $valStr = (string) $value;
                                                                        $isStatus = Str::lower($labelStr) === 'status';
                                                                        $mono = $isAssocDetails && $isMonoField($labelStr);
                                                                        $wide = $isAssocDetails ? $isWideField($labelStr, $valStr) : true;
                                                                    @endphp
                                                                    <div @class([
                                                                        'pkt-gs-meta-cell',
                                                                        'sm:col-span-2' => $wide,
                                                                    ])>
                                                                        @if ($isAssocDetails)
                                                                            <dt class="pkt-gs-meta-label">{{ $labelStr }}</dt>
                                                                        @endif
                                                                        <dd @class([
                                                                            'pkt-gs-meta-value',
                                                                            'font-mono' => $mono,
                                                                            'pkt-gs-status-val' => $isStatus,
                                                                        ])>
                                                                            {{ $valStr }}
                                                                        </dd>
                                                                    </div>
                                                                @endforeach
                                                            </dl>
                                                        @endif
                                                    </a>

                                                    {{-- Tombol Cepat: Buka di Tab Baru --}}
                                                    @if (filled($result->url))
                                                        <a
                                                            href="{{ $result->url }}"
                                                            target="_blank"
                                                            rel="noopener"
                                                            x-on:click="close()"
                                                            title="Buka di tab baru"
                                                            aria-label="Buka di tab baru"
                                                            class="pkt-gs-newtab-btn"
                                                        >
                                                            <x-heroicon-m-arrow-top-right-on-square class="w-3.5 h-3.5" />
                                                        </a>
                                                    @endif

                                                    @if ($resultVisibleActions)
                                                        <div class="fi-global-search-result-actions px-3.5 pb-3 pt-1 flex flex-wrap gap-1.5">
                                                            @foreach ($resultVisibleActions as $action)
                                                                {{ $action }}
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </section>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::GLOBAL_SEARCH_END) }}
</div>

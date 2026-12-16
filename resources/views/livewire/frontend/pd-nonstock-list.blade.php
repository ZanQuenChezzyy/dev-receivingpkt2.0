<div class="min-h-screen text-slate-800 dark:text-slate-200 transition-colors duration-200 pt-28 pb-24 font-sans relative overflow-hidden">
    <!-- Sophisticated Abstract Background Glows -->
    <div class="absolute inset-0 z-0 pointer-events-none overflow-hidden select-none">
        <!-- Glow Orbs -->
        <div class="absolute top-[-10%] left-[-10%] w-[50rem] h-[50rem] bg-[#F47920] rounded-full mix-blend-multiply filter blur-[140px] opacity-10 dark:opacity-5 animate-pulse" style="animation-duration: 15s;"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[50rem] h-[50rem] bg-[#0A4F86] rounded-full mix-blend-multiply filter blur-[140px] opacity-10 dark:opacity-5 animate-pulse" style="animation-duration: 20s;"></div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        
        <!-- Header Section -->
        <div class="mb-12 text-center relative z-10">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/70 dark:bg-[#F47920]/10 border border-white dark:border-[#F47920]/20 shadow-sm backdrop-blur-md mb-6 transition-transform hover:-translate-y-0.5 duration-300">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F47920] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#F47920]"></span>
                </span>
                <span class="text-xs font-bold tracking-widest uppercase text-slate-600 dark:text-[#F47920]">{{ __('Receiving Pupuk Kalimantan Timur') }}</span>
            </div>
            
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-slate-800 dark:text-white tracking-tight mb-6">
                {{ __('Material') }} <br class="hidden sm:block"/>
                <span class="text-transparent bg-clip-text bg-linear-to-r from-[#F47920] to-[#BE5A27] dark:from-orange-400 dark:to-[#F47920]">{{ __('Siap Ambil') }}</span>
            </h1>
            
            <p class="text-base sm:text-lg text-slate-500 dark:text-slate-400 max-w-2xl mx-auto font-medium leading-relaxed">
                {{ __('Daftar barang berjenis PD (Pembelian Langsung), Non-Stock, dan Investasi yang sudah tiba di gudang Receiving.') }}
            </p>
        </div>

        @php
            $tabMeta = match ($activeTab) {
                'NONSTOCK' => [
                    'badge' => 'NON-STOCK',
                    'label' => 'Non-Stock',
                    'pill_offset' => '100%',
                    'badge_class' => 'bg-[#F47920]/10 text-[#F47920] dark:bg-[#F47920]/30 dark:text-orange-300 border-[#F47920]/20',
                ],
                'INVESTASI' => [
                    'badge' => 'INVESTASI',
                    'label' => 'Investasi',
                    'pill_offset' => '200%',
                    'badge_class' => 'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-500/25 dark:text-emerald-300 border-emerald-500/25',
                ],
                default => [
                    'badge' => 'PD',
                    'label' => 'PD',
                    'pill_offset' => '0%',
                    'badge_class' => 'bg-[#0A4F86]/10 text-[#0A4F86] dark:bg-[#0A4F86]/30 dark:text-blue-300 border-[#0A4F86]/20',
                ],
            };
        @endphp

        <!-- Apple-Style Segmented Controls (Tabs) & Search -->
        <div class="mb-8 flex flex-col md:flex-row justify-between items-center gap-4">
            
            <!-- Apple Segmented Control Tabs (Framer Motion Spring Slider) -->
            <div x-data="{ pressing: false }"
                 @mousedown="pressing = true"
                 @mouseup="pressing = false"
                 @mouseleave="pressing = false"
                 wire:key="material-tabs-segmented-control"
                 class="relative grid grid-cols-3 p-1 rounded-2xl bg-slate-200/80 dark:bg-slate-900/80 backdrop-blur-md border border-slate-300/70 dark:border-white/10 shadow-[inset_0_1px_3px_rgba(0,0,0,0.12)] w-full md:w-[30rem] select-none overflow-hidden transition-transform duration-150 ease-out"
                 :class="pressing ? 'scale-[0.98]' : 'scale-100'">
                <!-- Spring Pill Indicator -->
                <div class="segmented-spring-pill-3 bg-white dark:bg-slate-700/95 border border-black/5 dark:border-white/20 shadow-[0_3px_12px_-1px_rgba(0,0,0,0.14),0_1px_3px_0_rgba(0,0,0,0.08)] dark:shadow-[0_4px_14px_rgba(0,0,0,0.6),inset_0_1px_1px_rgba(255,255,255,0.25)]"
                     style="transform: translateX({{ $tabMeta['pill_offset'] }});"
                     :style="`transform: translateX(${$wire.activeTab === 'INVESTASI' ? '200%' : ($wire.activeTab === 'NONSTOCK' ? '100%' : '0%')});`"
                ></div>

                <button type="button"
                        wire:click="setTab('PD')" 
                        @click="$wire.activeTab = 'PD'"
                        class="relative z-10 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold text-center transition-all duration-200 select-none cursor-pointer {{ $activeTab === 'PD' ? 'text-slate-900 dark:text-white scale-[1.01]' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' }}"
                        :class="$wire.activeTab === 'PD' ? 'text-slate-900 dark:text-white scale-[1.01]' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'">
                    {{ __('Material PD') }}
                </button>
                <button type="button"
                        wire:click="setTab('NONSTOCK')" 
                        @click="$wire.activeTab = 'NONSTOCK'"
                        class="relative z-10 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold text-center transition-all duration-200 select-none cursor-pointer {{ $activeTab === 'NONSTOCK' ? 'text-slate-900 dark:text-white scale-[1.01]' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' }}"
                        :class="$wire.activeTab === 'NONSTOCK' ? 'text-slate-900 dark:text-white scale-[1.01]' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'">
                    {{ __('Non-Stock') }}
                </button>
                <button type="button"
                        wire:click="setTab('INVESTASI')" 
                        @click="$wire.activeTab = 'INVESTASI'"
                        class="relative z-10 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold text-center transition-all duration-200 select-none cursor-pointer {{ $activeTab === 'INVESTASI' ? 'text-slate-900 dark:text-white scale-[1.01]' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' }}"
                        :class="$wire.activeTab === 'INVESTASI' ? 'text-slate-900 dark:text-white scale-[1.01]' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'">
                    {{ __('Investasi') }}
                </button>
            </div>

            <div class="flex items-center gap-2.5 w-full md:w-auto">
                <!-- Uiverse Animated Focus Search Field -->
                <div class="uiverse-search-shell flex-1 md:w-80 group">
                    <div class="uiverse-search-inner relative flex items-center">
                        <div class="pl-3.5 pr-1 flex items-center pointer-events-none shrink-0">
                            <svg class="h-4 w-4 text-slate-400 group-focus-within:text-[#F47920] transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input wire:model.live.debounce.300ms="search" type="text" 
                               class="w-full bg-transparent border-0 ring-0 focus:ring-0 focus:outline-none pl-2 pr-3 py-2.5 text-base sm:text-sm font-medium text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500" 
                               placeholder="{{ __('Cari PO, Deskripsi, Requisitioner...') }}">
                        <div wire:loading wire:target="search, setTab" class="pr-3.5 flex items-center shrink-0">
                            <span class="uiverse-loader-dots text-[#F47920]" aria-hidden="true"><span></span><span></span><span></span></span>
                        </div>
                    </div>
                </div>

                <!-- Apple Layout Segmented Buttons (Grid / Table) with Spring Feedback -->
                <div x-data="{ pressing: false }" 
                     @mousedown="pressing = true"
                     @mouseup="pressing = false"
                     @mouseleave="pressing = false"
                     wire:key="material-layout-segmented-control"
                     class="relative grid grid-cols-2 p-1 rounded-xl bg-slate-200/80 dark:bg-slate-900/80 backdrop-blur-md border border-slate-300/70 dark:border-white/10 select-none overflow-hidden w-20 transition-transform duration-150 ease-out"
                     :class="pressing ? 'scale-[0.96]' : 'scale-100'">
                    <div class="segmented-spring-pill-compact bg-white dark:bg-slate-700/95 border border-black/5 dark:border-white/20 shadow-[0_2px_6px_rgba(0,0,0,0.12)] dark:shadow-[0_2px_8px_rgba(0,0,0,0.5),inset_0_1px_0_rgba(255,255,255,0.25)]"
                         style="transform: translateX({{ $layout === 'table' ? '100%' : '0%' }});"
                         :style="`transform: translateX(${$wire.layout === 'table' ? '100%' : '0%'});`"
                    ></div>
                    <button type="button"
                            wire:click="$set('layout', 'grid')" 
                            @click="$wire.layout = 'grid'" 
                            title="{{ __('Tampilan Grid') }}"
                            class="relative z-10 p-2 flex items-center justify-center rounded-lg transition-colors cursor-pointer {{ $layout === 'grid' ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}"
                            :class="$wire.layout === 'grid' ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    </button>
                    <button type="button"
                            wire:click="$set('layout', 'table')" 
                            @click="$wire.layout = 'table'" 
                            title="{{ __('Tampilan Tabel') }}"
                            class="relative z-10 p-2 flex items-center justify-center rounded-lg transition-colors cursor-pointer {{ $layout === 'table' ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}"
                            :class="$wire.layout === 'table' ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                </div>
            </div>
        </div>

        @if($layout === 'grid')
        <!-- Data Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 relative z-10">
            @forelse($this->items as $item)
                <div class="glass-panel uiverse-card p-6 group flex flex-col justify-between h-full relative overflow-hidden">

                    
                    <div>
                        <!-- Badge & Date -->
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex flex-col gap-2">
                                <span class="inline-flex w-max items-center px-2.5 py-1 rounded-lg text-xs font-bold border {{ $tabMeta['badge_class'] }}">
                                    {{ $tabMeta['badge'] }}
                                </span>
                                @if($item->deliveryOrderReceipt)
                                @php
                                    $isPending = $item->deliveryOrderReceipt->status === 'Pending';
                                    $docStatus = $isPending ? 'Pending' : ($item->deliveryOrderReceipt->stage ?: $item->deliveryOrderReceipt->status);
                                    
                                    $dateSource = $isPending && $item->deliveryOrderReceipt->pending_date 
                                        ? $item->deliveryOrderReceipt->pending_date 
                                        : $item->deliveryOrderReceipt->updated_at;
                                        
                                    $statusDate = $dateSource ? \Carbon\Carbon::parse($dateSource)->translatedFormat('d M Y') : '';
                                    
                                    $badgeColor = $isPending 
                                        ? 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400 border-red-200 dark:border-red-500/20' 
                                        : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300 border-slate-200/50 dark:border-white/10';
                                @endphp
                                <span class="inline-flex w-max items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $badgeColor }}">
                                    {{ $docStatus }} {{ $statusDate ? '(' . $statusDate . ')' : '' }}
                                </span>
                                @endif
                            </div>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 text-right">
                                {{ __('Kedatangan:') }}<br/>{{ $item->deliveryOrderReceipt?->received_date ? \Carbon\Carbon::parse($item->deliveryOrderReceipt->received_date)->translatedFormat('d M Y') : '-' }}
                            </span>
                        </div>

                        <!-- PO Info -->
                        <div class="mb-3">
                            <p class="text-[11px] uppercase tracking-wider font-bold text-slate-400 mb-0.5">{{ __('Nomor PO') }}</p>
                            <p class="text-lg font-black text-slate-800 dark:text-white">{{ $item->purchaseOrderIssued?->purchase_order_no ?? '-' }}</p>
                        </div>
                        
                        <!-- Material Info -->
                        <div class="mb-4 bg-slate-100/50 dark:bg-black/20 rounded-xl p-3 border border-slate-200/50 dark:border-white/5">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-1 line-clamp-2" title="{{ $item->description }}">
                                {{ $item->description }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Kode Material') }}: <span class="font-semibold">{{ $item->material_code ?? '-' }}</span>
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                {{ __('Peminta') }}: <span class="font-semibold">{{ $item->purchaseOrderIssued?->requisitioner ?? '-' }}</span>
                            </p>
                        </div>

                        <!-- Quantities -->
                        <div class="grid grid-cols-2 gap-3 mb-6">
                            <div class="bg-white/50 dark:bg-white/5 rounded-xl p-3 border border-slate-200/50 dark:border-white/5 text-center">
                                <p class="text-[10px] uppercase font-bold text-slate-500 mb-1">{{ __('Tiba di Gudang') }}</p>
                                <p class="text-xl font-black text-slate-800 dark:text-white">{{ number_format($item->quantity, 0, ',', '.') }} <span class="text-xs font-medium text-slate-500">{{ $item->uoi }}</span></p>
                            </div>
                            <div class="bg-green-500/10 dark:bg-green-500/20 rounded-xl p-3 border border-green-500/20 text-center">
                                <p class="text-[10px] uppercase font-bold text-green-600 dark:text-green-400 mb-1">{{ __('Sisa Tersedia') }}</p>
                                <p class="text-xl font-black text-green-700 dark:text-green-300">{{ number_format($item->quantity - $item->issued_quantity, 0, ',', '.') }} <span class="text-xs font-medium text-green-600/80">{{ $item->uoi }}</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Button: Uiverse Shimmering CTA -->
                    <a href="{{ route('frontend.mir.create', ['po' => $item->purchaseOrderIssued?->purchase_order_no]) }}" wire:navigate 
                       class="uiverse-cta-btn w-full py-3 px-4 rounded-xl text-xs sm:text-sm">
                        <span>{{ __('Buat Pengambilan (MIR)') }}</span>
                        <svg class="uiverse-arrow w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                </div>
            @empty
                <div class="col-span-full py-16 flex flex-col items-center justify-center text-center">
                    <div class="w-20 h-20 mb-4 rounded-full bg-slate-200/50 dark:bg-white/5 flex items-center justify-center border border-slate-300 dark:border-white/10">
                        <svg class="w-10 h-10 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-black text-slate-800 dark:text-white mb-2">{{ __('Tidak Ada Data') }}</h3>
                    <p class="text-slate-500 dark:text-slate-400 max-w-md">
                        {{ __('Belum ada material :type yang tersedia di gudang receiving, atau mungkin tidak cocok dengan pencarian Anda.', ['type' => $tabMeta['label']]) }}
                    </p>
                </div>
            @endforelse
        </div>
        @else
        <!-- Data Table -->
        <div class="glass-panel overflow-hidden relative z-10 rounded-2xl border border-white/50 dark:border-white/10 shadow-sm backdrop-blur-xl bg-white/40 dark:bg-black/20">

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-max">
                    <thead>
                        <tr class="bg-white/40 dark:bg-white/5 border-b border-slate-200/50 dark:border-white/10 text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="p-4 font-bold">{{ __('PO / Tipe') }}</th>
                            <th class="p-4 font-bold max-w-md">{{ __('Info Material') }}</th>
                            <th class="p-4 font-bold">{{ __('Peminta') }}</th>
                            <th class="p-4 font-bold">{{ __('Status / Tgl Kedatangan') }}</th>
                            <th class="p-4 font-bold text-center">{{ __('Tiba') }}</th>
                            <th class="p-4 font-bold text-center">{{ __('Sisa') }}</th>
                            <th class="p-4 font-bold text-center">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/50 dark:divide-white/5">
                        @forelse($this->items as $item)
                            <tr class="hover:bg-white/60 dark:hover:bg-white/10 transition-colors group">
                                <td class="p-4 align-top">
                                    <div class="font-black text-slate-800 dark:text-white text-sm mb-1">{{ $item->purchaseOrderIssued?->purchase_order_no ?? '-' }}</div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-bold border {{ $tabMeta['badge_class'] }}">
                                        {{ $tabMeta['badge'] }}
                                    </span>
                                </td>
                                <td class="p-4 align-top max-w-sm whitespace-normal">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-200 line-clamp-2" title="{{ $item->description }}">
                                        {{ $item->description }}
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        {{ __('Kode:') }} <span class="font-semibold">{{ $item->material_code ?? '-' }}</span>
                                    </p>
                                </td>
                                <td class="p-4 align-top">
                                    <span class="text-sm font-semibold text-slate-700 dark:text-slate-300">{{ $item->purchaseOrderIssued?->requisitioner ?? '-' }}</span>
                                </td>
                                <td class="p-4 align-top">
                                    @if($item->deliveryOrderReceipt)
                                    @php
                                        $isPending = $item->deliveryOrderReceipt->status === 'Pending';
                                        $docStatus = $isPending ? 'Pending' : ($item->deliveryOrderReceipt->stage ?: $item->deliveryOrderReceipt->status);
                                        
                                        $dateSource = $isPending && $item->deliveryOrderReceipt->pending_date 
                                            ? $item->deliveryOrderReceipt->pending_date 
                                            : $item->deliveryOrderReceipt->updated_at;
                                            
                                        $statusDate = $dateSource ? \Carbon\Carbon::parse($dateSource)->translatedFormat('d M Y') : '';
                                        
                                        $badgeColor = $isPending 
                                            ? 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400 border-red-200 dark:border-red-500/20' 
                                            : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300 border-slate-200/50 dark:border-white/10';
                                    @endphp
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $badgeColor }}">
                                            {{ $docStatus }}
                                        </span>
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1">
                                            {{ __('Tiba:') }} {{ $item->deliveryOrderReceipt?->received_date ? \Carbon\Carbon::parse($item->deliveryOrderReceipt->received_date)->translatedFormat('d M Y') : '-' }}
                                        </span>
                                        @if($statusDate && $docStatus !== 'Pending')
                                            <span class="text-[10px] text-slate-400">{{ __('Upd:') }} {{ $statusDate }}</span>
                                        @endif
                                    </div>
                                    @else
                                    <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="p-4 align-middle text-center">
                                    <div class="inline-flex items-baseline gap-1.5 bg-slate-100 dark:bg-slate-800/50 rounded-full px-3 py-1 border border-slate-200 dark:border-slate-700">
                                        <span class="text-sm font-black text-slate-800 dark:text-slate-200">{{ number_format($item->quantity, 0, ',', '.') }}</span>
                                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase">{{ $item->uoi }}</span>
                                    </div>
                                </td>
                                <td class="p-4 align-middle text-center">
                                    <div class="inline-flex items-baseline gap-1.5 bg-emerald-50 dark:bg-emerald-500/10 rounded-full px-3 py-1 border border-emerald-200 dark:border-emerald-500/20">
                                        <span class="text-sm font-black text-emerald-700 dark:text-emerald-400">{{ number_format($item->quantity - $item->issued_quantity, 0, ',', '.') }}</span>
                                        <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-500/80 uppercase">{{ $item->uoi }}</span>
                                    </div>
                                </td>
                                <td class="p-4 align-middle text-center">
                                    <a href="{{ route('frontend.mir.create', ['po' => $item->purchaseOrderIssued?->purchase_order_no]) }}" wire:navigate class="inline-flex items-center justify-center gap-1.5 bg-[#0A4F86] hover:bg-[#083A63] text-white py-2 px-4 rounded-xl font-bold text-xs shadow-lg transition-transform hover:-translate-y-0.5 whitespace-nowrap">
                                        <span>{{ __('Buat MIR') }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-16 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-16 h-16 mb-4 rounded-full bg-slate-200/50 dark:bg-white/5 flex items-center justify-center border border-slate-300 dark:border-white/10">
                                            <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                            </svg>
                                        </div>
                                        <h3 class="text-lg font-black text-slate-800 dark:text-white mb-2">{{ __('Tidak Ada Data') }}</h3>
                                        <p class="text-slate-500 dark:text-slate-400 text-sm max-w-sm">
                                            {{ __('Belum ada material :type yang tersedia di gudang receiving, atau mungkin tidak cocok dengan pencarian Anda.', ['type' => $tabMeta['label']]) }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Pagination -->
        <div class="mt-8 relative z-10">
            {{ $this->items->links() }}
        </div>
    </div>
</div>

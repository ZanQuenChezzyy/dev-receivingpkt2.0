<div
    class="min-h-screen text-slate-800 dark:text-slate-200 transition-colors duration-200 pt-28 pb-44 sm:pb-48 font-sans relative overflow-hidden">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/shepherd.js@11.0.1/dist/css/shepherd.css"/>
    <script src="https://cdn.jsdelivr.net/npm/shepherd.js@11.0.1/dist/js/shepherd.min.js"></script>

    <!-- Sophisticated Abstract Background Glows (Layout PKT Pattern shines through) -->
    <div class="absolute inset-0 z-0 pointer-events-none overflow-hidden select-none">
        <div class="absolute top-[-5%] left-[-5%] w-[45rem] h-[45rem] bg-[#F47920] rounded-full mix-blend-multiply filter blur-[150px] opacity-10 dark:opacity-5 animate-pulse" style="animation-duration: 15s;"></div>
        <div class="absolute bottom-[-10%] right-[-5%] w-[50rem] h-[50rem] bg-[#0A4F86] rounded-full mix-blend-multiply filter blur-[160px] opacity-10 dark:opacity-10 animate-pulse" style="animation-duration: 20s;"></div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

        <!-- Header Section -->
        <div class="mb-10 sm:mb-14 text-center relative z-10">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/80 dark:bg-white/5 border border-slate-200/80 dark:border-white/10 shadow-sm backdrop-blur-md mb-5 transition-transform hover:-translate-y-0.5 duration-300">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F47920] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#F47920]"></span>
                </span>
                <span class="text-xs font-bold tracking-widest uppercase text-slate-600 dark:text-[#F47920]">
                    {{ __('Formulir Pengambilan Barang') }}
                </span>
            </div>

            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black text-slate-800 dark:text-white tracking-tight mb-4">
                Material Issue <br class="hidden sm:inline" />
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#F47920] to-[#BE5A27] dark:from-orange-400 dark:to-[#F47920]">
                    {{ __('Request (MIR)') }}
                </span>
            </h1>

            <p class="text-sm sm:text-base lg:text-lg text-slate-600 dark:text-slate-300 max-w-2xl mx-auto font-medium leading-relaxed">
                {{ __('Formulir resmi serah terima material gudang. Pastikan jumlah yang diminta tidak melebihi stok gudang Receiving (BOH).') }}
            </p>

            <!-- Quick Trust Badges -->
            <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-4 mt-6 text-xs font-semibold text-slate-500 dark:text-slate-400">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100/80 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                    <svg class="w-3.5 h-3.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    {{ __('Tersimpan di Browser') }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100/80 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                    <svg class="w-3.5 h-3.5 text-blue-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    {{ __('Validasi Stok') }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100/80 dark:bg-white/5 border border-slate-200/60 dark:border-white/5">
                    <svg class="w-3.5 h-3.5 text-[#F47920]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                    {{ __('Tanda Tangan Digital Terverifikasi') }}
                </span>
            </div>

            <!-- Header Action Buttons: Daftar Draft MIR & Panduan Pengisian -->
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3">
                @if ($hasDraftSupport)
                    <button type="button" wire:click="openDraftListModal"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/90 dark:bg-slate-900/80 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200 dark:border-white/15 text-slate-800 dark:text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                        <svg class="w-4 h-4 text-[#0A4F86] dark:text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>{{ __('Daftar Draft MIR') }}</span>
                        @if ($draftCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-[#F47920] text-white text-[11px] font-black">
                                {{ $draftCount }}
                            </span>
                        @endif
                    </button>
                @endif

                <button type="button" @click.prevent="startTour()"
                    class="uiverse-outline-btn px-4.5 py-2 rounded-full text-slate-800 dark:text-white text-xs cursor-pointer">
                    <span class="text-amber-500">💡</span>
                    <span>{{ __('Panduan Pengisian') }}</span>
                </button>
            </div>
        </div>

        <form wire:submit.prevent="confirmSubmit" @submit.prevent="handleFormSubmit()" class="relative" x-data="{
            diminta_oleh: $persist(@entangle('diminta_oleh')).as('mi_diminta_oleh'),
            npk: $persist(@entangle('npk')).as('mi_npk'),
            no_hp: $persist(@entangle('no_hp')).as('mi_no_hp'),
            departemen: $persist(@entangle('departemen')).as('mi_departemen'),
            bagian: $persist(@entangle('bagian')).as('mi_bagian'),
            tanggal: @entangle('tanggal'),
            purchase_order_issued_id: @entangle('purchase_order_issued_id'),
            digunakan_untuk: @entangle('digunakan_untuk'),
            agreement: @entangle('agreement'),
            details: @entangle('details'),
            requiresIstekSignature: @entangle('requiresIstekSignature'),
            diserahkan_oleh: @entangle('diserahkan_oleh'),
            diserahkan_npk: @entangle('diserahkan_npk'),
            disetujui_oleh: @entangle('disetujui_oleh'),
            disetujui_npk: @entangle('disetujui_npk'),
            diminta_signature: @entangle('diminta_signature'),
            diserahkan_signature: @entangle('diserahkan_signature'),
            disetujui_signature: @entangle('disetujui_signature'),
            hasDimintaSig: Boolean(@js(!empty($diminta_signature))),
            hasDiserahkanSig: Boolean(@js(!empty($diserahkan_signature))),
            hasDisetujuiSig: Boolean(@js(!empty($disetujui_signature))),
            toastMessage: '',
            toastType: 'success',
            showToast: false,
            toastTimeout: null,
            ...mirFormMethods()
        }"
        @signature-updated.window="onSignatureChange($event.detail)"
        @draft-loaded.window="
            diminta_oleh = $event.detail.diminta_oleh ?? '';
            npk = $event.detail.npk ?? '';
            no_hp = $event.detail.no_hp ?? '';
            departemen = $event.detail.departemen ?? '';
            bagian = $event.detail.bagian ?? '';
            hasDimintaSig = Boolean($event.detail.hasDimintaSig);
            hasDisetujuiSig = Boolean($event.detail.hasDisetujuiSig);
            hasDiserahkanSig = Boolean($event.detail.hasDiserahkanSig);
            triggerToast(@js(__('Draft :code berhasil dimuat beserta data dan tanda tangan tersimpan.')).replace(':code', ($event.detail.draftCode || '')), 'success');
        "
        @draft-saved.window="
            triggerToast(@js(__('Draft MIR :code berhasil disimpan.')).replace(':code', ($event.detail.draftCode || '')), 'success');
        "
        @draft-deleted.window="
            triggerToast(@js(__('Draft MIR berhasil dihapus.')), 'info');
        "
        @draft-not-found.window="
            triggerToast($event.detail.message || @js(__('Draft MIR tidak ditemukan.')), 'warning');
        "
        @copy-draft-link.window="
            if ($event.detail && $event.detail.url) {
                navigator.clipboard?.writeText($event.detail.url);
                triggerToast(@js(__('Tautan draft berhasil disalin.')), 'success');
            }
        "
        @item-added.window="
            triggerToast(@js(__('Baris material #:row berhasil ditambahkan!')).replace(':row', ($event.detail.itemIndex || '')), 'success');
            setTimeout(() => {
                const cards = document.querySelectorAll('.material-item-card');
                const lastCard = cards[cards.length - 1];
                if (lastCard) {
                    lastCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    lastCard.classList.add('ring-4', 'ring-emerald-500/50', 'bg-emerald-50/80', 'dark:bg-emerald-950/40');
                    setTimeout(() => {
                        lastCard.classList.remove('ring-4', 'ring-emerald-500/50', 'bg-emerald-50/80', 'dark:bg-emerald-950/40');
                    }, 1800);
                    const selectEl = lastCard.querySelector('select');
                    if (selectEl) {
                        selectEl.focus();
                    }
                }
            }, 80);
        "
        @item-removed.window="
            triggerToast(@js(__('Baris material berhasil dihapus')), 'info');
        "
        @validation-failed.window="setTimeout(() => {
            const firstError = document.querySelector('.text-red-500');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 100)">

            <!-- Floating Toast Notification -->
            <div x-show="showToast"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 -translate-y-4 scale-90"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 -translate-y-4 scale-90"
                 class="fixed top-24 left-1/2 -translate-x-1/2 z-[110] pointer-events-none"
                 style="display: none;">
                <div class="px-5 py-3 rounded-2xl shadow-2xl backdrop-blur-xl border flex items-center gap-3 text-xs sm:text-sm font-bold transition-all duration-300 pointer-events-auto"
                     :class="toastType === 'success' 
                        ? 'bg-emerald-600/95 text-white border-emerald-400/40 shadow-emerald-600/30' 
                        : (toastType === 'warning'
                            ? 'bg-amber-600/95 text-white border-amber-400/40 shadow-amber-600/30'
                            : 'bg-slate-800/95 text-white border-slate-600/40 shadow-black/30')">
                    <template x-if="toastType === 'success'">
                        <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    </template>
                    <template x-if="toastType === 'warning'">
                        <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                    </template>
                    <template x-if="toastType === 'info'">
                        <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </div>
                    </template>
                    <span x-text="toastMessage"></span>
                </div>
            </div>

            <!-- Active Draft Banner -->
            @if ($activeDraftId && $activeDraftCode !== '')
                <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-sky-50/90 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-500/30 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-sky-600 text-white text-[11px] font-bold">
                                    {{ __('Mode Draft') }}
                                </span>
                                <span class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white tracking-tight">
                                    {{ $activeDraftCode }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300">
                                {{ __('Data dan tanda tangan sebelumnya sudah dimuat. Lengkapi kolom yang tersisa lalu kirim MIR saat pengambilan barang.') }}
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ !empty($diminta_signature) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-slate-200/80 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                    {{ !empty($diminta_signature) ? '✓ TTD Peminta Tersimpan' : 'TTD Peminta Belum Ada' }}
                                </span>
                                @if ($requiresIstekSignature || !empty($disetujui_signature))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ !empty($disetujui_signature) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' }}">
                                        {{ !empty($disetujui_signature) ? '✓ TTD ISTEK Tersimpan' : 'TTD ISTEK Belum Ada' }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ !empty($diserahkan_signature) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-slate-200/80 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                    {{ !empty($diserahkan_signature) ? '✓ TTD Receiving Tersimpan' : 'Menunggu TTD Receiving' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                @click="$dispatch('copy-draft-link', { url: @js(route('frontend.mir.create', ['draft' => $activeDraftCode])) })"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 border border-slate-200 dark:border-white/10 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                {{ __('Salin Link') }}
                            </button>
                            <button type="button" wire:click="cancelActiveDraft"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/15 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer transition-colors">
                                {{ __('Buat Baru') }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- STEPPER INDICATOR (Mobile Friendly & Desktop Progress Bar - Click to Navigate) -->
            <div class="mb-10 relative z-10">
                <div class="grid grid-cols-4 gap-2 sm:gap-4 p-2 sm:p-2.5 rounded-2xl sm:rounded-3xl bg-white/70 dark:bg-slate-900/60 backdrop-blur-xl border border-slate-200/70 dark:border-white/10 shadow-sm">
                    <!-- Step 1 Indicator -->
                    <div @click="scrollToStep(1)" class="cursor-pointer flex items-center gap-2 sm:gap-3 p-2 rounded-xl transition-all hover:bg-slate-100/80 dark:hover:bg-white/5 {{ !empty($diminta_oleh) && !empty($npk) ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-[#F47920] font-black' }}">
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl flex items-center justify-center text-xs sm:text-sm font-black {{ !empty($diminta_oleh) && !empty($npk) ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-[#F47920]/15 text-[#F47920]' }}">
                            @if (!empty($diminta_oleh) && !empty($npk))
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                1
                            @endif
                        </div>
                        <div class="min-w-0">
                            <span class="hidden sm:block text-xs uppercase tracking-wider text-slate-400">{{ __('Langkah 1') }}</span>
                            <span class="block text-xs sm:text-sm truncate font-bold">{{ __('Peminta') }}</span>
                        </div>
                    </div>

                    <!-- Step 2 Indicator -->
                    <div @click="scrollToStep(2)" class="cursor-pointer flex items-center gap-2 sm:gap-3 p-2 rounded-xl transition-all hover:bg-slate-100/80 dark:hover:bg-white/5 {{ !empty($purchase_order_issued_id) ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400 font-semibold' }}">
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl flex items-center justify-center text-xs sm:text-sm font-black {{ !empty($purchase_order_issued_id) ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400' }}">
                            @if (!empty($purchase_order_issued_id))
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                2
                            @endif
                        </div>
                        <div class="min-w-0">
                            <span class="hidden sm:block text-xs uppercase tracking-wider text-slate-400">{{ __('Langkah 2') }}</span>
                            <span class="block text-xs sm:text-sm truncate font-bold">{{ __('Dokumen PO') }}</span>
                        </div>
                    </div>

                    <!-- Step 3 Indicator -->
                    <div @click="scrollToStep(3)" class="cursor-pointer flex items-center gap-2 sm:gap-3 p-2 rounded-xl transition-all hover:bg-slate-100/80 dark:hover:bg-white/5 {{ count($details) > 0 && !empty($details[0]['delivery_order_receipt_detail_id']) ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400 font-semibold' }}">
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl flex items-center justify-center text-xs sm:text-sm font-black {{ count($details) > 0 && !empty($details[0]['delivery_order_receipt_detail_id']) ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400' }}">
                            @if (count($details) > 0 && !empty($details[0]['delivery_order_receipt_detail_id']))
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                3
                            @endif
                        </div>
                        <div class="min-w-0">
                            <span class="hidden sm:block text-xs uppercase tracking-wider text-slate-400">{{ __('Langkah 3') }}</span>
                            <span class="block text-xs sm:text-sm truncate font-bold">{{ __('Material') }}</span>
                        </div>
                    </div>

                    <!-- Step 4 Indicator -->
                    @php
                        $isStep4Complete = !empty($diminta_signature) && !empty($diserahkan_signature) && (!$requiresIstekSignature || !empty($disetujui_signature));
                    @endphp
                    <div @click="scrollToStep(4)" class="cursor-pointer flex items-center gap-2 sm:gap-3 p-2 rounded-xl transition-all hover:bg-slate-100/80 dark:hover:bg-white/5 {{ $isStep4Complete ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400 font-semibold' }}">
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl flex items-center justify-center text-xs sm:text-sm font-black {{ $isStep4Complete ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400' }}">
                            @if ($isStep4Complete)
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                4
                            @endif
                        </div>
                        <div class="min-w-0">
                            <span class="hidden sm:block text-xs uppercase tracking-wider text-slate-400">{{ __('Langkah 4') }}</span>
                            <span class="block text-xs sm:text-sm truncate font-bold">{{ __('Tanda Tangan') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 1: INFORMASI PEMINTA -->
            <div id="step-1" class="relative z-10 mb-8 sm:mb-12 group/step scroll-mt-24">
                <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-[#F47920] to-[#BE5A27] text-white flex items-center justify-center font-black text-lg sm:text-xl shadow-lg shadow-orange-500/20 shrink-0">
                        1
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white tracking-tight">
                            {{ __('Informasi Peminta') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Identitas karyawan Pupuk Kaltim yang mengajukan pengambilan material.') }}
                        </p>
                    </div>
                </div>

                <div class="p-5 sm:p-8 rounded-3xl bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl border border-slate-200/70 dark:border-white/10 shadow-sm hover:shadow-md transition-all">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-4 sm:mb-6">
                        <!-- Nama Peminta -->
                        <div data-tour="nama-peminta">
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                {{ __('Nama Peminta') }} <span class="text-[#F47920]">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </div>
                                <input type="text" x-model.debounce.300ms="diminta_oleh"
                                    class="w-full pl-11 pr-4 py-3 sm:py-3.5 text-sm sm:text-base font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                                    required placeholder="{{ __('Contoh: Budi Santoso') }}">
                            </div>
                            @error('diminta_oleh')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- NPK -->
                        <div data-tour="npk">
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                {{ __('NPK Karyawan') }} <span class="text-[#F47920]">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                </div>
                                <input type="text" x-model="npk"
                                    class="w-full pl-11 pr-4 py-3 sm:py-3.5 text-sm sm:text-base font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                                    required placeholder="{{ __('Contoh: 4095624') }}">
                            </div>
                            @error('npk')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                        <!-- No HP -->
                        <div data-tour="no-hp">
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                {{ __('No. Handphone (WhatsApp)') }} <span class="text-[#F47920]">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </div>
                                <input type="text" x-model="no_hp"
                                    class="w-full pl-11 pr-4 py-3 sm:py-3.5 text-sm sm:text-base font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                                    required placeholder="{{ __('Contoh: 081234567890') }}">
                            </div>
                            @error('no_hp')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Departemen -->
                        <div data-tour="departemen">
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                {{ __('Departemen') }} <span class="text-[#F47920]">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </div>
                                <input type="text" x-model="departemen"
                                    class="w-full pl-11 pr-4 py-3 sm:py-3.5 text-sm sm:text-base font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                                    required placeholder="{{ __('Contoh: PP&P') }}">
                            </div>
                            @error('departemen')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Bagian -->
                        <div data-tour="bagian">
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                {{ __('Bagian / Seksi') }} <span class="text-[#F47920]">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </div>
                                <input type="text" x-model="bagian"
                                    class="w-full pl-11 pr-4 py-3 sm:py-3.5 text-sm sm:text-base font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                                    required placeholder="{{ __('Contoh: Operasi Pabrik 1') }}">
                            </div>
                            @error('bagian')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 2: DOKUMEN & KEPERLUAN -->
            <div id="step-2" class="relative z-10 mb-8 sm:mb-12 group/step scroll-mt-24">
                <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-[#0A4F86] text-white flex items-center justify-center font-black text-lg sm:text-xl shadow-lg shadow-blue-500/20 shrink-0">
                        2
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white tracking-tight">
                            {{ __('Dokumen & Referensi PO') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Pilih Purchase Order yang akan diambil barangnya serta isi rincian keperluan.') }}
                        </p>
                    </div>
                </div>

                <div class="p-5 sm:p-8 rounded-3xl bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl border border-slate-200/70 dark:border-white/10 shadow-sm hover:shadow-md transition-all">
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-6">
                        <!-- Tanggal Pengajuan -->
                        <div data-tour="tanggal" class="min-w-0">
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                {{ __('Tanggal Pengajuan') }} <span class="text-[#F47920]">*</span>
                            </label>
                            <div class="relative w-full min-w-0">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 z-10">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                                <input type="date" wire:model.live="tanggal" x-model="tanggal"
                                    class="block w-full min-w-0 max-w-full box-border appearance-none pl-11 pr-4 py-3 sm:py-3.5 min-h-[46px] sm:min-h-[52px] text-sm sm:text-base font-semibold text-left text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-all [&::-webkit-date-and-time-value]:text-left"
                                    required>
                            </div>
                            @error('tanggal')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Search PO Mode & Input -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300">
                                    {{ __('Cari & Pilih PO') }} <span class="text-[#F47920]">*</span>
                                </label>
                                <!-- Segmented Mode Switch (Framer Motion Spring Slider) -->
                                <div 
                                    x-data="{ pressing: false }"
                                    @mousedown="pressing = true"
                                    @mouseup="pressing = false"
                                    @mouseleave="pressing = false"
                                    class="relative grid grid-cols-2 p-[3px] rounded-xl bg-slate-200/80 dark:bg-slate-900/80 backdrop-blur-md border border-slate-300/70 dark:border-white/10 shadow-[inset_0_1px_3px_rgba(0,0,0,0.12)] select-none overflow-hidden transition-transform duration-150 ease-out"
                                    :class="pressing ? 'scale-[0.98]' : 'scale-100'"
                                    data-tour="search-mode"
                                    wire:key="search-mode-segmented-control"
                                >
                                    <!-- Framer Motion Spring Pill Indicator -->
                                    <div 
                                        class="segmented-spring-pill-compact bg-[#F47920] shadow-[0_2px_8px_rgba(244,121,32,0.4)]"
                                        style="transform: translateX({{ $search_mode === 'sn' ? '100%' : '0%' }});"
                                        :style="`transform: translateX(${$wire.search_mode === 'sn' ? '100%' : '0%'});`"
                                    ></div>

                                    <button 
                                        type="button" 
                                        wire:click="$set('search_mode', 'po')"
                                        @click="$wire.search_mode = 'po'"
                                        class="relative z-10 px-3 py-1 text-xs font-bold rounded-lg transition-all duration-200 text-center select-none cursor-pointer {{ $search_mode === 'po' ? 'text-white font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold' }}"
                                        :class="$wire.search_mode === 'po' ? 'text-white font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold'"
                                    >
                                        {{ __('No. PO') }}
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="$set('search_mode', 'sn')"
                                        @click="$wire.search_mode = 'sn'"
                                        class="relative z-10 px-3 py-1 text-xs font-bold rounded-lg transition-all duration-200 text-center select-none cursor-pointer {{ $search_mode === 'sn' ? 'text-white font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold' }}"
                                        :class="$wire.search_mode === 'sn' ? 'text-white font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-bold'"
                                    >
                                        {{ __('Stock No') }}
                                    </button>
                                </div>
                            </div>

                            @if (!empty($purchase_order_issued_id))
                                <!-- Selected PO Active Badge -->
                                @php
                                    $activePoModel = \App\Models\PurchaseOrderIssued::find($purchase_order_issued_id);
                                    $hasAnyNonGrsInPo = collect($available_po_items)->contains('has_non_grs', true);
                                @endphp
                                <div class="p-3.5 rounded-2xl bg-blue-50/90 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800/50">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="text-xs font-bold text-blue-600 dark:text-blue-400 block uppercase">{{ __('PO Terpilih') }}</span>
                                                <span class="text-sm font-black text-slate-800 dark:text-white truncate block">
                                                    {{ $activePoModel?->purchase_order_no ?? 'PO #' . $purchase_order_issued_id }}
                                                </span>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="clearSelectedPo"
                                            class="px-3 py-1.5 text-xs font-bold text-red-600 hover:text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-xl transition-all">
                                            {{ __('Ganti PO') }}
                                        </button>
                                    </div>
                                    @if ($hasAnyNonGrsInPo)
                                        <div class="mt-2.5 pt-2.5 border-t border-blue-200/60 dark:border-blue-800/40 flex items-center gap-2 text-xs font-semibold text-amber-700 dark:text-amber-400">
                                            <svg class="w-4 h-4 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            <span>{!! __('PO ini memiliki item material <strong>Belum GRS</strong>. Pengambilan item tersebut mewajibkan tanda tangan ISTEK.') !!}</span>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="relative" data-tour="po">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                    <input type="text" wire:model.live.debounce.300ms="po_search"
                                        placeholder="{{ $search_mode === 'po' ? __('Ketik nomor PO (misal: 530006...)') : __('Ketik Stock Number (misal: 600...)') }}"
                                        class="w-full pl-11 pr-4 py-3 sm:py-3.5 text-sm sm:text-base font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-all">
                                </div>

                                <!-- PO Dropdown Selection List -->
                                @if (!empty($po_search) && count($available_pos) > 0)
                                    <div class="mt-2 p-2 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-white/10 shadow-xl max-h-56 overflow-y-auto space-y-1">
                                        @foreach ($available_pos as $po)
                                            <button type="button" wire:click="$set('purchase_order_issued_id', {{ $po->id }})"
                                                class="w-full text-left p-3 rounded-xl hover:bg-orange-50 dark:hover:bg-slate-700/60 transition-all flex items-center justify-between group">
                                                <div>
                                                    <span class="block text-sm font-black text-slate-800 dark:text-white group-hover:text-[#F47920]">
                                                        {{ $po->purchase_order_no }}
                                                    </span>
                                                    <span class="block text-xs text-slate-500 dark:text-slate-400">
                                                        Vendor: {{ $po->vendor_name ?? 'N/A' }}
                                                    </span>
                                                </div>
                                                <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-orange-100 dark:bg-orange-500/20 text-[#F47920]">
                                                    {{ __('Pilih') }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                @elseif (!empty($po_search) && count($available_pos) === 0)
                                    <p class="text-xs text-slate-400 mt-2 italic px-1">
                                        {{ __('PO tidak ditemukan atau belum ada penerimaan barang di Receiving.') }}
                                    </p>
                                @endif
                            @endif

                            @error('purchase_order_issued_id')
                                <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <!-- Additional References Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-6 pt-4 border-t border-slate-200/60 dark:border-white/5">
                        <!-- No Reservasi -->
                        <div data-tour="reservasi">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('No. Reservasi') }}</label>
                            <input type="text" wire:model="no_reservasi"
                                class="w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920]"
                                placeholder="{{ __('Opsional') }}">
                        </div>

                        <!-- No JOR/WO -->
                        <div data-tour="jor">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('No. JOR / WO') }}</label>
                            <input type="text" wire:model="no_jor_wo"
                                class="w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920]"
                                placeholder="{{ __('Opsional') }}">
                        </div>

                        <!-- No Alat -->
                        <div data-tour="alat">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('No. Alat / Unit') }}</label>
                            <input type="text" wire:model="no_alat"
                                class="w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920]"
                                placeholder="{{ __('Contoh: K-101') }}">
                        </div>

                        <!-- Kode Biaya -->
                        <div data-tour="kode-biaya">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('Kode Biaya') }}</label>
                            <input type="text" wire:model="kode_biaya"
                                class="w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920]"
                                placeholder="{{ __('Opsional') }}">
                        </div>
                    </div>

                    <!-- Digunakan Untuk (Wajib) with Quick Chips -->
                    <div data-tour="kegunaan">
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                            {{ __('Digunakan Untuk (Peruntukan Material)') }} <span class="text-[#F47920]">*</span>
                        </label>
                        <textarea wire:model.live.debounce.300ms="digunakan_untuk" x-model="digunakan_untuk" rows="2"
                            class="w-full px-4 py-3 text-sm sm:text-base font-medium text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                            placeholder="{{ __('Jelaskan kebutuhan operasional pengambilan material ini secara rinci...') }}"></textarea>
                        
                        <!-- Quick Click Chips -->
                        <div class="flex flex-wrap gap-1.5 sm:gap-2 mt-2">
                            <span class="text-xs text-slate-400 font-semibold self-center mr-1">{{ __('Rekomendasi:') }}</span>
                            @foreach (['Pemeliharaan Rutin Pabrik', 'Overhaul Mesin', 'Perbaikan Urgent / Breakdown', 'Turn Around (TA)', 'Operasional Bulanan'] as $chip)
                                <button type="button" @click="setKegunaan('{{ $chip }}')"
                                    class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-100 dark:bg-white/5 dark:hover:bg-[#F47920]/20 text-slate-600 hover:text-[#F47920] dark:text-slate-300 dark:hover:text-orange-400 transition-colors">
                                    + {{ __($chip) }}
                                </button>
                            @endforeach
                        </div>

                        @error('digunakan_untuk')
                            <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- STEP 3: DAFTAR MATERIAL YANG DIAMBIL -->
            <div id="step-3" class="relative z-10 mb-8 sm:mb-12 group/step scroll-mt-24">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 sm:mb-6">
                    <div class="flex items-center gap-3 sm:gap-4">
                        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white flex items-center justify-center font-black text-lg sm:text-xl shadow-lg shadow-emerald-500/20 shrink-0">
                            3
                        </div>
                        <div>
                            <h2 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white tracking-tight">
                                {{ __('Daftar Material yang Diambil') }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Pilih item material dari PO dan tentukan jumlah pengambilan sesuai stok BOH.') }}
                            </p>
                        </div>
                    </div>

                    @if (!empty($purchase_order_issued_id) && count($details) < count($available_po_items))
                        <button type="button" wire:click="addDetail(true)" wire:loading.attr="disabled" data-tour="tambah-item"
                            class="group inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-500 hover:bg-emerald-600 active:scale-[0.96] text-white font-bold text-xs sm:text-sm transition-all duration-200 ease-[cubic-bezier(0.34,1.4,0.64,1)] shadow-md shadow-emerald-500/25 hover:shadow-emerald-500/40 self-start sm:self-auto cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg wire:loading.remove wire:target="addDetail" class="w-4 h-4 transition-transform group-hover:rotate-90 duration-300 ease-[cubic-bezier(0.34,1.4,0.64,1)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <svg wire:loading wire:target="addDetail" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="addDetail">{{ __('Tambah Baris Material') }}</span>
                            <span wire:loading wire:target="addDetail">{{ __('Menambahkan...') }}</span>
                            <span class="ml-0.5 px-2 py-0.5 rounded-lg bg-white/20 text-[11px] font-black tracking-wide">
                                {{ count($details) }}/{{ count($available_po_items) }}
                            </span>
                        </button>
                    @endif
                </div>

                @if (empty($purchase_order_issued_id))
                    <!-- Empty State Guide -->
                    <div class="p-8 sm:p-12 text-center rounded-3xl bg-white/60 dark:bg-slate-900/60 backdrop-blur-xl border border-dashed border-slate-300 dark:border-white/10">
                        <div class="w-14 h-14 rounded-2xl bg-orange-100 dark:bg-orange-500/20 text-[#F47920] flex items-center justify-center mx-auto mb-4">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white mb-1">
                            {{ __('Belum Ada PO yang Dipilih') }}
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            {!! __('Silakan cari dan pilih Nomor PO pada Langkah 2 di atas untuk memuat daftar material yang tersedia di gudang.') !!}
                        </p>
                    </div>
                @else
                    <!-- Items Repeater Cards with Framer Motion Spring Dynamics -->
                    <div class="space-y-4 sm:space-y-6">
                        @foreach ($details as $index => $detail)
                            <div wire:key="detail-row-{{ $index }}-{{ $detail['delivery_order_receipt_detail_id'] ?? 'empty' }}"
                                 x-data="{ isRemoving: false }"
                                 :class="isRemoving ? 'repeater-card-collapsing' : ''"
                                 class="repeater-item-wrapper animate-repeater-enter">
                                <div class="repeater-item-inner">
                                    <div class="material-item-card p-5 sm:p-7 rounded-3xl bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl border border-slate-200/70 dark:border-white/10 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                                        
                                        <!-- Card Header -->
                                        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200/60 dark:border-white/5">
                                            <div class="flex items-center gap-3">
                                                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-slate-100 dark:bg-white/5 flex items-center justify-center font-black text-xs sm:text-sm text-slate-600 dark:text-slate-300 border border-black/[0.04] dark:border-white/[0.06] shadow-xs">
                                                    #{{ $index + 1 }}
                                                </span>
                                                <span class="text-sm sm:text-base font-bold text-slate-800 dark:text-white">
                                                    {{ __('Item Pengambilan') }}
                                                </span>
                                            </div>
                                            @if (count($details) > 1)
                                                <button type="button" 
                                                    @click="isRemoving = true; setTimeout(() => $wire.removeDetail({{ $index }}), 260)"
                                                    :disabled="isRemoving"
                                                    class="group/btn p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-xl transition-all duration-200 active:scale-90 cursor-pointer disabled:opacity-50"
                                                    title="{{ __('Hapus baris item') }}">
                                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 transition-transform group-hover/btn:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            @endif
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6">
                                            <!-- Pilih Item (Spans 3 cols on desktop) -->
                                            <div class="md:col-span-4 lg:col-span-3" data-tour="pilih-item">
                                                <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                                    {{ __('Pilih Item') }} <span class="text-[#F47920]">*</span>
                                                </label>
                                                <select wire:model.live="details.{{ $index }}.delivery_order_receipt_detail_id"
                                                    @change="if (details && details[{{ $index }}]) { details[{{ $index }}].delivery_order_receipt_detail_id = $event.target.value; }"
                                                    class="w-full px-4 py-3 sm:py-3.5 text-xs sm:text-sm font-semibold text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all">
                                                    <option value="">-- {{ __('Pilih Item') }} --</option>
                                                    @foreach ($available_po_items as $item)
                                                        @php
                                                            $isAlreadySelected = collect($details)->contains(function($d, $k) use ($item, $index) {
                                                                return $k != $index && ($d['delivery_order_receipt_detail_id'] == $item['id']);
                                                            });
                                                        @endphp
                                                        <option value="{{ $item['id'] }}" {{ $isAlreadySelected ? 'disabled' : '' }}>
                                                            {{ __('Item') }} {{ $item['item_no'] }}{{ $isAlreadySelected ? ' (' . __('Dipilih') . ')' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error("details.{$index}.delivery_order_receipt_detail_id")
                                                    <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                                                @enderror
                                            </div>

                                            <!-- Deskripsi Material (Spans 5 cols on desktop) -->
                                            <div class="md:col-span-8 lg:col-span-5" data-tour="deskripsi">
                                                <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">
                                                    {{ __('Deskripsi') }}
                                                </label>
                                                <div class="w-full px-4 py-3 sm:py-3.5 text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-100 bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 min-h-[48px] sm:min-h-[52px] flex items-center">
                                                    @if (!empty($detail['description']))
                                                        <span class="line-clamp-2 leading-relaxed" title="{{ $detail['description'] }}">
                                                            {{ $detail['description'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-slate-400 dark:text-slate-500 italic font-normal">
                                                            {{ __('Pilih item terlebih dahulu...') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Quantity Input & Max BOH (Spans 4 cols on desktop) -->
                                            <div class="md:col-span-12 lg:col-span-4 flex flex-col justify-between">
                                                <div>
                                                    <div class="flex items-center justify-between mb-2">
                                                        <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300">
                                                            {{ __('Jumlah Diminta') }} <span class="text-[#F47920]">*</span>
                                                        </label>
                                                        <!-- Available BOH Badge -->
                                                        <span class="text-xs font-bold px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400" data-tour="boh">
                                                            {{ __('Stok BOH:') }} <strong>{{ (float)($detail['boh'] ?? 0) }}</strong> {{ $detail['uoi'] ?? '' }}
                                                        </span>
                                                    </div>

                                                    <div class="relative flex items-center" data-tour="qty">
                                                        <input type="number" step="any" min="0.01" max="{{ $detail['boh'] ?? 99999 }}"
                                                            wire:model.live.debounce.300ms="details.{{ $index }}.diminta"
                                                            @input="if (details && details[{{ $index }}]) { details[{{ $index }}].diminta = $event.target.value; }"
                                                            class="w-full pr-24 pl-4 py-3 sm:py-3.5 text-base sm:text-lg font-black text-slate-900 dark:text-white bg-slate-50/80 dark:bg-black/20 rounded-2xl border border-slate-200/80 dark:border-white/10 focus:ring-2 focus:ring-[#F47920]/40 focus:border-[#F47920] transition-all"
                                                            placeholder="0.00">
                                                        
                                                        <!-- One-Tap "Ambil Max" Quick Fill Button with Spring Tactile -->
                                                        <button type="button" wire:click="fillMaxBoh({{ $index }})"
                                                            class="absolute right-2 px-3 py-1.5 text-xs font-black uppercase tracking-wider rounded-xl bg-orange-100 hover:bg-orange-200 dark:bg-orange-500/20 dark:hover:bg-orange-500/30 text-[#F47920] active:scale-90 hover:scale-105 transition-all duration-150 ease-[cubic-bezier(0.34,1.4,0.64,1)] cursor-pointer shadow-xs">
                                                            {{ __('Max') }}
                                                        </button>
                                                    </div>

                                                    @error("details.{$index}.diminta")
                                                        <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                @if ((float)($detail['diminta'] ?? 0) > (float)($detail['boh'] ?? 0) && (float)($detail['boh'] ?? 0) > 0)
                                                    <div class="mt-2 text-xs font-bold text-red-500 flex items-center gap-1.5">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                        {{ __('Melebihi sisa stok BOH gudang!') }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Selected Material Quick Specs Summary (SN, Lokasi, Satuan, Status 105) -->
                                        @if (!empty($detail['delivery_order_receipt_detail_id']))
                                            <div class="mt-3.5 pt-3.5 border-t border-slate-200/60 dark:border-white/5 flex flex-wrap items-center justify-between gap-2.5 animate-spring-pop">
                                                <div class="flex flex-wrap items-center gap-2" data-tour="stock-no">
                                                    <span class="px-2.5 py-1 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 text-xs font-bold border border-blue-200/60 dark:border-blue-500/20">
                                                        SN: {{ $detail['stock_no'] ?: __('Non-Stock') }}
                                                    </span>
                                                    <span class="px-2.5 py-1 rounded-xl bg-purple-50 dark:bg-purple-500/10 text-purple-700 dark:text-purple-300 text-xs font-bold border border-purple-200/60 dark:border-purple-500/20">
                                                        {{ __('Lokasi:') }} {{ $detail['location'] ?: __('Receiving') }}
                                                    </span>
                                                    <span class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-bold border border-emerald-200/60 dark:border-emerald-500/20">
                                                        {{ __('Satuan:') }} {{ $detail['uoi'] ?: 'EA' }}
                                                    </span>
                                                    @if(!empty($detail['has_non_grs']))
                                                        <span class="px-2.5 py-1 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-800 dark:text-amber-300 text-xs font-black flex items-center gap-1.5 border border-amber-300/80 dark:border-amber-500/30">
                                                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                            {{ __('Belum GRS') }}
                                                        </span>
                                                    @else
                                                        <span class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-bold flex items-center gap-1.5 border border-emerald-300/80 dark:border-emerald-500/30">
                                                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                            {{ __('Sudah GRS') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        @if (!empty($purchase_order_issued_id) && count($details) < count($available_po_items))
                            <!-- Interactive Add Next Item Card Button at Bottom of List with Spring Tactile -->
                            <button type="button" wire:click="addDetail(true)" wire:loading.attr="disabled"
                                class="w-full py-4 px-6 rounded-3xl border-2 border-dashed border-emerald-300 dark:border-emerald-500/30 hover:border-emerald-500 dark:hover:border-emerald-400 bg-emerald-50/40 hover:bg-emerald-50 dark:bg-emerald-950/10 dark:hover:bg-emerald-950/25 text-emerald-700 dark:text-emerald-300 font-bold text-xs sm:text-sm flex items-center justify-center gap-3 transition-all duration-200 active:scale-[0.98] ease-[cubic-bezier(0.34,1.4,0.64,1)] group cursor-pointer shadow-xs hover:shadow-md">
                                <div class="w-7 h-7 rounded-xl bg-emerald-500 text-white flex items-center justify-center group-hover:scale-110 group-hover:rotate-90 transition-all duration-300 ease-[cubic-bezier(0.34,1.4,0.64,1)] shadow-sm">
                                    <svg wire:loading.remove wire:target="addDetail" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    <svg wire:loading wire:target="addDetail" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </div>
                                <span wire:loading.remove wire:target="addDetail">{{ __('Tambah Baris Material Berikutnya') }} (Item #{{ count($details) + 1 }})</span>
                                <span wire:loading wire:target="addDetail">{{ __('Menambahkan baris material...') }}</span>
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 text-xs font-black">
                                    {{ count($details) }}/{{ count($available_po_items) }}
                                </span>
                            </button>
                        @endif
                    </div>
                @endif
            </div>

            <!-- STEP 4: TANDA TANGAN DIGITAL & SERAH TERIMA -->
            <div id="step-4" class="relative z-10 mb-8 sm:mb-12 group/step scroll-mt-24">
                <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-purple-600 to-indigo-800 text-white flex items-center justify-center font-black text-lg sm:text-xl shadow-lg shadow-purple-500/20 shrink-0">
                        4
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white tracking-tight">
                            {{ __('Tanda Tangan Digital') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Bubuhkan tanda tangan elektronik pemohon, pihak gudang Receiving') }}{{ $requiresIstekSignature ? __(', dan persetujuan ISTEK (karena material belum GRS)') : '' }}.
                        </p>
                    </div>
                </div>

                <div class="p-5 sm:p-8 rounded-3xl bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl border border-slate-200/70 dark:border-white/10 shadow-sm hover:shadow-md transition-all">
                    
                    @if ($requiresIstekSignature)
                        <!-- Alert Banner: Material Belum GRS -->
                        <div class="mb-6 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-start gap-3">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <div class="text-xs sm:text-sm">
                                <span class="font-bold text-amber-800 dark:text-amber-300 block mb-0.5">{{ __('Material Belum GRS (Wajib Persetujuan ISTEK)') }}</span>
                                <p class="text-amber-700/90 dark:text-amber-300/80 leading-relaxed font-medium">
                                    {!! __('Item yang Anda ambil berstatus <strong>Belum GRS</strong>. Sesuai SOP gudang Pupuk Kaltim, serah terima material yang belum terbit GRS <strong>wajib</strong> mendapatkan persetujuan dan tanda tangan dari pihak ISTEK.') !!}
                                </p>
                            </div>
                        </div>
                    @elseif(!empty($purchase_order_issued_id) && count($details) > 0 && !empty($details[0]['delivery_order_receipt_detail_id']))
                        <!-- Info Banner: Material Sudah GRS -->
                        <div class="mb-6 p-3.5 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/20 border border-emerald-200/80 dark:border-emerald-800/30 flex items-center gap-3 text-xs sm:text-sm text-emerald-800 dark:text-emerald-300 font-semibold">
                            <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{!! __('Seluruh material terpilih <strong>Sudah GRS</strong>. Tanda tangan persetujuan ISTEK tidak diperlukan.') !!}</span>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 {{ ($requiresIstekSignature || !empty($disetujui_signature)) ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-6 sm:gap-8">
                        
                        <!-- Panel 1: Tanda Tangan Peminta -->
                        <div class="p-5 rounded-2xl bg-slate-50/70 dark:bg-black/20 border border-slate-200/60 dark:border-white/5 flex flex-col justify-between" data-tour="ttd-peminta">
                            <div>
                                <div class="flex items-center justify-between mb-3 pb-3 border-b border-slate-200/60 dark:border-white/5">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Pihak 1') }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-300 text-xs font-bold">
                                        {{ __('Peminta (Karyawan)') }}
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <span class="block text-xs text-slate-400 font-medium">{{ __('Nama Pemohon:') }}</span>
                                    <span class="block text-sm sm:text-base font-bold text-slate-800 dark:text-white truncate">
                                        {{ !empty($diminta_oleh) ? $diminta_oleh : __('(Belum diisi di Langkah 1)') }}
                                    </span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">
                                        NPK: {{ !empty($npk) ? $npk : '-' }}
                                    </span>
                                </div>
                            </div>

                            <div wire:key="sig-peminta-{{ $activeDraftId ?? 'new' }}">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                    {{ __('Tanda Tangan Peminta') }} <span class="text-red-500">*</span>
                                </label>
                                <x-signature-pad wire:model="diminta_signature" id="diminta_signature"
                                    placeholder="{{ __('Tanda tangan peminta di sini...') }}" />
                                @error('diminta_signature')
                                    <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <!-- Panel 2: Tanda Tangan ISTEK (Khusus jika ada barang belum GRS atau sudah ada TTD ISTEK di draft) -->
                        @if ($requiresIstekSignature || !empty($disetujui_signature))
                            <div class="p-5 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border-2 border-amber-300 dark:border-amber-500/40 flex flex-col justify-between shadow-xs" data-tour="ttd-istek">
                                <div>
                                    <div class="flex items-center justify-between mb-3 pb-3 border-b border-amber-200/80 dark:border-amber-500/20">
                                        <span class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">{{ __('Pihak 2') }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 text-xs font-black">
                                            {{ __('ISTEK') }}
                                        </span>
                                    </div>

                                    <div class="space-y-3 mb-3">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                                {{ __('Pilih Pihak ISTEK') }} <span class="text-red-500">*</span>
                                            </label>
                                            <select wire:model.live="pilihan_istek"
                                                class="w-full px-3 py-2 text-xs sm:text-sm font-semibold text-slate-900 dark:text-white bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-white/10 focus:ring-2 focus:ring-amber-500/40 focus:border-amber-500">
                                                <option value="">-- {{ __('Pilih Penyetuju ISTEK') }} --</option>
                                                <option value="Pasarela">Pasarela</option>
                                                <option value="Joko">Joko</option>
                                                <option value="Lainnya">Lainnya...</option>
                                            </select>
                                        </div>

                                        @if ($pilihan_istek === 'Lainnya')
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama ISTEK') }}</label>
                                                <input type="text" wire:model.live.debounce.300ms="disetujui_oleh" x-model="disetujui_oleh"
                                                    class="w-full px-3 py-2 text-xs font-semibold text-slate-900 dark:text-white bg-white dark:bg-slate-800 rounded-xl border border-slate-200"
                                                    placeholder="{{ __('Nama lengkap pejabat ISTEK') }}">
                                            </div>
                                        @endif

                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('NPK ISTEK') }}</label>
                                            <input type="text" wire:model.live.debounce.300ms="disetujui_npk" x-model="disetujui_npk"
                                                class="w-full px-3 py-2 text-xs font-semibold text-slate-900 dark:text-white bg-white dark:bg-slate-800 rounded-xl border border-slate-200 disabled:opacity-60"
                                                placeholder="NPK" {{ $pilihan_istek !== 'Lainnya' ? 'disabled' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div wire:key="sig-istek-{{ $activeDraftId ?? 'new' }}">
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                        {{ __('Tanda Tangan ISTEK') }} <span class="text-red-500">*</span>
                                    </label>
                                    <x-signature-pad wire:model="disetujui_signature" id="disetujui_signature"
                                        placeholder="{{ __('Tanda tangan pihak ISTEK di sini...') }}" />
                                    @error('disetujui_signature')
                                        <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                                    @enderror
                                    @error('disetujui_oleh')
                                        <span class="text-red-500 text-xs font-semibold mt-1 block">{{ $message }}</span>
                                    @enderror
                                    @error('disetujui_npk')
                                        <span class="text-red-500 text-xs font-semibold mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <!-- Panel 3: Tanda Tangan Receiving -->
                        <div class="p-5 rounded-2xl bg-slate-50/70 dark:bg-black/20 border border-slate-200/60 dark:border-white/5 flex flex-col justify-between" data-tour="ttd-receiving">
                            <div>
                                <div class="flex items-center justify-between mb-3 pb-3 border-b border-slate-200/60 dark:border-white/5">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Petugas') }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-300 text-xs font-bold">
                                        {{ __('Gudang Receiving') }}
                                    </span>
                                </div>

                                <div class="space-y-3 mb-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                            {{ __('Pilih Petugas Gudang') }} <span class="text-red-500">*</span>
                                        </label>
                                        <select wire:model.live="pilihan_receiving"
                                            class="w-full px-3 py-2 text-xs sm:text-sm font-semibold text-slate-900 dark:text-white bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-white/10">
                                            <option value="">-- {{ __('Pilih Staf Gudang') }} --</option>
                                            @foreach ($receiving_users as $user)
                                                <option value="{{ $user['id'] }}">{{ $user['name'] }}</option>
                                            @endforeach
                                            <option value="Lainnya">Lainnya...</option>
                                        </select>
                                    </div>

                                    @if ($pilihan_receiving === 'Lainnya')
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Petugas') }}</label>
                                            <input type="text" wire:model.live.debounce.300ms="diserahkan_oleh" x-model="diserahkan_oleh"
                                                class="w-full px-3 py-2 text-xs font-semibold text-slate-900 dark:text-white bg-white dark:bg-slate-800 rounded-xl border border-slate-200"
                                                placeholder="{{ __('Nama lengkap') }}">
                                        </div>
                                    @endif

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('NPK Petugas') }}</label>
                                        <input type="text" wire:model.live.debounce.300ms="diserahkan_npk" x-model="diserahkan_npk"
                                            class="w-full px-3 py-2 text-xs font-semibold text-slate-900 dark:text-white bg-white dark:bg-slate-800 rounded-xl border border-slate-200 disabled:opacity-60"
                                            placeholder="NPK" {{ $pilihan_receiving !== 'Lainnya' ? 'disabled' : '' }}>
                                    </div>
                                </div>
                            </div>

                            <div wire:key="sig-receiving-{{ $activeDraftId ?? 'new' }}">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                    {{ __('Tanda Tangan Receiving') }} <span class="text-red-500">*</span>
                                </label>
                                <x-signature-pad wire:model="diserahkan_signature" id="diserahkan_signature"
                                    placeholder="{{ __('Tanda tangan pihak receiving di sini...') }}" />
                                @error('diserahkan_signature')
                                    <span class="text-red-500 text-xs font-semibold mt-1.5 block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- AGREEMENT CHECKBOX & SUBMIT AREA -->
            <div class="relative z-10 p-5 sm:p-8 rounded-3xl bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl border border-slate-200/70 dark:border-white/10 shadow-sm mb-8 sm:mb-12">
                
                <!-- Agreement Checkbox -->
                <div class="mb-6">
                    <label class="flex items-start gap-3 sm:gap-4 cursor-pointer group select-none">
                        <div class="relative flex items-center justify-center shrink-0 mt-0.5">
                            <input type="checkbox" wire:model.live="agreement" x-model="agreement"
                                class="peer appearance-none w-5 h-5 sm:w-6 sm:h-6 border-2 border-slate-300 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-black/20 checked:bg-[#F47920] checked:border-[#F47920] focus:ring-2 focus:ring-[#F47920]/40 transition-all cursor-pointer shadow-xs">
                            <svg class="absolute w-3.5 h-3.5 sm:w-4 sm:h-4 text-white opacity-0 peer-checked:opacity-100 pointer-events-none transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <span class="text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 group-hover:text-slate-900 dark:group-hover:text-white transition-colors leading-relaxed">
                                {{ __('Saya menyatakan bahwa data di atas diisi dengan sebenar-benarnya dan setuju untuk melakukan serah terima fisik material di Gudang Receiving Pupuk Kalimantan Timur.') }}
                            </span>
                            @error('agreement')
                                <span class="text-red-500 text-xs font-bold mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </label>
                </div>

                @error('submit')
                    <div class="mb-4 p-3.5 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-500/30 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300">
                        {{ $message }}
                    </div>
                @enderror
                @error('draft')
                    <div class="mb-4 p-3.5 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-500/30 text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300">
                        {{ $message }}
                    </div>
                @enderror

                <!-- Action Buttons (Unified for PC & Mobile - Never Hidden, Disabled when Incomplete) -->
                <div class="pt-6 border-t border-slate-200/60 dark:border-white/10 flex flex-col-reverse sm:flex-row items-center justify-between gap-4">
                    <a href="{{ url('/') }}" wire:navigate
                        class="w-full sm:w-auto text-center px-6 py-3.5 text-xs sm:text-sm font-bold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/5 rounded-2xl transition-all">
                        {!! __('&larr; Kembali ke Beranda') !!}
                    </a>

                    <div class="w-full sm:w-auto flex flex-col items-center sm:items-end gap-2">
                        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3">
                            @if ($hasDraftSupport)
                                <button type="button"
                                    wire:click="saveDraft"
                                    wire:loading.attr="disabled"
                                    wire:target="saveDraft"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 sm:py-4 text-xs sm:text-sm font-bold rounded-2xl border border-sky-300 dark:border-sky-500/40 bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/40 dark:hover:bg-sky-900/50 text-[#0A4F86] dark:text-sky-300 transition-all cursor-pointer">
                                    <svg wire:loading.remove wire:target="saveDraft" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                                    </svg>
                                    <svg wire:loading wire:target="saveDraft" class="animate-spin h-4 w-4 text-current" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    <span wire:loading.remove wire:target="saveDraft">{{ $activeDraftId ? __('Perbarui Draft') : __('Simpan Draft') }}</span>
                                    <span wire:loading wire:target="saveDraft">{{ __('Menyimpan Draft...') }}</span>
                                </button>
                            @endif

                            <button type="button"
                                @click="handleFormSubmit()"
                                wire:loading.attr="disabled"
                                wire:target="confirmSubmit"
                                :class="isFormReady() 
                                    ? 'text-white bg-gradient-to-r from-[#F47920] to-[#BE5A27] hover:from-orange-500 hover:to-orange-700 shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:-translate-y-0.5 active:scale-98 cursor-pointer' 
                                    : 'text-amber-800 dark:text-amber-200 bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-700/50 hover:bg-amber-100 dark:hover:bg-amber-900/40 cursor-pointer shadow-none'"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 sm:px-12 py-3.5 sm:py-4 text-sm sm:text-base font-black rounded-2xl transition-all duration-300">
                                
                                <template x-if="isFormReady()">
                                    <svg wire:loading.remove wire:target="confirmSubmit" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </template>
                                <template x-if="!isFormReady()">
                                    <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </template>

                                <svg wire:loading wire:target="confirmSubmit" class="animate-spin h-5 w-5 text-current" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>

                                <span wire:loading.remove wire:target="confirmSubmit" x-text="isFormReady() ? '{{ __('Kirim MIR') }}' : '{{ __('Lengkapi & Kirim MIR') }}'"></span>
                                <span wire:loading wire:target="confirmSubmit">{{ __('Memvalidasi Formulir...') }}</span>
                            </button>
                        </div>

                        <div x-show="!isFormReady() && getFirstMissingField()" 
                             @click="focusFirstMissingField()"
                             class="flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-amber-600 dark:text-amber-400 text-center sm:text-right cursor-pointer hover:underline transition-all">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ __('Belum lengkap:') }} <strong class="underline font-bold" x-text="getFirstMissingField()?.name"></strong> {{ __('(Klik untuk langsung ke field ini)') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STICKY BOTTOM ACTION BAR (Apple Floating Glass Bar) -->
            <div class="fixed bottom-0 inset-x-0 z-30 bg-white/85 dark:bg-[#070e18]/90 backdrop-blur-2xl border-t border-black/[0.06] dark:border-white/[0.08] shadow-[0_-8px_30px_rgba(0,0,0,0.08)] transition-all duration-300">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-2 sm:py-2.5 flex items-center justify-between gap-3 min-h-[3.5rem] sm:min-h-[4rem]">
                    <!-- Left: Status Indikator Field Kosong & Navigasi Cepat -->
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <template x-if="!isFormReady() && getFirstMissingField()">
                            <button type="button" @click="focusFirstMissingField()"
                                class="group inline-flex items-center gap-2 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full bg-amber-500/10 hover:bg-amber-500/15 active:scale-95 border border-amber-500/25 text-amber-800 dark:text-amber-200 text-xs sm:text-sm font-semibold transition-all text-left cursor-pointer truncate max-w-[220px] sm:max-w-md">
                                <span class="relative flex h-2 w-2 shrink-0">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-500 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                </span>
                                <span class="truncate">
                                    {{ __('Perlu diisi:') }} <strong class="underline decoration-amber-500/60 underline-offset-2" x-text="getFirstMissingField()?.name"></strong>
                                </span>
                                <span class="hidden sm:inline-flex items-center text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 group-hover:translate-x-0.5 transition-transform shrink-0">
                                    &rarr;
                                </span>
                            </button>
                        </template>
                        <template x-if="isFormReady()">
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 dark:text-emerald-300 text-xs sm:text-sm font-semibold truncate">
                                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span class="truncate">{{ __('Formulir Lengkap & Siap Diajukan') }}</span>
                            </div>
                        </template>
                    </div>

                    <!-- Right: Tombol Simpan Draft & Kirim Sticky -->
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($hasDraftSupport)
                            <button type="button"
                                wire:click="saveDraft"
                                wire:loading.attr="disabled"
                                wire:target="saveDraft"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-5 py-2 sm:py-2.5 text-xs sm:text-sm font-semibold rounded-full border border-sky-500/35 bg-sky-500/10 hover:bg-sky-500/20 text-[#0A4F86] dark:text-sky-300 active:scale-95 transition-all duration-200 cursor-pointer">
                                <svg wire:loading.remove wire:target="saveDraft" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                                </svg>
                                <svg wire:loading wire:target="saveDraft" class="animate-spin h-4 w-4 text-current" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span wire:loading.remove wire:target="saveDraft" class="hidden sm:inline">{{ $activeDraftId ? __('Perbarui Draft') : __('Simpan Draft') }}</span>
                                <span wire:loading.remove wire:target="saveDraft" class="sm:hidden">{{ __('Draft') }}</span>
                                <span wire:loading wire:target="saveDraft">{{ __('Menyimpan...') }}</span>
                            </button>
                        @endif

                        <button type="button"
                            @click="handleFormSubmit()"
                            wire:loading.attr="disabled"
                            wire:target="confirmSubmit"
                            :class="isFormReady() 
                                ? 'text-white bg-[#F47920] hover:bg-[#e06b18] shadow-md shadow-[#F47920]/25 hover:-translate-y-0.5 active:scale-95 cursor-pointer' 
                                : 'text-amber-900 dark:text-amber-100 bg-amber-500/20 hover:bg-amber-500/25 border border-amber-500/30 active:scale-95 cursor-pointer'"
                            class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-4 sm:px-7 py-2 sm:py-2.5 text-xs sm:text-sm font-semibold rounded-full transition-all duration-200">
                            
                            <template x-if="isFormReady()">
                                <svg wire:loading.remove wire:target="confirmSubmit" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </template>
                            <template x-if="!isFormReady()">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </template>
                            
                            <svg wire:loading wire:target="confirmSubmit" class="animate-spin h-4 w-4 text-current" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>

                            <span wire:loading.remove wire:target="confirmSubmit" x-text="isFormReady() ? '{{ __('Kirim MIR') }}' : '{{ __('Cek Form') }}'"></span>
                            <span wire:loading wire:target="confirmSubmit">{{ __('Memvalidasi...') }}</span>
                        </button>
                    </div>
                </div>
            </div>

        </form>
    </div>

    <!-- Confirmation Modal / Dialog -->
    @if ($showConfirmModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-6" x-data="{ show: false }" x-init="setTimeout(() => show = true, 50)">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm transition-opacity"
                :class="show ? 'opacity-100' : 'opacity-0'" wire:click="$set('showConfirmModal', false)"></div>

            <!-- Modal Content -->
            <div class="relative w-full max-w-lg bg-white dark:bg-slate-900 rounded-3xl shadow-2xl overflow-hidden border border-slate-200 dark:border-white/10 transition-all transform"
                :class="show ? 'opacity-100 translate-y-0 scale-100' : 'opacity-0 translate-y-8 scale-95'">
                
                <div class="p-6 sm:p-8">
                    <div class="w-14 h-14 bg-orange-100 dark:bg-orange-500/20 text-[#F47920] rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>

                    <div class="text-center mb-6">
                        <h3 class="text-xl font-black text-slate-800 dark:text-white mb-2">{{ __('Konfirmasi Pengajuan MIR') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium">
                            {{ __('Pastikan data pemohon, nomor PO, dan jumlah material yang diambil sudah sesuai dengan kebutuhan sebelum disimpan ke sistem.') }}
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-black/20 border border-slate-200/60 dark:border-white/5 space-y-2 mb-6 text-xs sm:text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-400">{{ __('Peminta:') }}</span>
                            <span class="font-bold text-slate-800 dark:text-white">{{ $diminta_oleh }} (NPK: {{ $npk }})</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">{{ __('Departemen:') }}</span>
                            <span class="font-bold text-slate-800 dark:text-white">{{ $departemen }} / {{ $bagian }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">{{ __('Total Material:') }}</span>
                            <span class="font-bold text-[#F47920]">{{ count($details) }} {{ __('Item') }}</span>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-3">
                        <button type="button" wire:click="$set('showConfirmModal', false)"
                            class="flex-1 px-5 py-3 text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-xl transition-colors">
                            {{ __('Batal') }}
                        </button>
                        <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                            class="flex-1 px-5 py-3 text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-[#F47920] to-[#BE5A27] hover:from-orange-500 hover:to-orange-700 disabled:opacity-75 disabled:cursor-wait rounded-xl transition-all shadow-md shadow-orange-500/30 flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="submit">{{ __('Ya, Kirim Sekarang') }}</span>
                            <svg wire:loading wire:target="submit" class="animate-spin h-4 w-4 text-white" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span wire:loading wire:target="submit">{{ __('Memproses...') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Success Modal -->
    @if ($showSuccessMessage)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4" x-data="{ show: false }" x-init="setTimeout(() => show = true, 50)">
            <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" wire:click="$set('showSuccessMessage', false)"></div>
            <div class="relative bg-white dark:bg-slate-900 w-full max-w-sm rounded-3xl p-6 sm:p-8 text-center shadow-2xl border border-slate-200 dark:border-white/10">
                <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h3 class="text-xl font-black text-slate-800 dark:text-white mb-2">{{ __('Pengajuan Berhasil!') }}</h3>
                @if ($lastSubmittedMirNumber !== '')
                    <div class="inline-block px-3 py-1 rounded-full bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-700 dark:text-slate-200 mb-3">
                        {{ $lastSubmittedMirNumber }}
                    </div>
                @endif
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mb-6 font-medium">
                    {{ __('Dokumen Material Issue Request (MIR) telah berhasil dibuat dan disimpan ke sistem database gudang Receiving.') }}
                </p>
                <button type="button" wire:click="$set('showSuccessMessage', false)"
                    class="w-full py-3 text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all shadow-md shadow-emerald-600/30 cursor-pointer">
                    {{ __('Selesai') }}
                </button>
            </div>
        </div>
    @endif

    <!-- Draft Saved Modal -->
    @if ($showDraftSavedModal)
        <div x-data="{}" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" wire:click="$set('showDraftSavedModal', false)"></div>
            <div class="relative bg-white dark:bg-slate-900 w-full max-w-md rounded-3xl p-6 sm:p-8 text-center shadow-2xl border border-slate-200 dark:border-white/10">
                <div class="w-14 h-14 bg-sky-100 dark:bg-sky-500/20 text-[#0A4F86] dark:text-sky-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                </div>
                <h3 class="text-xl font-black text-slate-800 dark:text-white mb-2">{{ __('Draft MIR Tersimpan') }}</h3>
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-500/30 text-sm font-extrabold text-[#0A4F86] dark:text-sky-300 mb-3">
                    <span>{{ $lastSavedDraftCode }}</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mb-5 leading-relaxed">
                    {{ __('Data formulir dan tanda tangan yang sudah dibubuhkan (termasuk tanda tangan ISTEK) tersimpan di sistem. Saat pengambilan barang malam hari, buka kembali draft ini melalui tombol Daftar Draft MIR atau tautan langsung di bawah.') }}
                </p>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <button type="button"
                        @click="$dispatch('copy-draft-link', { url: @js(route('frontend.mir.create', ['draft' => $lastSavedDraftCode])) })"
                        class="flex-1 py-3 px-4 text-xs sm:text-sm font-bold text-[#0A4F86] dark:text-sky-300 bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/50 dark:hover:bg-sky-900/50 border border-sky-200 dark:border-sky-500/30 rounded-xl transition-colors cursor-pointer">
                        {{ __('Salin Link Draft') }}
                    </button>
                    <button type="button" wire:click="$set('showDraftSavedModal', false)"
                        class="flex-1 py-3 px-4 text-xs sm:text-sm font-bold text-white bg-[#0A4F86] hover:bg-[#083f6c] rounded-xl transition-colors cursor-pointer">
                        {{ __('Tutup') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Saved Drafts List Modal -->
    @if ($showDraftListModal)
        <div x-data="{}" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" wire:click="$set('showDraftListModal', false)"></div>
            <div class="relative bg-white dark:bg-slate-900 w-full max-w-2xl max-h-[85vh] flex flex-col rounded-3xl shadow-2xl border border-slate-200 dark:border-white/10 overflow-hidden">
                <!-- Modal Header -->
                <div class="px-5 sm:px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">{{ __('Daftar Draft MIR Tersimpan') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Pilih draft untuk melanjutkan pengisian dan tanda tangan saat pengambilan barang.') }}</p>
                    </div>
                    <button type="button" wire:click="$set('showDraftListModal', false)"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/10 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Search Input -->
                <div class="px-5 sm:px-6 py-3 border-b border-slate-200/70 dark:border-white/10 bg-slate-50/70 dark:bg-black/20">
                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" wire:model.live.debounce.300ms="draftSearch"
                            placeholder="{{ __('Cari kode draft, nomor PO, nama peminta, NPK, atau nama ISTEK...') }}"
                            class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-sm font-medium rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                    </div>
                </div>

                <!-- Draft List Body -->
                <div class="p-5 sm:p-6 overflow-y-auto space-y-3 flex-1">
                    @forelse ($savedDrafts as $draft)
                        @php
                            $draftPo = $draft->purchaseOrderIssued?->purchase_order_no ?: ($draft->po_number ?: '-');
                            $draftItems = is_array($draft->draft_payload['details'] ?? null)
                                ? collect($draft->draft_payload['details'])->filter(fn ($r) => !empty($r['delivery_order_receipt_detail_id']))->count()
                                : 0;
                            $savedTime = ($draft->draft_saved_at ?? $draft->updated_at)?->timezone('Asia/Makassar')->format('d/m/Y H:i');
                            $isCurrent = $activeDraftId === $draft->id;
                        @endphp
                        <div class="p-4 rounded-2xl border transition-all {{ $isCurrent ? 'border-sky-400 bg-sky-50/60 dark:bg-sky-950/30' : 'border-slate-200 dark:border-white/10 bg-slate-50/50 dark:bg-white/[0.02]' }}">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                                            {{ $draft->draft_code ?? ('Draft #'.$draft->id) }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md bg-slate-200/80 dark:bg-white/10 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                            PO {{ $draftPo }}
                                        </span>
                                        @if ($draftItems > 0)
                                            <span class="px-2 py-0.5 rounded-md bg-orange-100 dark:bg-orange-500/20 text-[11px] font-bold text-[#BE5A27] dark:text-orange-300">
                                                {{ $draftItems }} Item
                                            </span>
                                        @endif
                                        @if ($isCurrent)
                                            <span class="px-2 py-0.5 rounded-md bg-sky-600 text-white text-[10px] font-bold">
                                                {{ __('Sedang Dibuka') }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="text-xs text-slate-600 dark:text-slate-300 flex flex-wrap gap-x-3 gap-y-1">
                                        <span><strong>Peminta:</strong> {{ $draft->diminta_oleh ?: '-' }} {{ $draft->npk ? '('.$draft->npk.')' : '' }}</span>
                                        @if ($draft->departemen)
                                            <span><strong>Dept:</strong> {{ $draft->departemen }}</span>
                                        @endif
                                        @if ($draft->disetujui_oleh)
                                            <span><strong>ISTEK:</strong> {{ $draft->disetujui_oleh }}</span>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @if (!empty($draft->disetujui_signature))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                                ✓ TTD ISTEK Tersimpan
                                            </span>
                                        @endif
                                        @if (!empty($draft->diminta_signature))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                                ✓ TTD Peminta Tersimpan
                                            </span>
                                        @endif
                                        @if (!empty($draft->diserahkan_signature))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                                ✓ TTD Receiving Tersimpan
                                            </span>
                                        @endif
                                        @if ($savedTime)
                                            <span class="text-[11px] text-slate-400">
                                                Disimpan {{ $savedTime }} WITA
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap sm:flex-col items-stretch gap-1.5 shrink-0">
                                    <button type="button" wire:click="loadDraft({{ $draft->id }})"
                                        class="px-3.5 py-2 rounded-xl bg-[#0A4F86] hover:bg-[#083f6c] text-white text-xs font-bold transition-colors cursor-pointer">
                                        {{ __('Lanjutkan Draft') }}
                                    </button>
                                    <div class="flex items-center gap-1.5">
                                        @if (!empty($draft->draft_code))
                                            <button type="button"
                                                @click="$dispatch('copy-draft-link', { url: @js(route('frontend.mir.create', ['draft' => $draft->draft_code])) })"
                                                class="flex-1 px-2.5 py-1.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200 dark:border-white/10 text-[11px] font-semibold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer">
                                                {{ __('Salin Link') }}
                                            </button>
                                        @endif
                                        <button type="button"
                                            wire:click="deleteDraft({{ $draft->id }})"
                                            wire:confirm="{{ __('Hapus draft MIR ini? Tanda tangan yang tersimpan di draft ini juga akan dihapus.') }}"
                                            class="px-2.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 dark:bg-red-950/40 dark:hover:bg-red-900/50 text-red-600 dark:text-red-300 border border-red-200 dark:border-red-500/30 text-[11px] font-semibold transition-colors cursor-pointer">
                                            {{ __('Hapus') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center">
                            <p class="text-sm font-bold text-slate-700 dark:text-slate-200 mb-1">{{ __('Belum ada Draft MIR tersimpan') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Gunakan tombol Simpan Draft di formulir untuk menyimpan pengisian sementara beserta tanda tangan ISTEK untuk pengambilan malam hari.') }}
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- Floating Guide Button (Panduan Pengisian Shepherd.js - Posisi Nyaman di Atas Sticky Bar) -->
    <div x-data="tourGuide()"
         @chat-toggled.window="isChatOpen = $event.detail.isOpen"
         x-show="!isChatOpen"
         class="fixed bottom-[4.75rem] sm:bottom-[5.25rem] left-4 sm:left-6 md:left-8 z-40 group select-none">
        <button type="button" @click.prevent="startTour()"
            class="relative flex items-center gap-2 px-3.5 py-2 sm:px-4 sm:py-2.5 bg-white/90 dark:bg-[#0c1626]/90 hover:bg-white dark:hover:bg-[#0f1d33] text-slate-800 dark:text-white rounded-full shadow-lg hover:shadow-xl border border-black/[0.08] dark:border-white/[0.12] backdrop-blur-2xl active:scale-95 transition-all duration-200 cursor-pointer">
            <span class="relative flex h-2 w-2 shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F47920] opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-[#F47920]"></span>
            </span>
            <svg class="w-4 h-4 text-[#F47920] group-hover:rotate-12 transition-transform duration-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
            </svg>
            <span class="font-semibold text-xs sm:text-sm tracking-wide text-slate-800 dark:text-white whitespace-nowrap">
                <span class="sm:hidden">{{ __('Panduan') }}</span>
                <span class="hidden sm:inline">{{ __('Panduan Pengisian') }}</span>
            </span>
            <span class="hidden md:inline-flex items-center px-2 py-0.5 rounded-full bg-[#F47920]/10 text-[10px] font-bold uppercase text-[#F47920] tracking-wider border border-[#F47920]/20">
                {{ __('15 Langkah') }}
            </span>
        </button>
    </div>

    <!-- Shepherd CSS Tweaks & Floating Widgets Offset -->
    <style>
        @keyframes shepherdPop {
            0% { opacity: 0; transform: scale(0.92) translateY(12px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }

        .shepherd-element {
            border-radius: 1.5rem !important;
            background: rgba(255, 255, 255, 0.97) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(244, 121, 32, 0.3) !important;
            box-shadow: 0 25px 50px -12px rgba(10, 79, 134, 0.25), 0 0 30px rgba(244, 121, 32, 0.12) !important;
            max-width: 380px !important;
            z-index: 99999 !important;
            overflow: hidden !important;
            animation: shepherdPop 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
            font-family: inherit !important;
        }

        .dark .shepherd-element {
            background: rgba(15, 23, 42, 0.96) !important;
            border: 1px solid rgba(244, 121, 32, 0.35) !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.75), 0 0 25px rgba(244, 121, 32, 0.2) !important;
        }

        .shepherd-element .shepherd-header {
            background: transparent !important;
            padding: 1.25rem 1.25rem 0.5rem !important;
            border-bottom: none !important;
            display: flex !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
        }

        .shepherd-element .shepherd-title {
            font-size: 1rem !important;
            font-weight: 900 !important;
            color: #0f172a !important;
            width: 100% !important;
            margin: 0 !important;
            line-height: 1.3 !important;
        }
        .dark .shepherd-element .shepherd-title {
            color: #f8fafc !important;
        }

        .shepherd-element .shepherd-cancel-icon {
            color: #94a3b8 !important;
            font-size: 1.4rem !important;
            font-weight: 400 !important;
            transition: all 0.2s ease !important;
            padding: 0.25rem !important;
            border-radius: 0.5rem !important;
            line-height: 1 !important;
        }
        .shepherd-element .shepherd-cancel-icon:hover {
            color: #ef4444 !important;
            transform: rotate(90deg) scale(1.15) !important;
        }

        .shepherd-element .shepherd-text {
            padding: 0.5rem 1.25rem 0.75rem !important;
            font-size: 0.875rem !important;
            line-height: 1.6 !important;
            color: #475569 !important;
        }
        .dark .shepherd-element .shepherd-text {
            color: #cbd5e1 !important;
        }

        .shepherd-element .shepherd-footer {
            padding: 0.75rem 1.25rem 1.25rem !important;
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 0.5rem !important;
            border-top: 1px solid rgba(226, 232, 240, 0.6) !important;
        }
        .dark .shepherd-element .shepherd-footer {
            border-top-color: rgba(255, 255, 255, 0.08) !important;
        }

        .shepherd-button {
            border-radius: 0.875rem !important;
            font-weight: 800 !important;
            font-size: 0.8125rem !important;
            padding: 0.55rem 1.1rem !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            cursor: pointer !important;
        }
        .shepherd-button:active {
            transform: scale(0.96) !important;
        }

        .shepherd-button-primary {
            background: linear-gradient(135deg, #F47920 0%, #BE5A27 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(244, 121, 32, 0.35) !important;
        }
        .shepherd-button-primary:hover {
            box-shadow: 0 6px 20px rgba(244, 121, 32, 0.5) !important;
            transform: translateY(-1px) !important;
        }

        .shepherd-button-secondary {
            background: #f1f5f9 !important;
            color: #475569 !important;
            border: 1px solid #e2e8f0 !important;
        }
        .shepherd-button-secondary:hover {
            background: #e2e8f0 !important;
            color: #0f172a !important;
        }
        .dark .shepherd-button-secondary {
            background: rgba(255, 255, 255, 0.08) !important;
            color: #cbd5e1 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        .dark .shepherd-button-secondary:hover {
            background: rgba(255, 255, 255, 0.14) !important;
            color: #ffffff !important;
        }

        .shepherd-arrow:before {
            background: rgba(255, 255, 255, 0.98) !important;
            border: 1px solid rgba(244, 121, 32, 0.3) !important;
        }
        .dark .shepherd-arrow:before {
            background: #0f172a !important;
            border-color: rgba(244, 121, 32, 0.4) !important;
        }

        /* Target Spotlight Glow */
        .shepherd-target.shepherd-enabled {
            box-shadow: 0 0 0 4px rgba(244, 121, 32, 0.4), 0 0 30px rgba(244, 121, 32, 0.25) !important;
            border-radius: 1.25rem !important;
            transition: all 0.3s ease !important;
            z-index: 99990 !important;
            position: relative !important;
        }

        #chatbot-widget-container {
            bottom: 4.75rem !important;
            right: 1rem !important;
        }
        @media (min-width: 640px) {
            #chatbot-widget-container {
                bottom: 5.25rem !important;
                right: 1.5rem !important;
            }
        }
    </style>

    <script>
        function mirFormMethods() {
            return {
                onSignatureChange(detail) {
                    if (!detail || !detail.id) return;
                    if (detail.id === 'diminta_signature') {
                        this.hasDimintaSig = detail.hasSignature;
                        this.diminta_signature = detail.value;
                    } else if (detail.id === 'diserahkan_signature') {
                        this.hasDiserahkanSig = detail.hasSignature;
                        this.diserahkan_signature = detail.value;
                    } else if (detail.id === 'disetujui_signature') {
                        this.hasDisetujuiSig = detail.hasSignature;
                        this.disetujui_signature = detail.value;
                    }
                },
                hasVal(v) {
                    return v !== null && v !== undefined && String(v).trim().length > 0;
                },
                getFirstMissingField() {
                    // 1. Informasi Peminta (Langkah 1)
                    const diminta = this.diminta_oleh ?? (this.$wire ? this.$wire.diminta_oleh : null);
                    if (!this.hasVal(diminta)) {
                        return {
                            name: @js(__('Nama Peminta')),
                            step: 1,
                            selector: '[data-tour="nama-peminta"] input',
                            message: @js(__('Silakan isi Nama Peminta terlebih dahulu'))
                        };
                    }
                    const npk = this.npk ?? (this.$wire ? this.$wire.npk : null);
                    if (!this.hasVal(npk)) {
                        return {
                            name: @js(__('NPK Karyawan')),
                            step: 1,
                            selector: '[data-tour="npk"] input',
                            message: @js(__('Silakan isi NPK Karyawan terlebih dahulu'))
                        };
                    }
                    const noHp = this.no_hp ?? (this.$wire ? this.$wire.no_hp : null);
                    if (!this.hasVal(noHp)) {
                        return {
                            name: @js(__('No. Handphone (WA)')),
                            step: 1,
                            selector: '[data-tour="no-hp"] input',
                            message: @js(__('Silakan isi No. Handphone (WhatsApp) terlebih dahulu'))
                        };
                    }
                    const dept = this.departemen ?? (this.$wire ? this.$wire.departemen : null);
                    if (!this.hasVal(dept)) {
                        return {
                            name: @js(__('Departemen')),
                            step: 1,
                            selector: '[data-tour="departemen"] input',
                            message: @js(__('Silakan isi nama Departemen terlebih dahulu'))
                        };
                    }
                    const bagian = this.bagian ?? (this.$wire ? this.$wire.bagian : null);
                    if (!this.hasVal(bagian)) {
                        return {
                            name: @js(__('Bagian / Seksi')),
                            step: 1,
                            selector: '[data-tour="bagian"] input',
                            message: @js(__('Silakan isi Bagian / Seksi terlebih dahulu'))
                        };
                    }

                    // 2. Tanggal, PO, & Keperluan (Langkah 2)
                    const tgl = this.tanggal ?? (this.$wire ? this.$wire.tanggal : null);
                    if (!this.hasVal(tgl)) {
                        return {
                            name: @js(__('Tanggal Pengajuan')),
                            step: 2,
                            selector: '[data-tour="tanggal"] input',
                            message: @js(__('Silakan pilih Tanggal Pengajuan'))
                        };
                    }
                    const poId = this.purchase_order_issued_id ?? (this.$wire ? this.$wire.purchase_order_issued_id : null);
                    if (!poId) {
                        return {
                            name: @js(__('Nomor Purchase Order (PO)')),
                            step: 2,
                            selector: '[data-tour="po"] input, [data-tour="search-mode"]',
                            message: @js(__('Silakan cari dan pilih Nomor PO terlebih dahulu'))
                        };
                    }
                    const kegunaan = this.digunakan_untuk ?? (this.$wire ? this.$wire.digunakan_untuk : null);
                    if (!this.hasVal(kegunaan)) {
                        return {
                            name: @js(__('Peruntukan / Keperluan Material')),
                            step: 2,
                            selector: '[data-tour="kegunaan"] textarea',
                            message: @js(__('Silakan isi tujuan / peruntukan material'))
                        };
                    }

                    // 3. Detail Material (Langkah 3)
                    const rawDetails = this.details ?? (this.$wire ? this.$wire.details : null);
                    const items = Array.isArray(rawDetails) ? rawDetails : Object.values(rawDetails || {});
                    if (items.length === 0) {
                        return {
                            name: @js(__('Tambah Baris Material')),
                            step: 3,
                            selector: '[data-tour="tambah-item"], button[wire\\:click*="addDetail"]',
                            message: @js(__('Silakan tambahkan minimal 1 baris material'))
                        };
                    }
                    for (let i = 0; i < items.length; i++) {
                        const item = items[i];
                        if (!item || !item.delivery_order_receipt_detail_id) {
                            return {
                                name: @js(__('Pilih Item Material (Baris #:row)')).replace(':row', i + 1),
                                step: 3,
                                selector: `.material-item-card:nth-of-type(${i + 1}) select, [data-tour="pilih-item"] select`,
                                message: @js(__('Silakan pilih item material pada baris #:row')).replace(':row', i + 1)
                            };
                        }
                        const qty = parseFloat(item.diminta);
                        if (isNaN(qty) || qty <= 0) {
                            return {
                                name: @js(__('Jumlah Diminta (Baris #:row)')).replace(':row', i + 1),
                                step: 3,
                                selector: `.material-item-card:nth-of-type(${i + 1}) input[type="number"], [data-tour="qty"] input`,
                                message: @js(__('Silakan tentukan kuantitas yang diminta pada baris #:row')).replace(':row', i + 1)
                            };
                        }
                        const boh = parseFloat(item.boh || 0);
                        if (boh > 0 && qty > boh) {
                            return {
                                name: @js(__('Qty Melebihi Stok BOH (Baris #:row)')).replace(':row', i + 1),
                                step: 3,
                                selector: `.material-item-card:nth-of-type(${i + 1}) input[type="number"]`,
                                message: @js(__('Jumlah diminta baris #:row melebihi sisa stok gudang')).replace(':row', i + 1)
                            };
                        }
                    }

                    // 4. Tanda Tangan Peminta (Langkah 4)
                    const hasPeminta = Boolean(this.hasDimintaSig || this.diminta_signature || (this.$wire ? this.$wire.diminta_signature : null));
                    if (!hasPeminta) {
                        return {
                            name: @js(__('Tanda Tangan Peminta')),
                            step: 4,
                            selector: '[data-tour="ttd-peminta"]',
                            message: @js(__('Silakan bubuhkan tanda tangan peminta'))
                        };
                    }

                    // 5. Petugas & Tanda Tangan Receiving (Langkah 4)
                    const diserahkanOleh = this.diserahkan_oleh ?? (this.$wire ? this.$wire.diserahkan_oleh : null);
                    const diserahkanNpk = this.diserahkan_npk ?? (this.$wire ? this.$wire.diserahkan_npk : null);
                    if (!this.hasVal(diserahkanOleh) || !this.hasVal(diserahkanNpk)) {
                        return {
                            name: @js(__('Petugas Gudang Receiving')),
                            step: 4,
                            selector: '[data-tour="ttd-receiving"] select, [data-tour="ttd-receiving"] input',
                            message: @js(__('Silakan tentukan atau isi nama dan NPK petugas gudang Receiving'))
                        };
                    }
                    const hasReceiving = Boolean(this.hasDiserahkanSig || this.diserahkan_signature || (this.$wire ? this.$wire.diserahkan_signature : null));
                    if (!hasReceiving) {
                        return {
                            name: @js(__('Tanda Tangan Petugas Receiving')),
                            step: 4,
                            selector: '[data-tour="ttd-receiving"]',
                            message: @js(__('Silakan bubuhkan tanda tangan petugas gudang Receiving'))
                        };
                    }

                    // 6. ISTEK (Jika Material Belum GRS)
                    const reqIstek = Boolean(this.requiresIstekSignature ?? (this.$wire ? this.$wire.requiresIstekSignature : null));
                    if (reqIstek) {
                        const disetujuiOleh = this.disetujui_oleh ?? (this.$wire ? this.$wire.disetujui_oleh : null);
                        const disetujuiNpk = this.disetujui_npk ?? (this.$wire ? this.$wire.disetujui_npk : null);
                        if (!this.hasVal(disetujuiOleh) || !this.hasVal(disetujuiNpk)) {
                            return {
                                name: @js(__('Penyetuju ISTEK')),
                                step: 4,
                                selector: '[data-tour="ttd-istek"] select, [data-tour="ttd-istek"] input',
                                message: @js(__('Silakan pilih atau isi nama pejabat penyetuju ISTEK'))
                            };
                        }
                        const hasIstek = Boolean(this.hasDisetujuiSig || this.disetujui_signature || (this.$wire ? this.$wire.disetujui_signature : null));
                        if (!hasIstek) {
                            return {
                                name: @js(__('Tanda Tangan ISTEK')),
                                step: 4,
                                selector: '[data-tour="ttd-istek"]',
                                message: @js(__('Silakan bubuhkan tanda tangan persetujuan pihak ISTEK'))
                            };
                        }
                    }

                    // 7. Persetujuan Syarat & Ketentuan
                    const agreed = Boolean(this.agreement ?? (this.$wire ? this.$wire.agreement : null));
                    if (!agreed) {
                        return {
                            name: @js(__('Centang Pernyataan & Persetujuan')),
                            step: 4,
                            selector: 'input[x-model="agreement"], input[wire\\:model*="agreement"]',
                            message: @js(__('Silakan centang persetujuan serah terima di bagian bawah'))
                        };
                    }

                    return null;
                },
                isFormReady() {
                    return this.getFirstMissingField() === null;
                },
                focusFirstMissingField() {
                    const missing = this.getFirstMissingField();
                    if (!missing) {
                        return true;
                    }

                    this.triggerToast(missing.message, 'warning');

                    const el = document.querySelector(missing.selector);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });

                        setTimeout(() => {
                            const focusTarget = el.matches('input, select, textarea, button') 
                                ? el 
                                : el.querySelector('input, select, textarea, button') || el;

                            if (typeof focusTarget.focus === 'function') {
                                try { focusTarget.focus({ preventScroll: true }); } catch (e) { focusTarget.focus(); }
                            }
                        }, 280);
                    }

                    return false;
                },
                handleFormSubmit() {
                    if (!this.isFormReady()) {
                        this.focusFirstMissingField();
                        return;
                    }
                    if (this.$wire) {
                        this.$wire.confirmSubmit();
                    }
                },
                scrollToStep(num) {
                    const el = document.getElementById('step-' + num);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                },
                triggerToast(msg, type = 'success') {
                    this.toastMessage = msg;
                    this.toastType = type;
                    this.showToast = true;
                    clearTimeout(this.toastTimeout);
                    this.toastTimeout = setTimeout(() => {
                        this.showToast = false;
                    }, 2800);
                },
                setKegunaan(val) {
                    this.digunakan_untuk = val;
                    if (this.$wire) {
                        this.$wire.set('digunakan_untuk', val);
                    }
                }
            };
        }
        window.mirFormMethods = mirFormMethods;

        function tourGuide() {
            return {
                isChatOpen: false,
                tourObj: null,
                init() {
                    window.startFormTour = () => this.startTour();
                    window.startTour = () => this.startTour();
                    let shepherdAttempts = 0;
                    const checkShepherd = setInterval(() => {
                        shepherdAttempts++;
                        if (window.Shepherd) {
                            clearInterval(checkShepherd);
                            this.initShepherdTour();
                        } else if (shepherdAttempts >= 100) {
                            clearInterval(checkShepherd);
                        }
                    }, 100);
                },
                initShepherdTour() {
                    if (this.tourObj || !window.Shepherd) return;
                    this.tourObj = new Shepherd.Tour({
                        useModalOverlay: true,
                        defaultStepOptions: {
                            cancelIcon: { enabled: true },
                            scrollTo: { behavior: 'smooth', block: 'center' }
                        }
                    });

                    const steps = [
                        { id: 'nama-peminta', icon: '👤', title: @js(__('Nama Lengkap Peminta')), text: @js(__('Ketik nama lengkap karyawan yang mengajukan serah terima barang di gudang Receiving.')), position: 'bottom' },
                        { id: 'npk', icon: '🪪', title: @js(__('NPK Karyawan')), text: @js(__('Masukkan Nomor Pokok Karyawan Pupuk Kaltim resmi Anda untuk validasi data pemohon.')), position: 'bottom' },
                        { id: 'no-hp', icon: '📱', title: @js(__('No. WhatsApp / HP')), text: @js(__('Nomor aktif agar petugas gudang Receiving dapat berkoordinasi secara langsung.')), position: 'bottom' },
                        { id: 'departemen', icon: '🏢', title: @js(__('Departemen Kerja')), text: @js(__('Pilih atau ketik departemen kerja Anda (misal: PP&P, Pemeliharaan, Pabrik 1, dll).')), position: 'bottom' },
                        { id: 'bagian', icon: '🏷️', title: @js(__('Bagian / Seksi')), text: @js(__('Unit kerja atau seksi spesifik pemohon di bawah naungan departemen.')), position: 'bottom' },
                        { id: 'tanggal', icon: '📅', title: @js(__('Tanggal Pengajuan')), text: @js(__('Tanggal transaksi serah terima material gudang (otomatis terisi hari ini).')), position: 'bottom' },
                        { id: 'search-mode', icon: '🔍', title: @js(__('Mode Pencarian Dokumen')), text: @js(__('Pilih pencarian berdasarkan Nomor PO atau Stock Number SAP.')), position: 'bottom' },
                        { id: 'po', icon: '📄', title: @js(__('Cari & Pilih PO')), text: @js(__('Ketikkan nomor PO / Stock No, lalu pilih dokumen penerimaan dari daftar hasil pencarian.')), position: 'bottom' },
                        { id: 'kegunaan', icon: '🎯', title: @js(__('Peruntukan Material')), text: @js(__('Jelaskan tujuan pemakaian barang atau klik tombol rekomendasi cepat yang tersedia.')), position: 'bottom' },
                        { id: 'pilih-item', icon: '📦', title: @js(__('Pilih Item Barang')), text: @js(__('Pilih nomor item material yang akan diambil dari PO yang sudah dipilih sebelumnya.')), position: 'top' },
                        { id: 'boh', icon: '📊', title: @js(__('Stok Gudang (BOH)')), text: @js(__('Periksa sisa stok fisik Balance on Hand yang tersedia di gudang Receiving saat ini.')), position: 'top' },
                        { id: 'qty', icon: '⚖️', title: @js(__('Jumlah Pengambilan')), text: @js(__('Ketik jumlah yang dibutuhkan atau klik tombol MAX untuk mengambil seluruh stok BOH.')), position: 'top' },
                        { id: 'ttd-peminta', icon: '✍️', title: @js(__('Tanda Tangan Pemohon')), text: @js(__('Bubuhkan tanda tangan elektronik peminta langsung di atas area canvas ini.')), position: 'top' },
                        { id: 'ttd-istek', icon: '🛡️', title: @js(__('Persetujuan ISTEK')), text: @js(__('Wajib diisi jika item yang diambil berstatus Belum GRS sesuai SOP pergudangan.')), position: 'top' },
                        { id: 'ttd-receiving', icon: '🤝', title: @js(__('Tanda Tangan Petugas Gudang')), text: @js(__('Pilih staf gudang yang bertugas dan bubuhkan tanda tangan serah terima fisik material.')), position: 'top' }
                    ];

                    const totalSteps = steps.length;

                    steps.forEach((s, index) => {
                        const currentStep = index + 1;
                        const progressPercent = Math.round((currentStep / totalSteps) * 100);

                        const stepTitleHtml = `
                            <div class="flex items-center justify-between w-full mb-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-100 dark:bg-orange-500/20 text-[#F47920] text-[11px] font-black uppercase tracking-wider">
                                    ${@js(__('Langkah'))} ${currentStep} ${@js(__('dari'))} ${totalSteps}
                                </span>
                                <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500">${progressPercent}%</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-900 dark:text-white font-black text-sm sm:text-base mt-1">
                                <span class="text-base sm:text-lg">${s.icon}</span>
                                <span>${s.title}</span>
                            </div>
                        `;

                        const stepTextHtml = `
                            <div class="w-full h-1 bg-slate-100 dark:bg-slate-800 rounded-full mb-3 overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-[#F47920] to-[#BE5A27] rounded-full transition-all duration-300" style="width: ${progressPercent}%"></div>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-medium m-0">${s.text}</p>
                        `;

                        const buttons = [];
                        if (index > 0) {
                            buttons.push({
                                text: @js(__('← Kembali')),
                                action: this.tourObj.back,
                                classes: 'shepherd-button-secondary'
                            });
                        }
                        if (index < totalSteps - 1) {
                            buttons.push({
                                text: @js(__('Lanjut →')),
                                action: this.tourObj.next,
                                classes: 'shepherd-button-primary'
                            });
                        } else {
                            buttons.push({
                                text: @js(__('Selesai ✨')),
                                action: this.tourObj.complete,
                                classes: 'shepherd-button-primary !bg-emerald-600 hover:!bg-emerald-700'
                            });
                        }

                        this.tourObj.addStep({
                            id: s.id,
                            title: stepTitleHtml,
                            text: stepTextHtml,
                            attachTo: { element: `[data-tour="${s.id}"]`, on: s.position },
                            buttons: buttons,
                            showOn: () => document.querySelector(`[data-tour="${s.id}"]`) !== null
                        });
                    });
                },
                startTour() {
                    if (!this.tourObj && window.Shepherd) {
                        this.initShepherdTour();
                    }
                    if (this.tourObj) {
                        this.tourObj.start();
                    } else {
                        alert(@js(__('Panduan sedang dimuat, mohon tunggu sebentar.')));
                    }
                }
            };
        }

        window.tourGuide = tourGuide;
        window.startTour = function() {
            if (window.startFormTour) {
                window.startFormTour();
            } else if (window.tourGuide) {
                const guide = window.tourGuide();
                guide.init();
                setTimeout(() => guide.startTour(), 150);
            }
        };

        if (window.Alpine) {
            window.Alpine.data('tourGuide', tourGuide);
        } else {
            document.addEventListener('alpine:init', () => {
                Alpine.data('tourGuide', tourGuide);
            });
        }
    </script>
</div>

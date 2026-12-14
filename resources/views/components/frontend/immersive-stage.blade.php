{{-- Panggung 3D Immersive, Veil Pemuatan, Indikator Bab & Kontrol Mode Ringan --}}
{{-- Catatan: Jangan menaruh <noscript><style> di sini karena DOMParser Livewire wire:navigate
     mem-parse isi <noscript> sebagai <style> aktif saat navigasi SPA. Fallback tanpa JS
     ditangani otomatis melalui aturan CSS html:not(.immersive-active). --}}
<script>
    (function () {
        try {
            var prefOff = localStorage.getItem('pkt-immersive') === 'off';
            var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefOff || reduced) {
                document.documentElement.classList.remove('immersive-active', 'immersive-tier-high', 'immersive-tier-low');
                document.documentElement.classList.add('immersive-off');
            }
        } catch (e) {}

        // Pengaman: pastikan veil pemuatan selalu hilang <= 900ms agar tidak menghalangi konten
        window.setTimeout(function () {
            var veil = document.getElementById('immersive-veil');
            if (veil) {
                veil.classList.add('is-hidden');
                window.setTimeout(function () {
                    veil.setAttribute('hidden', 'hidden');
                }, 480);
            }
        }, 850);
    })();
</script>

{{-- Kanvas WebGL Fixed di Belakang Konten --}}
<div id="immersive-stage" aria-hidden="true" wire:ignore>
    <canvas></canvas>
</div>

{{-- Veil Pemuatan Singkat Berlogo PKT --}}
<div id="immersive-veil" data-immersive-veil class="immersive-veil" aria-hidden="true" wire:ignore>
    <div class="flex flex-col items-center gap-3 px-6 text-center">
        <div class="w-12 h-12 rounded-2xl bg-[#0054A6] text-white flex items-center justify-center shadow-lg shadow-blue-900/25">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
        </div>
        <div class="space-y-0.5">
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-[#0054A6] dark:text-[#93C5FD]">
                {{ __('Departemen PP&P') }}
            </p>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ __('Menyiapkan tampilan beranda...') }}
            </p>
        </div>
        <div class="w-36 h-1 rounded-full bg-slate-300/60 dark:bg-white/10 overflow-hidden">
            <div class="h-full w-2/3 rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920] animate-pulse"></div>
        </div>
    </div>
</div>

{{-- Indikator Bab Vertikal di Sisi Kanan (Desktop) --}}
<nav
    id="immersive-chapter-rail"
    data-chapter-rail
    class="immersive-chapter-rail"
    aria-label="{{ __('Navigasi Bab Halaman') }}"
    wire:ignore
></nav>

{{-- Tombol Pengalih Mode Ringan di Pojok Kiri Bawah --}}
<div id="immersive-controls" class="immersive-controls" wire:ignore>
    <button
        type="button"
        data-immersive-toggle
        data-label-off="{{ __('Mode Ringan') }}"
        data-label-on="{{ __('Aktifkan 3D') }}"
        aria-label="{{ __('Mode Ringan') }}"
        class="immersive-mode-btn"
    >
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
        <span data-immersive-toggle-label>{{ __('Mode Ringan') }}</span>
    </button>
</div>

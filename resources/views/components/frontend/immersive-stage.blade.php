{{-- Panggung Hybrid Alpine Tower Ride (7 Diorama HD + Scroll-Scrubbed Flight Video + WebGL PBR Material/ALEX) --}}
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
            } else {
                document.documentElement.classList.remove('immersive-off');
                document.documentElement.classList.add('immersive-active');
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

@php
    $alpineLayers = [
        ['k' => 0, 'file' => '00-pkt-drone-overview.webp', 'priority' => 'high', 'loading' => 'eager'],
        ['k' => 1, 'file' => '01-gedung-perencanaan.webp', 'priority' => 'auto', 'loading' => 'eager'],
        ['k' => 2, 'file' => '02-gedung-pengadaan.webp', 'priority' => 'auto', 'loading' => 'eager'],
        ['k' => 3, 'file' => '03-gedung-receiving.webp', 'priority' => 'auto', 'loading' => 'eager'],
        ['k' => 4, 'file' => '04-gedung-pergudangan.webp', 'priority' => 'auto', 'loading' => 'eager'],
        ['k' => 5, 'file' => '05-gedung-invoicing.webp', 'priority' => 'auto', 'loading' => 'eager'],
        ['k' => 6, 'file' => '06-pkt-twilight-finale.webp', 'priority' => 'auto', 'loading' => 'eager'],
    ];

    // Deteksi otomatis klip video terbang drone (flight-0.mp4..flight-5.mp4) bila telah tersedia
    $flightClips = [];
    for ($clipIdx = 0; $clipIdx <= 5; $clipIdx++) {
        $clipRelative = 'videos/immersive/flight-' . $clipIdx . '.mp4';
        if (file_exists(public_path($clipRelative))) {
            $flightClips[] = [
                'index' => $clipIdx,
                'url' => asset($clipRelative),
            ];
        }
    }

    $alpineTags = [
        ['text' => 'MENARA PRILLING UREA', 'k' => 0, 'u' => '0.55', 'v' => '0.33', 'windows' => '0.00-0.96'],
        ['text' => 'DERMAGA & KONVEYOR LAUT', 'k' => 0, 'u' => '0.20', 'v' => '0.58', 'windows' => '0.00-0.92'],
        ['text' => 'ZONA GUDANG & TANGKI', 'k' => 0, 'u' => '0.72', 'v' => '0.54', 'windows' => '0.00-0.92'],
        ['text' => 'GEDUNG PERENCANAAN · 3 LANTAI', 'k' => 1, 'u' => '0.61', 'v' => '0.38', 'windows' => '1.15-1.92,4.12-4.82'],
        ['text' => 'KANAL MR/SR & PR SAP', 'k' => 1, 'u' => '0.54', 'v' => '0.63', 'windows' => '1.22-1.92,4.20-4.82'],
        ['text' => 'SENTRAL PENGADAAN & PO', 'k' => 2, 'u' => '0.42', 'v' => '0.37', 'windows' => '5.05-5.72'],
        ['text' => 'TENDER & KONTRAK PKT', 'k' => 2, 'u' => '0.50', 'v' => '0.58', 'windows' => '5.12-5.72'],
        ['text' => 'PINTU ROL RECEIVING', 'k' => 3, 'u' => '0.32', 'v' => '0.53', 'windows' => '2.15-2.92,5.95-6.62'],
        ['text' => 'INSPEKSI FISIK & QC 103/105', 'k' => 3, 'u' => '0.57', 'v' => '0.72', 'windows' => '2.22-2.92,6.04-6.62'],
        ['text' => 'PINTU 3 · GUDANG SP 1/2', 'k' => 4, 'u' => '0.36', 'v' => '0.52', 'windows' => '3.15-3.92,6.85-7.52'],
        ['text' => 'PINTU 4 · GUDANG SP 3 & SLOC', 'k' => 4, 'u' => '0.47', 'v' => '0.56', 'windows' => '3.22-3.92,6.92-7.52'],
        ['text' => 'VERIFIKASI 16 BERKAS MITRAKU & SA', 'k' => 5, 'u' => '0.64', 'v' => '0.42', 'windows' => '7.75-8.42'],
        ['text' => 'EVALUASI VPR & CSI REKANAN', 'k' => 5, 'u' => '0.58', 'v' => '0.66', 'windows' => '7.82-8.42'],
    ];
@endphp

{{-- Panggung Fixed Hybrid: 7 Layer Diorama HD + Kanvas Flight Video + Kanvas WebGL PBR + Garis Cahaya & Vinyet --}}
<div
    id="immersive-stage"
    data-flight-clips='@json($flightClips)'
    aria-hidden="true"
    wire:ignore
>
    <div id="alpine-layers">
        @foreach ($alpineLayers as $layer)
            <div class="alpine-layer" data-k="{{ $layer['k'] }}">
                <img
                    src="{{ asset('images/immersive/' . $layer['file']) }}"
                    alt=""
                    width="1920"
                    height="1080"
                    decoding="async"
                    loading="{{ $layer['loading'] }}"
                    fetchpriority="{{ $layer['priority'] }}"
                >
            </div>
        @endforeach
    </div>

    <canvas id="alpine-flight" aria-hidden="true"></canvas>
    <canvas data-webgl-canvas></canvas>

    <div id="alpine-trace" aria-hidden="true"></div>
    <div id="alpine-shade" aria-hidden="true"></div>
</div>

{{-- Lapisan Pin Bangunan (u, v) di z-5 (di belakang kartu konten z-10 agar tidak pernah menutupi teks) --}}
<div id="alpine-tags-layer" aria-hidden="true" wire:ignore>
    @foreach ($alpineTags as $tag)
        <div
            class="alpine-tag"
            data-k="{{ $tag['k'] }}"
            data-u="{{ $tag['u'] }}"
            data-v="{{ $tag['v'] }}"
            data-windows="{{ $tag['windows'] }}"
        >
            <span>{{ $tag['text'] }}</span>
            <i></i>
            <b></b>
        </div>
    @endforeach
</div>

{{-- HUD Sinematik Gaya Alpine Tower Ride: Rolling Counter & Station Meta --}}
<div id="alpine-hud" aria-hidden="true" wire:ignore>
    {{-- Rolling Counter Kiri Bawah (tepat di atas tombol Mode Ringan) --}}
    <div id="alpine-counter" class="alpine-counter">
        <div id="alpine-counter-eyebrow" class="alpine-counter-sm">
            <span>KOMPLEKS PKT BONTANG</span>
        </div>
        <div class="alpine-counter-big">
            <span id="alpine-counter-word" class="alpine-counter-word">DRONE VIEW</span>
            <span id="alpine-counter-num" class="alpine-counter-num">
                <span>00</span>
            </span>
        </div>
    </div>

    {{-- Label Stasiun Bergulir & Stat di Samping Station Rail Kanan --}}
    <div id="alpine-station-meta" class="alpine-station-meta">
        <div id="alpine-rail-label" class="alpine-rail-label">
            <span>PANORAMA</span>
        </div>
        <div id="alpine-rail-stat" class="alpine-rail-stat">
            <strong id="alpine-rail-stat-value">3 UNIT</strong>
            <small id="alpine-rail-stat-label">DEPT. PP&amp;P</small>
        </div>
    </div>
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
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-[#93C5FD]">
                {{ __('Departemen PP&P') }}
            </p>
            <p class="text-xs font-medium text-slate-300">
                {{ __('Menyiapkan tampilan beranda...') }}
            </p>
        </div>
        <div class="w-36 h-1 rounded-full bg-white/15 overflow-hidden">
            <div class="h-full w-2/3 rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920] animate-pulse"></div>
        </div>
    </div>
</div>

{{-- Indikator Bab & Station Rail Vertikal di Sisi Kanan (Desktop) --}}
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

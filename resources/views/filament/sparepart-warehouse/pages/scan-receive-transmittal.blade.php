<x-filament-panels::page>
    <div
        x-data="{
            isCameraOpen: false,
            html5QrCode: null,
            lastScanned: null,
            lastScanTime: 0,
            isProcessing: false,
            scanStatusMessage: '',
            cameraError: '',
            playSuccess() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.frequency.setValueAtTime(880, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(1320, ctx.currentTime + 0.12);
                    gain.gain.setValueAtTime(0.25, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.12);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.12);
                } catch (e) {}
            },
            playError() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'sawtooth';
                    osc.frequency.setValueAtTime(320, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(180, ctx.currentTime + 0.2);
                    gain.gain.setValueAtTime(0.3, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.2);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.2);
                } catch (e) {}
            },
            loadScript(callback) {
                if (window.Html5Qrcode) {
                    callback();
                    return;
                }
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                script.onload = callback;
                script.onerror = () => {
                    this.cameraError = 'Gagal memuat modul kamera. Periksa koneksi internet lalu coba lagi.';
                    this.isCameraOpen = false;
                };
                document.head.appendChild(script);
            },
            async startCamera() {
                this.cameraError = '';
                if (!window.Html5Qrcode) {
                    this.loadScript(() => this.startCamera());
                    return;
                }

                this.isCameraOpen = true;
                await this.$nextTick();

                if (this.html5QrCode) {
                    try {
                        if (this.html5QrCode.isScanning) {
                            await this.html5QrCode.stop();
                        }
                        try { this.html5QrCode.clear(); } catch (e) {}
                    } catch (e) {}
                }

                this.initHtml5Qr();
            },
            initHtml5Qr() {
                const qrBoxFunction = function(viewfinderWidth, viewfinderHeight) {
                    const width = Math.min(Math.floor(viewfinderWidth * 0.86), 340);
                    const height = Math.min(Math.floor(viewfinderHeight * 0.62), 220);
                    return {
                        width: Math.max(width, 200),
                        height: Math.max(height, 140)
                    };
                };

                const qrElement = document.getElementById('qr-reader-warehouse');
                if (!qrElement) return;

                this.html5QrCode = new Html5Qrcode('qr-reader-warehouse');
                const config = {
                    fps: 15,
                    qrbox: qrBoxFunction,
                    aspectRatio: 1.333333,
                    experimentalFeatures: {
                        useBarCodeDetectorIfSupported: true
                    }
                };

                this.html5QrCode.start(
                    { facingMode: 'environment' },
                    config,
                    (decodedText) => {
                        const now = Date.now();
                        if (this.isProcessing) return;
                        if (this.lastScanned === decodedText && (now - this.lastScanTime) < 5000) return;
                        if ((now - this.lastScanTime) < 1500) return;

                        this.isProcessing = true;
                        this.scanStatusMessage = 'Memeriksa Kode 105: ' + decodedText + '...';
                        this.lastScanned = decodedText;
                        this.lastScanTime = now;

                        $wire.processScan(decodedText)
                            .then(() => {
                                this.scanStatusMessage = 'Kode 105 terbaca';
                            })
                            .catch(() => {
                                this.scanStatusMessage = 'Gagal memproses kode';
                            })
                            .finally(() => {
                                setTimeout(() => {
                                    this.isProcessing = false;
                                    this.scanStatusMessage = '';
                                    this.lastScanTime = Date.now();
                                }, 1000);
                            });
                    },
                    () => {}
                ).catch((err) => {
                    console.error('Kamera gagal dimulai:', err);
                    this.cameraError = 'Tidak dapat membuka kamera HP. Pastikan izin kamera aktif dan halaman dibuka melalui HTTPS.';
                    this.isCameraOpen = false;
                    this.isProcessing = false;
                });
            },
            async stopCamera() {
                if (this.html5QrCode) {
                    try {
                        if (this.html5QrCode.isScanning) {
                            await this.html5QrCode.stop();
                        }
                        try { this.html5QrCode.clear(); } catch (e) {}
                    } catch (e) {}
                }
                this.isCameraOpen = false;
                this.isProcessing = false;
                this.scanStatusMessage = '';
            }
        }"
        @play-success-sound.window="playSuccess()"
        @play-error-sound.window="playError()"
        @focus-scanner-input.window="if (!isCameraOpen) { setTimeout(() => { document.getElementById('manual-105-input')?.focus(); }, 100); }"
        @scroll-to-scanned-card.window="setTimeout(() => { document.getElementById('scanned-105-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 150)"
        class="sp-scan-root space-y-4 sm:space-y-5 {{ $activeItems->isNotEmpty() ? 'sp-has-sticky-bar' : 'pb-12' }}"
    >
        {{-- Bagian 1: Pemindai Kamera HP & Input Cepat Kode 105 --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
            {{-- Panel Input Manual Cepat (Tampil dulu di mobile agar langsung siap scan/ketik) --}}
            <div class="order-1 lg:order-2 lg:col-span-5 sp-panel p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div class="space-y-3.5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="sp-icon-box sp-icon-blue">
                                <x-heroicon-o-magnifying-glass class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold sp-heading leading-tight">
                                    Input Manual / Scanner
                                </h3>
                                <p class="text-[11px] sm:text-xs sp-muted truncate">
                                    Kode 105 (10 atau 14 digit)
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            x-show="!isCameraOpen"
                            x-on:click="startCamera()"
                            class="sp-btn sp-btn-emerald lg:hidden shrink-0"
                        >
                            <x-heroicon-m-camera class="w-4 h-4" />
                            <span>Kamera</span>
                        </button>

                        <button
                            type="button"
                            x-show="isCameraOpen"
                            style="display: none;"
                            x-on:click="stopCamera()"
                            class="sp-btn sp-btn-rose lg:hidden shrink-0"
                        >
                            <x-heroicon-m-video-camera-slash class="w-4 h-4" />
                            <span>Tutup</span>
                        </button>
                    </div>

                    <form wire:submit="submitManualScan" class="sp-quick-form">
                        <input
                            id="manual-105-input"
                            type="text"
                            inputmode="numeric"
                            wire:model="scanCode"
                            placeholder="Contoh: 5007477274"
                            autocomplete="off"
                            class="sp-input sp-input-touch font-mono flex-1 min-w-0"
                        />
                        <button
                            type="submit"
                            class="sp-btn sp-btn-emerald sp-btn-touch shrink-0 px-4"
                        >
                            <x-heroicon-m-qr-code class="w-4 h-4" />
                            <span>Cari</span>
                        </button>
                    </form>

                    {{-- Panduan ringkas: dapat dilipat di mobile agar hemat ruang layar --}}
                    <details class="sp-guide-box group" x-data="{ open: window.innerWidth >= 1024 }" :open="open" @toggle="open = $el.open">
                        <summary class="sp-guide-summary">
                            <span class="font-bold sp-heading text-xs">Alur Penerimaan Per Kode 105</span>
                            <x-heroicon-m-chevron-down class="w-4 h-4 sp-muted transition-transform group-open:rotate-180" />
                        </summary>
                        <ol class="list-decimal list-inside space-y-1 text-[11px] leading-relaxed sp-muted px-3.5 pb-3 pt-1">
                            <li>Scan barcode <strong class="sp-heading">Kode 105</strong> yang dikirim Receiving.</li>
                            <li>Cocokkan <strong class="sp-heading">Qty Fisik</strong> dengan <strong class="sp-heading">Qty Kirim</strong>.</li>
                            <li>Bila ada <strong class="sp-heading">MIR</strong>, tekan <strong class="sp-heading">Lihat MIR</strong> untuk membuka dokumen di tab baru.</li>
                            <li>Tekan <strong class="sp-heading">Cetak Label Material</strong> bila stiker barcode material diperlukan, lalu submit penerimaan.</li>
                        </ol>
                    </details>
                </div>

                @if ($recentScannedHistory !== [])
                    <div class="pt-3 sp-divider-top space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider sp-muted">
                            Baru Diterima Sesi Ini
                        </div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-0.5">
                            @foreach ($recentScannedHistory as $hist)
                                @php
                                    $histLabelUrl = ! empty($hist['item_ids'])
                                        ? route('filament.sparepart-warehouse.resources.transmittal-items.bulk_print_label', array_filter([
                                            'ids' => implode(',', $hist['item_ids']),
                                            'warehouse_id' => $hist['warehouse_id'] ?? null,
                                            'show_boh' => 1,
                                        ]))
                                        : null;
                                @endphp
                                <div class="sp-history-row">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono font-bold sp-heading">{{ $hist['mat_doc_105'] }}</span>
                                            <span class="sp-muted text-[10px]">{{ $hist['warehouse'] }}</span>
                                            <span class="font-mono text-[10px] sp-muted">{{ $hist['time'] }}</span>
                                        </div>
                                        <div class="mt-0.5 flex items-center gap-1.5">
                                            @if ($hist['discrepancies'] > 0)
                                                <span class="sp-pill sp-pill-rose sp-pill-xs">
                                                    Kurang ({{ $hist['discrepancies'] }})
                                                </span>
                                            @else
                                                <span class="sp-pill sp-pill-emerald sp-pill-xs">
                                                    Cocok ({{ $hist['matched'] }})
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($histLabelUrl)
                                        <a
                                            href="{{ $histLabelUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="sp-btn-mini-print shrink-0"
                                            title="Cetak label barcode Kode 105 ini"
                                        >
                                            <x-heroicon-m-printer class="w-3.5 h-3.5" />
                                            <span>Label</span>
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Panel Pemindai Kamera HP --}}
            <div class="order-2 lg:order-1 lg:col-span-7 sp-panel p-4 sm:p-5 flex flex-col justify-between gap-3.5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="sp-icon-box sp-icon-emerald">
                            <x-heroicon-o-camera class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold sp-heading leading-tight">
                                Pemindai Kamera HP (Per Kode 105)
                            </h3>
                            <p class="text-[11px] sm:text-xs sp-muted">
                                Arahkan kamera ke barcode atau QR Kode 105 pada lembar GRS.
                            </p>
                        </div>
                    </div>

                    <div class="w-full sm:w-auto hidden lg:block">
                        <button
                            type="button"
                            x-show="!isCameraOpen"
                            x-on:click="startCamera()"
                            class="sp-btn sp-btn-emerald sp-btn-touch"
                        >
                            <x-heroicon-m-video-camera class="w-4 h-4" />
                            <span>Buka Kamera</span>
                        </button>

                        <button
                            type="button"
                            x-show="isCameraOpen"
                            style="display: none;"
                            x-on:click="stopCamera()"
                            class="sp-btn sp-btn-rose sp-btn-touch"
                        >
                            <x-heroicon-m-video-camera-slash class="w-4 h-4" />
                            <span>Tutup Kamera</span>
                        </button>
                    </div>
                </div>

                <div
                    wire:ignore
                    class="relative w-full overflow-hidden rounded-xl bg-slate-950 flex items-center justify-center border border-slate-800 transition-all duration-200"
                    :class="isCameraOpen ? 'min-h-[260px] sm:min-h-[300px]' : 'min-h-[124px] sm:min-h-[210px] lg:min-h-[260px]'"
                >
                    <div x-show="!isCameraOpen" class="flex flex-col items-center justify-center p-4 sm:p-6 text-center text-slate-400 w-full">
                        <button
                            type="button"
                            x-on:click="startCamera()"
                            class="sp-camera-idle-trigger"
                        >
                            <span class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center justify-center shrink-0">
                                <x-heroicon-o-qr-code class="w-6 h-6 sm:w-8 sm:h-8" />
                            </span>
                            <span class="text-left sm:text-center">
                                <span class="block text-sm font-bold text-slate-100">Ketuk untuk Membuka Kamera</span>
                                <span class="block text-[11px] text-slate-400 mt-0.5">Mendukung Barcode 1D &amp; QR Code 105</span>
                            </span>
                        </button>
                        <p x-show="cameraError" x-text="cameraError" class="text-xs text-rose-400 font-medium mt-3 max-w-sm"></p>
                    </div>

                    <div x-show="isCameraOpen" style="display: none;" class="w-full h-full relative">
                        <div id="qr-reader-warehouse" wire:ignore class="w-full"></div>

                        <button
                            type="button"
                            x-on:click="stopCamera()"
                            class="lg:hidden absolute top-2.5 right-2.5 z-30 inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-rose-600/90 text-white text-xs font-bold shadow-md backdrop-blur-xs"
                        >
                            <x-heroicon-m-x-mark class="w-4 h-4" />
                            <span>Tutup</span>
                        </button>

                        <div x-show="isProcessing" style="display: none;" class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center z-20 px-4">
                            <span class="inline-flex items-center gap-2.5 px-4 py-2.5 bg-black/90 text-white rounded-full text-xs font-bold shadow-lg border border-white/10">
                                <svg class="animate-spin h-4 w-4 text-emerald-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span x-text="scanStatusMessage || 'Memproses Kode 105...'"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-2.5 sp-divider-top flex flex-wrap items-center justify-between gap-2 text-[11px] sp-muted">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full" :class="isCameraOpen ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                        <span x-text="isCameraOpen ? 'Kamera aktif memindai Kode 105' : 'Siap memindai Kode 105'"></span>
                    </span>
                    <span class="font-medium">Gunakan browser HTTPS di HP</span>
                </div>
            </div>
        </div>

        {{-- Bagian 2: Panel Verifikasi Qty untuk Kode 105 yang Discan --}}
        @if ($activeItems->isNotEmpty())
            <div
                id="scanned-105-card"
                class="sp-panel sp-active-panel {{ $hasAnyShortageInput ? 'sp-active-shortage' : 'sp-active-ok' }} p-4 sm:p-5 space-y-4 sm:space-y-5"
            >
                {{-- Header Kode 105, Tombol Cetak Semua Label & Pemilih Gudang --}}
                <div class="flex flex-col gap-3.5 pb-4 sp-divider-bottom">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-2 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="sp-code-badge">
                                    <x-heroicon-m-document-text class="w-4 h-4 shrink-0" />
                                    <span>105: {{ $activeMatDoc105 }}</span>
                                </span>
                                @if ($activeTransmittal)
                                    <span class="sp-pill sp-pill-neutral font-mono">
                                        {{ $activeTransmittal->transmittal_no }}
                                    </span>
                                @endif
                                <span class="sp-pill sp-pill-blue">
                                    {{ $activeItems->count() }} Material
                                </span>
                            </div>

                            @if ($activeTransmittal)
                                <p class="text-xs sp-muted leading-relaxed">
                                    Tujuan: <strong class="sp-heading">{{ $activeTransmittal->destination?->name ?? '-' }}</strong>
                                    &middot; {{ $activeTransmittal->tanggal?->format('d/m/Y') ?? '-' }}
                                    &middot; {{ $activeTransmittal->createdBy?->name ?? '-' }}
                                </p>
                            @endif
                        </div>

                        @if ($activeLabelBulkUrl)
                            <a
                                href="{{ $activeLabelBulkUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="sp-btn sp-btn-info sp-btn-touch w-full sm:w-auto shrink-0"
                            >
                                <x-heroicon-m-printer class="w-4 h-4" />
                                <span>Cetak Label Material ({{ $activeItems->count() }})</span>
                            </a>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-3">
                        <label for="target-warehouse-select" class="text-xs font-bold sp-label whitespace-nowrap">
                            Gudang / SLoc Penerima:
                        </label>
                        <select
                            id="target-warehouse-select"
                            wire:model.live="targetWarehouseId"
                            class="sp-input sp-select sp-input-touch text-xs font-semibold"
                        >
                            <option value="">-- Pilih SLoc Gudang --</option>
                            @foreach ($allActiveWarehouses as $wh)
                                <option value="{{ $wh->id }}">
                                    {{ $wh->storage_location }} — {{ $wh->name }} ({{ $wh->group_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Daftar Material dalam Kode 105 --}}
                <div class="space-y-3.5">
                    @foreach ($activeItems as $item)
                        @php
                            $batchItem = $item->batchItem;
                            $detail = $item->detail;
                            $matCode = $batchItem?->material_code ?: ($detail?->material_code ?: '-');
                            $desc = $batchItem?->description ?: ($detail?->description ?: '-');
                            $poNo = $batchItem?->po_number ?: ($detail?->purchaseOrderIssued?->purchase_order_no ?: '-');
                            $itemNo = $batchItem?->item_no ?: ($detail?->item_no ?: '-');
                            $uom = $batchItem?->uom ?: ($detail?->uoi ?: 'EA');
                            $sloc = $batchItem?->storage_location ?: '-';
                            $qtySent = $item->qty_sent !== null ? (float) $item->qty_sent : (float) ($batchItem?->quantity ?? $detail?->quantity ?? 0);
                            $rawInput = $itemInputs[$item->id]['qty_received'] ?? $qtySent;
                            $qtyInput = is_numeric($rawInput) ? (float) $rawInput : 0.0;
                            $diff = round($qtyInput - $qtySent, 4);
                            $isShortage = $diff < -0.0001;
                            $isExcess = $diff > 0.0001;
                            $isLocked = in_array($item->receive_status, ['matched', 'discrepancy'], true);
                            $fmtSent = rtrim(rtrim(number_format($qtySent, 3, ',', '.'), '0'), ',');
                            $fmtShortage = rtrim(rtrim(number_format(abs($diff), 3, ',', '.'), '0'), ',');

                            $cardStateClass = $isLocked
                                ? 'sp-item-locked'
                                : ($isShortage ? 'sp-item-shortage' : ($isExcess ? 'sp-item-excess' : 'sp-item-default'));

                            $mirInfo = $mirInfoByItem[$item->id] ?? ['has_mir' => false, 'total_mir_qty' => 0.0, 'has_missing_reservation' => false, 'records' => []];
                            $hasMir = (bool) ($mirInfo['has_mir'] ?? false);
                            $totalMirQty = (float) ($mirInfo['total_mir_qty'] ?? 0);
                            $fmtMirTotal = rtrim(rtrim(number_format($totalMirQty, 3, ',', '.'), '0'), ',');
                            $isShortageOrDiscrepancy = $isShortage || $item->receive_status === 'discrepancy';

                            $itemBinInput = trim((string) ($itemInputs[$item->id]['bin_lokasi'] ?? ''));
                            $itemLabelUrl = route('filament.sparepart-warehouse.resources.transmittal-items.print_label', array_filter([
                                'warehouseTransmittalItem' => $item->id,
                                'warehouse_id' => $targetWarehouseId,
                                'bin_lokasi' => $itemBinInput !== '' ? $itemBinInput : null,
                                'show_boh' => 1,
                            ]));
                        @endphp

                        <div class="sp-item-card {{ $cardStateClass }}">
                            {{-- Baris Atas: Identitas Material + Badge Status + Cetak Label --}}
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                                <div class="space-y-1.5 min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono text-base sm:text-sm font-extrabold sp-heading">{{ $matCode }}</span>
                                        @if ($item->receive_status === 'matched')
                                            <span class="sp-pill sp-pill-emerald">
                                                <x-heroicon-m-check-circle class="w-3.5 h-3.5" />
                                                <span>Diterima</span>
                                            </span>
                                        @elseif ($item->receive_status === 'discrepancy')
                                            <span class="sp-pill sp-pill-rose">
                                                <x-heroicon-m-exclamation-triangle class="w-3.5 h-3.5" />
                                                <span>Kurang {{ rtrim(rtrim(number_format(abs((float) $item->qty_discrepancy), 3, ',', '.'), '0'), ',') }} {{ $uom }}</span>
                                            </span>
                                        @else
                                            <span class="sp-pill sp-pill-blue">Menunggu</span>
                                        @endif
                                    </div>

                                    <p class="text-xs sm:text-[13px] sp-body-text leading-snug break-words">{{ $desc }}</p>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="sp-pill sp-pill-neutral font-mono sp-pill-xs">PO {{ $poNo }} · {{ $itemNo }}</span>
                                        @if ($sloc !== '-')
                                            <span class="sp-pill sp-pill-blue font-mono sp-pill-xs">SLoc {{ $sloc }}</span>
                                        @endif
                                        @if ($hasMir)
                                            <span class="sp-pill sp-pill-xs {{ ! empty($mirInfo['has_missing_reservation']) ? 'sp-pill-amber' : 'sp-pill-emerald' }}">
                                                <x-heroicon-m-clipboard-document-list class="w-3 h-3" />
                                                <span>
                                                    MIR{{ $totalMirQty > 0 ? " ({$fmtMirTotal} {$uom})" : '' }}
                                                    &middot; {{ ! empty($mirInfo['has_missing_reservation']) ? 'Tanpa Reservasi' : 'Ada Reservasi' }}
                                                </span>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="shrink-0 w-full sm:w-auto">
                                    <a
                                        href="{{ $itemLabelUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="sp-btn sp-btn-info sp-btn-sm w-full sm:w-auto"
                                    >
                                        <x-heroicon-m-tag class="w-4 h-4" />
                                        <span>Cetak Label Material</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Baris Tengah: Grid Qty Kirim vs Qty Diterima Ramah Sentuh HP --}}
                            <div class="sp-qty-grid">
                                <div class="sp-qty-sent-box">
                                    <div class="text-[10px] font-bold uppercase tracking-wider sp-muted">
                                        Qty Kirim
                                    </div>
                                    <div class="mt-1 flex items-baseline gap-1.5">
                                        <span class="text-2xl sm:text-xl font-mono font-extrabold sp-heading tabular-nums">{{ $fmtSent }}</span>
                                        <span class="text-xs font-bold sp-muted">{{ $uom }}</span>
                                    </div>
                                </div>

                                <div class="sp-qty-stepper-wrap">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <label class="text-[10px] font-bold uppercase tracking-wider sp-label">
                                            Qty Diterima
                                        </label>
                                        @if (! $isLocked && $isShortage)
                                            <button
                                                type="button"
                                                wire:click="setFullQty({{ $item->id }})"
                                                class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer"
                                            >
                                                Samakan
                                            </button>
                                        @endif
                                    </div>

                                    <div class="sp-stepper">
                                        <button
                                            type="button"
                                            wire:click="adjustQty({{ $item->id }}, -1)"
                                            @disabled($isLocked || $qtyInput <= 0)
                                            aria-label="Kurangi Qty"
                                            class="sp-step-btn sp-step-minus"
                                        >
                                            &minus;
                                        </button>

                                        <input
                                            type="number"
                                            inputmode="decimal"
                                            step="any"
                                            min="0"
                                            max="{{ $qtySent }}"
                                            wire:model.live="itemInputs.{{ $item->id }}.qty_received"
                                            @disabled($isLocked)
                                            class="sp-step-input {{ $isShortage ? 'sp-step-input-shortage' : '' }}"
                                        />

                                        <button
                                            type="button"
                                            wire:click="adjustQty({{ $item->id }}, 1)"
                                            @disabled($isLocked || $qtyInput >= $qtySent)
                                            aria-label="Tambah Qty"
                                            class="sp-step-btn sp-step-plus"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>

                                <div class="sp-qty-status-wrap">
                                    @if ($isShortage)
                                        <div class="sp-status-banner sp-status-shortage w-full sm:w-auto">
                                            <x-heroicon-m-exclamation-triangle class="w-4 h-4 shrink-0" />
                                            <span>Kurang {{ $fmtShortage }} {{ $uom }} &mdash; akan diinfokan ke Receiving</span>
                                        </div>
                                    @elseif ($isExcess)
                                        <div class="sp-status-banner sp-status-excess w-full sm:w-auto">
                                            <x-heroicon-m-exclamation-circle class="w-4 h-4 shrink-0" />
                                            <span>Melebihi Qty Kirim (maks. {{ $fmtSent }} {{ $uom }})</span>
                                        </div>
                                    @else
                                        <div class="sp-status-banner sp-status-ok w-full sm:w-auto">
                                            <x-heroicon-m-check-circle class="w-4 h-4 shrink-0" />
                                            <span>Qty Cocok ({{ $fmtSent }} {{ $uom }})</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Panel Info MIR Receiving, Tombol Lihat MIR (Tab Baru) & WhatsApp Penagihan Reservasi --}}
                            @if ($hasMir)
                                <div class="sp-mir-panel {{ $isShortageOrDiscrepancy ? 'sp-mir-panel-alert' : 'sp-mir-panel-info' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 sp-divider-bottom">
                                        <div class="flex items-start gap-2 min-w-0">
                                            <x-heroicon-m-clipboard-document-check class="w-4 h-4 mt-0.5 shrink-0 {{ $isShortageOrDiscrepancy ? 'sp-text-amber' : 'sp-text-blue' }}" />
                                            <div class="text-xs font-bold sp-heading leading-snug">
                                                @if ($isShortageOrDiscrepancy)
                                                    Material pada Kode 105 ini memiliki MIR di Receiving
                                                    @if ($totalMirQty > 0)
                                                        (Diambil: {{ $fmtMirTotal }} {{ $uom }})
                                                    @endif
                                                @else
                                                    MIR Terkait pada Material Ini
                                                    @if ($totalMirQty > 0)
                                                        (Diambil: {{ $fmtMirTotal }} {{ $uom }})
                                                    @endif
                                                @endif
                                            </div>
                                        </div>

                                        @if (! $isLocked && $totalMirQty > 0 && ! $isShortage)
                                            <button
                                                type="button"
                                                wire:click="applyMirShortageQty({{ $item->id }})"
                                                class="sp-btn-mir-adjust w-full sm:w-auto justify-center"
                                            >
                                                Kurangi Qty Sesuai MIR (&minus;{{ $fmtMirTotal }} {{ $uom }})
                                            </button>
                                        @endif
                                    </div>

                                    <div class="space-y-2.5 pt-2.5">
                                        @foreach ($mirInfo['records'] as $mirRec)
                                            @php
                                                $fmtMirQty = $mirRec['qty_taken'] > 0
                                                    ? rtrim(rtrim(number_format((float) $mirRec['qty_taken'], 3, ',', '.'), '0'), ',').' '.$mirRec['uom']
                                                    : 'Lihat dokumen MIR';
                                            @endphp
                                            <div class="sp-mir-row">
                                                <div class="space-y-1.5 min-w-0 flex-1 w-full">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="font-mono text-xs font-extrabold sp-heading">{{ $mirRec['mir_number'] }}</span>
                                                        <span class="sp-pill sp-pill-neutral sp-pill-xs">{{ $mirRec['tanggal'] }}</span>
                                                        <span class="sp-pill sp-pill-blue sp-pill-xs">Qty: {{ $fmtMirQty }}</span>
                                                        @if ($mirRec['has_reservation'])
                                                            <span class="sp-pill sp-pill-emerald sp-pill-xs">
                                                                <x-heroicon-m-check-circle class="w-3 h-3" />
                                                                <span>Reservasi: {{ $mirRec['no_reservasi'] }}</span>
                                                            </span>
                                                        @else
                                                            <span class="sp-pill sp-pill-rose sp-pill-xs">
                                                                <x-heroicon-m-exclamation-triangle class="w-3 h-3" />
                                                                <span>Belum Ada Nomor Reservasi</span>
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="text-xs sp-body-text leading-relaxed">
                                                        Pengambil: <strong class="sp-heading">{{ $mirRec['requester_name'] }}</strong>
                                                        @if ($mirRec['requester_npk'])
                                                            <span class="font-mono sp-muted">(NPK {{ $mirRec['requester_npk'] }})</span>
                                                        @endif
                                                        @if ($mirRec['unit_kerja'] !== '-')
                                                            <span class="sp-muted">&middot; {{ $mirRec['unit_kerja'] }}</span>
                                                        @endif
                                                        @if ($mirRec['raw_phone'])
                                                            <span class="font-mono sp-muted block sm:inline">
                                                                <span class="hidden sm:inline">&middot; </span>HP: {{ $mirRec['raw_phone'] }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    @if ($mirRec['has_reservation'])
                                                        <p class="text-[11px] sp-text-emerald font-medium">
                                                            Nomor reservasi sudah tercantum pada MIR. Petugas gudang tidak perlu menghubungi user.
                                                        </p>
                                                    @else
                                                        <p class="text-[11px] sp-text-amber font-medium">
                                                            Nomor reservasi belum terisi pada MIR. Hubungi user pengambil untuk menagih nomor Reservasi.
                                                        </p>
                                                    @endif
                                                </div>

                                                {{-- Aksi MIR: Lihat MIR selalu tersedia di tab baru --}}
                                                <div
                                                    x-data="{ copied: false }"
                                                    class="sp-mir-actions"
                                                >
                                                    <a
                                                        href="{{ $mirRec['view_url'] }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="sp-btn sp-btn-blue sp-btn-touch"
                                                    >
                                                        <x-heroicon-m-arrow-top-right-on-square class="w-4 h-4 shrink-0" />
                                                        <span>Lihat MIR</span>
                                                    </a>

                                                    @if (! $mirRec['has_reservation'])
                                                        @if ($mirRec['whatsapp_url'])
                                                            <a
                                                                href="{{ $mirRec['whatsapp_url'] }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="sp-btn sp-btn-wa sp-btn-touch"
                                                            >
                                                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                                    <path d="M12.031 2C6.51 2 2.02 6.49 2.02 12.011c0 1.763.46 3.485 1.335 5.002L2 22l5.127-1.344a9.97 9.97 0 004.904 1.288h.004c5.52 0 10.011-4.49 10.011-10.011C22.046 6.412 17.552 2 12.031 2zm5.826 14.132c-.245.69-1.43 1.318-1.976 1.4-.502.075-1.154.107-1.862-.118-.43-.136-.98-.318-1.686-.623-2.967-1.281-4.905-4.267-5.053-4.464-.148-.197-1.208-1.608-1.208-3.068 0-1.46.765-2.178 1.036-2.474.271-.296.592-.37.789-.37.197 0 .394.002.567.01.182.009.427-.069.668.51.246.592.838 2.047.912 2.195.074.148.123.321.025.518-.099.197-.148.321-.296.493-.148.173-.312.386-.444.518-.148.148-.302.309-.13.605.173.296.767 1.265 1.646 2.049 1.132 1.009 2.086 1.322 2.382 1.47.296.148.469.123.642-.074.173-.197.74-.863.937-1.159.197-.296.394-.247.666-.148.271.099 1.727.814 2.023.962.296.148.493.222.567.345.074.124.074.716-.171 1.406z"/>
                                                                </svg>
                                                                <span>Hubungi via WhatsApp</span>
                                                            </a>
                                                        @else
                                                            <span class="sp-pill sp-pill-neutral justify-center py-2">
                                                                No. HP tidak tercatat
                                                            </span>
                                                        @endif

                                                        @if ($mirRec['whatsapp_message'])
                                                            <button
                                                                type="button"
                                                                x-on:click="navigator.clipboard?.writeText(@js($mirRec['whatsapp_message'])); copied = true; setTimeout(() => copied = false, 2200);"
                                                                class="sp-btn sp-btn-ghost sp-btn-touch"
                                                            >
                                                                <span x-text="copied ? 'Pesan Disalin' : 'Salin Pesan'">Salin Pesan</span>
                                                            </button>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Baris Bawah: Bin Lokasi & Catatan --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-[11px] font-semibold sp-muted mb-1">
                                        Rak / Bin Lokasi (Opsional)
                                    </label>
                                    <input
                                        type="text"
                                        wire:model.live.debounce.300ms="itemInputs.{{ $item->id }}.bin_lokasi"
                                        placeholder="Contoh: R2-B1"
                                        @disabled($isLocked)
                                        class="sp-input sp-input-touch text-xs"
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold {{ $isShortage ? 'sp-text-rose' : 'sp-muted' }} mb-1">
                                        {{ $isShortage ? 'Catatan Kekurangan (Disarankan)' : 'Catatan Penerimaan (Opsional)' }}
                                    </label>
                                    <input
                                        type="text"
                                        wire:model="itemInputs.{{ $item->id }}.notes"
                                        placeholder="{{ $isShortage ? 'Contoh: Fisik hanya '.$qtyInput.' '.$uom : 'Catatan kondisi fisik barang...' }}"
                                        @disabled($isLocked)
                                        class="sp-input sp-input-touch {{ $isShortage ? 'sp-input-shortage' : '' }} text-xs"
                                    />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Catatan Serah Terima Umum --}}
                <div class="pt-3 sp-divider-top">
                    <label class="block text-xs font-semibold sp-label mb-1">
                        Catatan Serah Terima Umum (Opsional)
                    </label>
                    <input
                        type="text"
                        wire:model="handoverNotes"
                        placeholder="Catatan penerimaan gudang untuk Kode 105 ini..."
                        @disabled(! $hasPendingActiveItems)
                        class="sp-input sp-input-touch text-xs"
                    />
                </div>

                {{-- Action Bar Desktop --}}
                <div class="hidden lg:flex items-center justify-between gap-3 pt-2">
                    <button
                        type="button"
                        wire:click="clearActiveScan"
                        class="sp-btn sp-btn-ghost sp-btn-touch px-4"
                    >
                        <span>Scan Kode 105 Lainnya</span>
                    </button>

                    <div class="flex items-center gap-2.5">
                        @if ($activeLabelBulkUrl)
                            <a
                                href="{{ $activeLabelBulkUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="sp-btn sp-btn-info sp-btn-touch px-4"
                            >
                                <x-heroicon-m-printer class="w-4 h-4" />
                                <span>Cetak Label Material</span>
                            </a>
                        @endif

                        @if ($hasPendingActiveItems)
                            <button
                                type="button"
                                wire:click="confirmReceipt"
                                wire:loading.attr="disabled"
                                @disabled(! $canManageSelected)
                                class="sp-btn sp-btn-touch px-5 text-sm {{ ! $canManageSelected ? 'sp-btn-disabled' : ($hasAnyShortageInput ? 'sp-btn-rose' : 'sp-btn-emerald') }}"
                            >
                                @if (! $canManageSelected)
                                    <span>Hanya Baca (Di Luar Grup Gudang Anda)</span>
                                @elseif ($hasAnyShortageInput)
                                    <x-heroicon-m-exclamation-triangle class="w-4 h-4" />
                                    <span>Submit &amp; Info Kekurangan ke Receiving</span>
                                @else
                                    <x-heroicon-m-check-circle class="w-4 h-4" />
                                    <span>Submit Penerimaan Material</span>
                                @endif
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Sticky Bottom Bar Khusus Mobile / Tablet (< lg) --}}
            <div class="sp-sticky-mobile-bar lg:hidden">
                <div class="sp-sticky-mobile-inner">
                    <button
                        type="button"
                        wire:click="clearActiveScan"
                        class="sp-btn sp-btn-ghost sp-btn-touch {{ $hasPendingActiveItems ? 'shrink-0 px-4' : 'w-full' }}"
                    >
                        <span>Scan Lain</span>
                    </button>

                    @if ($hasPendingActiveItems)
                        <button
                            type="button"
                            wire:click="confirmReceipt"
                            wire:loading.attr="disabled"
                            @disabled(! $canManageSelected)
                            class="sp-btn sp-btn-submit-mobile flex-1 min-w-0 {{ ! $canManageSelected ? 'sp-btn-disabled' : ($hasAnyShortageInput ? 'sp-btn-rose' : 'sp-btn-emerald') }}"
                        >
                            @if (! $canManageSelected)
                                <span>Hanya Baca (Di Luar Grup Gudang Anda)</span>
                            @elseif ($hasAnyShortageInput)
                                <x-heroicon-m-exclamation-triangle class="w-4 h-4 shrink-0" />
                                <span>Submit &amp; Info Kekurangan</span>
                            @else
                                <x-heroicon-m-check-circle class="w-4 h-4 shrink-0" />
                                <span>Submit Penerimaan Material</span>
                            @endif
                        </button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Bagian 3: Antrean Kode 105 dari Receiving yang Belum Diterima --}}
        <div class="sp-panel p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold sp-heading">Antrean Kode 105 Menunggu Diterima</h3>
                    <p class="text-[11px] sm:text-xs sp-muted">
                        Daftar Kode 105 dari Transmittal Receiving yang belum dikonfirmasi oleh gudang.
                    </p>
                </div>
                <span class="sp-pill sp-pill-neutral">
                    {{ $pendingMatDocGroups->count() }} Aktif
                </span>
            </div>

            @if ($pendingMatDocGroups->isEmpty())
                <p class="text-xs sp-muted py-6 text-center">
                    Belum ada antrean Kode 105 dari Receiving yang menunggu penerimaan.
                </p>
            @else
                {{-- Kartu Mobile (< md) --}}
                <div class="md:hidden space-y-2.5">
                    @foreach ($pendingMatDocGroups as $row)
                        <div class="sp-queue-card {{ $activeMatDoc105 === $row['mat_doc_105'] ? 'sp-queue-card-active' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-mono text-sm font-extrabold sp-text-emerald">
                                        {{ $row['mat_doc_105'] }}
                                    </div>
                                    <div class="text-[11px] font-mono sp-muted mt-0.5">
                                        {{ $row['transmittal_no'] }} &middot; {{ $row['tanggal'] }}
                                    </div>
                                </div>
                                <span class="sp-pill sp-pill-blue sp-pill-xs shrink-0">
                                    {{ $row['items_count'] }} Baris
                                </span>
                            </div>

                            <div class="text-xs sp-body-text leading-snug sp-line-clamp-2">
                                {{ $row['sample_material'] }}
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-2 sp-divider-top">
                                <div class="min-w-0 text-[11px]">
                                    <span class="font-bold sp-heading truncate block">{{ $row['destination'] }}</span>
                                    <span class="font-mono sp-muted">SLoc: {{ $row['sloc'] }}</span>
                                </div>
                                <button
                                    type="button"
                                    wire:click="loadByMatDoc105('{{ $row['mat_doc_105'] }}')"
                                    class="sp-btn-row-action sp-btn-touch-sm shrink-0"
                                >
                                    Periksa &amp; Terima
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tabel Desktop (md+) --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="sp-table w-full text-left border-collapse text-xs">
                        <thead>
                            <tr>
                                <th class="px-3 py-2.5">Kode 105</th>
                                <th class="px-3 py-2.5">No. Transmittal</th>
                                <th class="px-3 py-2.5">Tujuan / SLoc</th>
                                <th class="px-3 py-2.5">Material</th>
                                <th class="px-3 py-2.5 text-center">Baris</th>
                                <th class="px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingMatDocGroups as $row)
                                <tr class="{{ $activeMatDoc105 === $row['mat_doc_105'] ? 'sp-tr-active' : '' }}">
                                    <td class="px-3 py-2.5 font-mono font-bold sp-text-emerald whitespace-nowrap">
                                        {{ $row['mat_doc_105'] }}
                                    </td>
                                    <td class="px-3 py-2.5 font-mono sp-body-text whitespace-nowrap">
                                        <div>{{ $row['transmittal_no'] }}</div>
                                        <div class="text-[10px] sp-muted">{{ $row['tanggal'] }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <div class="font-semibold sp-heading">{{ $row['destination'] }}</div>
                                        <div class="text-[10px] font-mono sp-muted">SLoc: {{ $row['sloc'] }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 sp-body-text max-w-xs truncate" title="{{ $row['sample_material'] }}">
                                        {{ $row['sample_material'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold sp-heading">{{ $row['items_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            wire:click="loadByMatDoc105('{{ $row['mat_doc_105'] }}')"
                                            class="sp-btn-row-action"
                                        >
                                            Periksa &amp; Terima
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <style>
        #qr-reader-warehouse {
            border: none !important;
        }
        #qr-reader-warehouse video {
            border-radius: 0.75rem;
            object-fit: cover;
            width: 100% !important;
        }
        #qr-reader-warehouse__scan_region {
            border-radius: 0.75rem;
        }

        /* =========================================================
           Theme-safe surfaces & contrast (Light + Dark mode)
           ========================================================= */
        .sp-scan-root {
            --sp-surface: linear-gradient(145deg, rgba(255, 255, 255, 0.74) 0%, rgba(255, 255, 255, 0.58) 100%);
            --sp-surface-sub: rgba(255, 255, 255, 0.56);
            --sp-surface-elevated: rgba(255, 255, 255, 0.78);
            --sp-border: rgba(255, 255, 255, 0.82);
            --sp-border-soft: rgba(15, 23, 42, 0.08);
            --sp-heading: #10141A;
            --sp-body: #334155;
            --sp-label: #475569;
            --sp-muted: #64748b;
            --sp-input-bg: rgba(255, 255, 255, 0.82);
            --sp-input-border: rgba(15, 23, 42, 0.16);
            --sp-input-text: #10141A;
            --sp-input-placeholder: #94a3b8;
            overflow-x: clip;
        }

        html.dark .sp-scan-root {
            --sp-surface: linear-gradient(145deg, rgba(16, 30, 52, 0.66) 0%, rgba(10, 20, 36, 0.54) 100%);
            --sp-surface-sub: rgba(255, 255, 255, 0.04);
            --sp-surface-elevated: rgba(16, 30, 52, 0.78);
            --sp-border: rgba(255, 255, 255, 0.12);
            --sp-border-soft: rgba(255, 255, 255, 0.08);
            --sp-heading: #f8fafc;
            --sp-body: #cbd5e1;
            --sp-label: #cbd5e1;
            --sp-muted: #94a3b8;
            --sp-input-bg: rgba(2, 6, 23, 0.62);
            --sp-input-border: rgba(148, 163, 184, 0.24);
            --sp-input-text: #f8fafc;
            --sp-input-placeholder: #64748b;
        }

        .sp-has-sticky-bar {
            padding-bottom: 10.5rem;
        }

        @media (min-width: 1024px) {
            .sp-has-sticky-bar {
                padding-bottom: 3rem;
            }
        }

        .sp-panel {
            background: var(--sp-surface);
            border: 1px solid var(--sp-border);
            border-radius: 1.25rem;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.92),
                inset 0 -1px 0 rgba(10, 79, 134, 0.04),
                0 10px 32px -10px rgba(10, 79, 134, 0.11),
                0 2px 8px -2px rgba(15, 23, 42, 0.05);
            backdrop-filter: blur(22px) saturate(180%);
            -webkit-backdrop-filter: blur(22px) saturate(180%);
        }
        html.dark .sp-panel {
            border-top-color: rgba(255, 255, 255, 0.20);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.14),
                0 14px 36px -10px rgba(0, 0, 0, 0.55);
        }

        .sp-active-panel.sp-active-ok {
            border: 1.5px solid rgba(16, 185, 129, 0.55);
        }

        .sp-active-panel.sp-active-shortage {
            border: 1.5px solid rgba(244, 63, 94, 0.65);
        }

        .sp-heading { color: var(--sp-heading); }
        .sp-body-text { color: var(--sp-body); }
        .sp-label { color: var(--sp-label); }
        .sp-muted { color: var(--sp-muted); }
        .sp-text-emerald { color: #059669; }
        .sp-text-rose { color: #e11d48; }
        .sp-text-amber { color: #b45309; }
        .sp-text-blue { color: #1d4ed8; }
        html.dark .sp-text-emerald { color: #34d399; }
        html.dark .sp-text-rose { color: #fda4af; }
        html.dark .sp-text-amber { color: #fcd34d; }
        html.dark .sp-text-blue { color: #93c5fd; }

        .sp-divider-top { border-top: 1px solid var(--sp-border-soft); }
        .sp-divider-bottom { border-bottom: 1px solid var(--sp-border-soft); }

        .sp-line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .sp-icon-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.35rem;
            height: 2.35rem;
            border-radius: 0.75rem;
            flex-shrink: 0;
        }
        .sp-icon-emerald {
            background: rgba(16, 185, 129, 0.14);
            color: #059669;
        }
        html.dark .sp-icon-emerald {
            background: rgba(16, 185, 129, 0.18);
            color: #34d399;
        }
        .sp-icon-blue {
            background: rgba(37, 99, 235, 0.12);
            color: #2563eb;
        }
        html.dark .sp-icon-blue {
            background: rgba(59, 130, 246, 0.18);
            color: #60a5fa;
        }

        .sp-quick-form {
            display: flex;
            align-items: stretch;
            gap: 0.5rem;
        }

        .sp-camera-idle-trigger {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 0.85rem;
            padding: 0.85rem 1rem;
            border-radius: 0.9rem;
            border: 1px dashed rgba(52, 211, 153, 0.42);
            background: rgba(15, 23, 42, 0.7);
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease;
            width: 100%;
            max-width: 22rem;
            justify-content: center;
        }
        .sp-camera-idle-trigger:hover {
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(52, 211, 153, 0.7);
        }
        @media (min-width: 640px) {
            .sp-camera-idle-trigger {
                flex-direction: column;
                border: none;
                background: transparent;
                padding: 0.5rem;
            }
            .sp-camera-idle-trigger:hover {
                background: transparent;
            }
        }

        .sp-guide-box {
            background: var(--sp-surface-sub);
            border: 1px solid var(--sp-border-soft);
            border-radius: 0.75rem;
            overflow: hidden;
        }
        .sp-guide-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 0.9rem;
            cursor: pointer;
            list-style: none;
            user-select: none;
        }
        .sp-guide-summary::-webkit-details-marker {
            display: none;
        }

        .sp-history-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            font-size: 11px;
            padding: 0.5rem 0.7rem;
            border-radius: 0.65rem;
            background: var(--sp-surface-sub);
            border: 1px solid var(--sp-border-soft);
        }

        .sp-btn-mini-print {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.35rem 0.6rem;
            border-radius: 0.55rem;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            background: rgba(2, 132, 199, 0.12);
            color: #0369a1;
            border: 1px solid rgba(2, 132, 199, 0.3);
        }
        html.dark .sp-btn-mini-print {
            background: rgba(14, 165, 233, 0.18);
            color: #7dd3fc;
            border-color: rgba(56, 189, 248, 0.35);
        }

        .sp-code-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 0.65rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.875rem;
            font-weight: 800;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #047857;
        }
        html.dark .sp-code-badge {
            background: rgba(16, 185, 129, 0.18);
            border-color: rgba(52, 211, 153, 0.42);
            color: #6ee7b7;
        }

        .sp-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.6rem;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
        }
        .sp-pill-xs {
            padding: 0.16rem 0.48rem;
            font-size: 10px;
        }
        .sp-pill-neutral {
            background: rgba(100, 116, 139, 0.12);
            color: #334155;
            border: 1px solid rgba(100, 116, 139, 0.22);
        }
        html.dark .sp-pill-neutral {
            background: rgba(148, 163, 184, 0.14);
            color: #e2e8f0;
            border-color: rgba(148, 163, 184, 0.24);
        }
        .sp-pill-blue {
            background: rgba(37, 99, 235, 0.12);
            color: #1d4ed8;
            border: 1px solid rgba(37, 99, 235, 0.25);
        }
        html.dark .sp-pill-blue {
            background: rgba(59, 130, 246, 0.18);
            color: #93c5fd;
            border-color: rgba(96, 165, 250, 0.32);
        }
        .sp-pill-emerald {
            background: rgba(16, 185, 129, 0.14);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        html.dark .sp-pill-emerald {
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
            border-color: rgba(52, 211, 153, 0.38);
        }
        .sp-pill-rose {
            background: rgba(244, 63, 94, 0.14);
            color: #be123c;
            border: 1px solid rgba(244, 63, 94, 0.32);
        }
        html.dark .sp-pill-rose {
            background: rgba(244, 63, 94, 0.22);
            color: #fda4af;
            border-color: rgba(251, 113, 133, 0.4);
        }
        .sp-pill-amber {
            background: rgba(245, 158, 11, 0.16);
            color: #b45309;
            border: 1px solid rgba(245, 158, 11, 0.36);
        }
        html.dark .sp-pill-amber {
            background: rgba(245, 158, 11, 0.2);
            color: #fcd34d;
            border-color: rgba(251, 191, 36, 0.42);
        }

        /* Panel Info MIR & Tombol Lihat MIR / WhatsApp */
        .sp-mir-panel {
            border-radius: 0.8rem;
            padding: 0.85rem;
        }
        .sp-mir-panel-info {
            background: rgba(37, 99, 235, 0.06);
            border: 1px solid rgba(37, 99, 235, 0.24);
        }
        html.dark .sp-mir-panel-info {
            background: rgba(30, 58, 138, 0.24);
            border-color: rgba(96, 165, 250, 0.34);
        }
        .sp-mir-panel-alert {
            background: rgba(245, 158, 11, 0.09);
            border: 1.5px solid rgba(245, 158, 11, 0.48);
        }
        html.dark .sp-mir-panel-alert {
            background: rgba(120, 53, 15, 0.28);
            border-color: rgba(251, 191, 36, 0.5);
        }
        .sp-mir-row {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: 0.7rem;
            background: var(--sp-surface-elevated);
            border: 1px solid var(--sp-border-soft);
        }
        @media (min-width: 768px) {
            .sp-mir-row {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }
        .sp-mir-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 0.5rem;
            width: 100%;
        }
        @media (min-width: 768px) {
            .sp-mir-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: flex-end;
                width: auto;
                flex-shrink: 0;
            }
        }
        .sp-btn-mir-adjust {
            display: inline-flex;
            align-items: center;
            min-height: 2.25rem;
            padding: 0.35rem 0.7rem;
            border-radius: 0.55rem;
            font-size: 11px;
            font-weight: 700;
            background: rgba(245, 158, 11, 0.14);
            color: #b45309;
            border: 1px solid rgba(245, 158, 11, 0.38);
            cursor: pointer;
            transition: background-color 140ms ease;
        }
        .sp-btn-mir-adjust:hover {
            background: rgba(245, 158, 11, 0.24);
        }
        html.dark .sp-btn-mir-adjust {
            background: rgba(245, 158, 11, 0.2);
            color: #fde68a;
            border-color: rgba(251, 191, 36, 0.44);
        }

        /* Item Card */
        .sp-item-card {
            border-radius: 0.95rem;
            padding: 0.95rem;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            transition: border-color 150ms ease, background-color 150ms ease;
        }
        @media (min-width: 640px) {
            .sp-item-card {
                padding: 1.05rem 1.15rem;
            }
        }
        .sp-item-default {
            background: var(--sp-surface-sub);
            border: 1px solid var(--sp-border);
        }
        .sp-item-locked {
            background: var(--sp-surface-sub);
            border: 1px solid var(--sp-border-soft);
            opacity: 0.9;
        }
        .sp-item-shortage {
            background: rgba(244, 63, 94, 0.06);
            border: 1.5px solid rgba(244, 63, 94, 0.45);
        }
        html.dark .sp-item-shortage {
            background: rgba(136, 19, 55, 0.26);
            border-color: rgba(251, 113, 133, 0.55);
        }
        .sp-item-excess {
            background: rgba(245, 158, 11, 0.08);
            border: 1.5px solid rgba(245, 158, 11, 0.55);
        }
        html.dark .sp-item-excess {
            background: rgba(120, 53, 15, 0.26);
            border-color: rgba(251, 191, 36, 0.55);
        }

        /* Mobile-first Qty Comparison Grid */
        .sp-qty-grid {
            display: grid;
            grid-template-columns: minmax(92px, 0.72fr) minmax(0, 1.28fr);
            gap: 0.65rem 0.75rem;
            align-items: end;
            padding-top: 0.75rem;
            border-top: 1px solid var(--sp-border-soft);
        }
        .sp-qty-status-wrap {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
        }
        @media (min-width: 768px) {
            .sp-qty-grid {
                display: flex;
                flex-wrap: wrap;
                align-items: flex-end;
                gap: 1rem 1.4rem;
            }
            .sp-qty-sent-box {
                min-width: 120px;
            }
            .sp-qty-stepper-wrap {
                width: 184px;
            }
            .sp-qty-status-wrap {
                flex: 1 1 220px;
            }
        }
        .sp-qty-sent-box {
            padding: 0.5rem 0.75rem;
            border-radius: 0.75rem;
            background: var(--sp-surface-elevated);
            border: 1px solid var(--sp-border-soft);
            min-height: 4.1rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .sp-stepper {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .sp-step-btn {
            width: 2.75rem;
            height: 2.75rem;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.7rem;
            border: 1px solid var(--sp-input-border);
            background: var(--sp-input-bg);
            color: var(--sp-heading);
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
        }
        .sp-step-minus:hover:not(:disabled) {
            background: rgba(244, 63, 94, 0.14);
            border-color: rgba(244, 63, 94, 0.5);
            color: #e11d48;
        }
        .sp-step-plus:hover:not(:disabled) {
            background: rgba(16, 185, 129, 0.14);
            border-color: rgba(16, 185, 129, 0.5);
            color: #059669;
        }
        .sp-step-btn:disabled {
            opacity: 0.38;
            cursor: not-allowed;
        }
        .sp-step-input {
            height: 2.75rem;
            width: 100%;
            min-width: 0;
            border-radius: 0.7rem;
            border: 1px solid var(--sp-input-border);
            background: var(--sp-input-bg);
            color: var(--sp-input-text);
            text-align: center;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 1rem;
            font-weight: 800;
            padding: 0 0.4rem;
        }
        .sp-step-input:focus {
            outline: none;
            border-color: #F47920;
            box-shadow: 0 0 0 2px rgba(244, 121, 32, 0.24);
        }
        .sp-step-input-shortage {
            border-color: rgba(244, 63, 94, 0.65);
        }

        .sp-status-banner {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.55rem 0.85rem;
            border-radius: 0.7rem;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.3;
        }
        .sp-status-ok {
            background: rgba(16, 185, 129, 0.13);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #047857;
        }
        html.dark .sp-status-ok {
            background: rgba(16, 185, 129, 0.18);
            border-color: rgba(52, 211, 153, 0.4);
            color: #6ee7b7;
        }
        .sp-status-shortage {
            background: rgba(244, 63, 94, 0.13);
            border: 1px solid rgba(244, 63, 94, 0.38);
            color: #be123c;
        }
        html.dark .sp-status-shortage {
            background: rgba(244, 63, 94, 0.22);
            border-color: rgba(251, 113, 133, 0.48);
            color: #fecdd3;
        }
        .sp-status-excess {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.42);
            color: #b45309;
        }
        html.dark .sp-status-excess {
            background: rgba(245, 158, 11, 0.22);
            border-color: rgba(251, 191, 36, 0.48);
            color: #fde68a;
        }

        /* Inputs & Selects (16px di mobile mencegah auto-zoom iOS Safari) */
        .sp-input {
            width: 100%;
            border-radius: 0.7rem;
            border: 1px solid var(--sp-input-border);
            background: var(--sp-input-bg);
            color: var(--sp-input-text);
            padding: 0.55rem 0.75rem;
            transition: border-color 140ms ease, box-shadow 140ms ease;
        }
        .sp-input-touch {
            min-height: 2.75rem;
            font-size: 16px;
        }
        @media (min-width: 640px) {
            .sp-input-touch {
                min-height: 2.5rem;
                font-size: 0.875rem;
            }
        }
        .sp-input::placeholder {
            color: var(--sp-input-placeholder);
        }
        .sp-input:focus {
            outline: none;
            border-color: #F47920;
            box-shadow: 0 0 0 2px rgba(244, 121, 32, 0.22);
        }
        .sp-input:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .sp-input-shortage {
            border-color: rgba(244, 63, 94, 0.55);
        }
        .sp-select {
            width: 100%;
        }
        @media (min-width: 640px) {
            .sp-select {
                max-width: 340px;
            }
        }
        html.dark .sp-select option {
            background: #0f172a;
            color: #f8fafc;
        }

        /* Buttons */
        .sp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.42rem;
            padding: 0.55rem 0.95rem;
            border-radius: 0.75rem;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 140ms ease, transform 120ms ease, opacity 140ms ease;
            white-space: nowrap;
        }
        .sp-btn-sm {
            min-height: 2.35rem;
            padding: 0.4rem 0.8rem;
            font-size: 12px;
        }
        .sp-btn-touch {
            min-height: 2.75rem;
        }
        .sp-btn-touch-sm {
            min-height: 2.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .sp-btn-submit-mobile {
            min-height: 2.75rem;
            font-size: 13px;
        }
        .sp-btn:active:not(:disabled) {
            transform: scale(0.98);
        }
        .sp-btn-emerald {
            background: #059669;
            color: #ffffff;
            border: 1px solid #047857;
        }
        .sp-btn-emerald:hover {
            background: #047857;
            color: #ffffff;
        }
        .sp-btn-blue {
            background: #1d4ed8;
            color: #ffffff;
            border: 1px solid #1e40af;
        }
        .sp-btn-blue:hover {
            background: #1e40af;
            color: #ffffff;
        }
        .sp-btn-info {
            background: rgba(2, 132, 199, 0.12);
            color: #0369a1;
            border: 1px solid rgba(2, 132, 199, 0.34);
        }
        .sp-btn-info:hover {
            background: #0284c7;
            color: #ffffff;
        }
        html.dark .sp-btn-info {
            background: rgba(14, 165, 233, 0.18);
            color: #7dd3fc;
            border-color: rgba(56, 189, 248, 0.38);
        }
        html.dark .sp-btn-info:hover {
            background: #0284c7;
            color: #ffffff;
        }
        .sp-btn-wa {
            background: #16a34a;
            color: #ffffff;
            border: 1px solid #15803d;
        }
        .sp-btn-wa:hover {
            background: #15803d;
            color: #ffffff;
        }
        .sp-btn-rose {
            background: #e11d48;
            color: #ffffff;
            border: 1px solid #be123c;
        }
        .sp-btn-rose:hover {
            background: #be123c;
            color: #ffffff;
        }
        .sp-btn-ghost {
            background: transparent;
            color: var(--sp-heading);
            border: 1px solid var(--sp-input-border);
        }
        .sp-btn-ghost:hover {
            background: rgba(148, 163, 184, 0.14);
        }
        .sp-btn-disabled {
            background: #64748b;
            color: #f8fafc;
            border: 1px solid #475569;
            cursor: not-allowed;
            opacity: 0.72;
        }

        /* Sticky Mobile Confirm Bar — mengambang rapi di atas .pkt-mobile-dock (z-index: 39) */
        .sp-sticky-mobile-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: calc(5.65rem + env(safe-area-inset-bottom));
            z-index: 36;
            padding-inline: 0.75rem;
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        body.has-filament-modal-open .sp-sticky-mobile-bar {
            opacity: 0;
            transform: translateY(1rem);
            pointer-events: none;
        }
        .sp-sticky-mobile-inner {
            pointer-events: auto;
            display: flex;
            align-items: stretch;
            gap: 0.5rem;
            width: 100%;
            max-width: 26rem;
            margin: 0 auto;
            padding: 0.45rem;
            border-radius: 1.25rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(15, 23, 42, 0.12);
            box-shadow: 0 12px 30px -10px rgba(15, 23, 42, 0.25);
        }
        html.dark .sp-sticky-mobile-inner {
            background: rgba(21, 27, 36, 0.95);
            border-color: rgba(255, 255, 255, 0.12);
            box-shadow: 0 14px 32px -10px rgba(0, 0, 0, 0.72);
        }

        /* Mobile Queue Cards */
        .sp-queue-card {
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            padding: 0.85rem;
            border-radius: 0.85rem;
            background: var(--sp-surface-sub);
            border: 1px solid var(--sp-border);
        }
        .sp-queue-card-active {
            border-color: rgba(16, 185, 129, 0.55);
            background: rgba(16, 185, 129, 0.08);
        }

        /* Table (Desktop) */
        .sp-table thead tr {
            background: var(--sp-surface-sub);
            border-bottom: 1px solid var(--sp-border);
            color: var(--sp-muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .sp-table tbody tr {
            border-bottom: 1px solid var(--sp-border-soft);
        }
        .sp-table tbody tr:last-child {
            border-bottom: none;
        }
        .sp-table tbody tr.sp-tr-active {
            background: rgba(16, 185, 129, 0.1);
        }
        .sp-btn-row-action {
            padding: 0.42rem 0.8rem;
            border-radius: 0.6rem;
            font-weight: 700;
            font-size: 11.5px;
            background: rgba(16, 185, 129, 0.14);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.34);
            cursor: pointer;
            transition: background-color 140ms ease, color 140ms ease;
        }
        html.dark .sp-btn-row-action {
            color: #6ee7b7;
            background: rgba(16, 185, 129, 0.18);
            border-color: rgba(52, 211, 153, 0.38);
        }
        .sp-btn-row-action:hover {
            background: #059669;
            color: #ffffff;
        }
    </style>
</x-filament-panels::page>

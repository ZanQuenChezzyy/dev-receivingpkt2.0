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
                    const width = Math.min(Math.floor(viewfinderWidth * 0.85), 340);
                    const height = Math.min(Math.floor(viewfinderHeight * 0.65), 240);
                    return {
                        width: Math.max(width, 220),
                        height: Math.max(height, 160)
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
        class="space-y-6"
    >
        {{-- Bagian 1: Pemindai Kamera HP & Input Manual Kode 105 --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Kiri: Pemindai Kamera HP (sama seperti Receiving) --}}
            <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400">
                            <x-heroicon-o-camera class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                Pemindai Kamera HP (Per Kode 105)
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Arahkan kamera HP ke barcode / QR Kode 105 yang sama pada lembar GRS dari Receiving.
                            </p>
                        </div>
                    </div>

                    <div>
                        <button
                            type="button"
                            x-show="!isCameraOpen"
                            x-on:click="startCamera()"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition-transform active:scale-95 cursor-pointer"
                        >
                            <x-heroicon-m-video-camera class="w-4 h-4" />
                            <span>Buka Kamera</span>
                        </button>

                        <button
                            type="button"
                            x-show="isCameraOpen"
                            style="display: none;"
                            x-on:click="stopCamera()"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs transition-transform active:scale-95 cursor-pointer"
                        >
                            <x-heroicon-m-video-camera-slash class="w-4 h-4" />
                            <span>Tutup Kamera</span>
                        </button>
                    </div>
                </div>

                <div wire:ignore class="relative w-full overflow-hidden rounded-xl bg-slate-950 min-h-[240px] sm:min-h-[270px] flex items-center justify-center border border-slate-800">
                    <div x-show="!isCameraOpen" class="flex flex-col items-center justify-center p-6 text-center text-slate-400">
                        <div class="w-14 h-14 rounded-full bg-slate-900 flex items-center justify-center mb-3 text-slate-500">
                            <x-heroicon-o-qr-code class="w-8 h-8" />
                        </div>
                        <p class="text-sm font-semibold text-slate-200">Kamera Belum Aktif</p>
                        <p class="text-xs text-slate-400 mt-1 max-w-xs">
                            Tekan tombol <strong>Buka Kamera</strong> lalu arahkan ke barcode Kode 105 untuk memverifikasi jumlah barang yang diterima.
                        </p>
                        <p x-show="cameraError" x-text="cameraError" class="text-xs text-rose-400 font-medium mt-3 max-w-sm"></p>
                    </div>

                    <div x-show="isCameraOpen" style="display: none;" class="w-full h-full relative">
                        <div id="qr-reader-warehouse" wire:ignore class="w-full"></div>

                        <div x-show="isProcessing" style="display: none;" class="absolute inset-0 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center z-20">
                            <span class="inline-flex items-center gap-2.5 px-4 py-2.5 bg-black/85 text-white rounded-full text-xs font-bold shadow-lg border border-white/10">
                                <svg class="animate-spin h-4 w-4 text-emerald-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span x-text="scanStatusMessage || 'Memproses Kode 105...'"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full" :class="isCameraOpen ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                        <span x-text="isCameraOpen ? 'Kamera aktif: Barcode 1D & QR Code 105' : 'Siap memindai Kode 105'"></span>
                    </span>
                    <span>Mode Terima Per Kode 105</span>
                </div>
            </div>

            {{-- Kanan: Input Manual / Scanner Tembak --}}
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400">
                            <x-heroicon-o-magnifying-glass class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                Input Manual / Scanner Tembak
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Ketik atau tembak Kode 105 (10 atau 14 digit) lalu tekan Enter.
                            </p>
                        </div>
                    </div>

                    <form wire:submit="submitManualScan" class="space-y-3">
                        <input
                            id="manual-105-input"
                            type="text"
                            wire:model="scanCode"
                            placeholder="Contoh: 5007477274 atau 50074772742026"
                            autocomplete="off"
                            class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-4 py-3 text-sm font-mono text-slate-900 dark:text-white focus:border-emerald-600 focus:ring-emerald-600"
                        />
                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white transition-colors cursor-pointer"
                        >
                            <x-heroicon-m-qr-code class="w-4 h-4" />
                            <span>Cari Kode 105</span>
                        </button>
                    </form>

                    <div class="rounded-xl bg-slate-50 dark:bg-white/[0.03] border border-slate-200/80 dark:border-white/10 p-3.5 text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                        <div class="font-bold text-slate-800 dark:text-white">Alur Penerimaan Per Kode 105:</div>
                        <ol class="list-decimal list-inside space-y-1 text-[11px] leading-relaxed">
                            <li>Scan barcode <strong>Kode 105</strong> yang telah dikirim Receiving melalui Transmittal Gudang.</li>
                            <li>Cocokkan <strong>Qty Fisik</strong> yang diterima dengan <strong>Qty Kirim</strong>.</li>
                            <li>Jika sesuai, langsung tekan <strong>Submit Penerimaan</strong>.</li>
                            <li>Jika kurang, kurangi angka <strong>Qty Diterima</strong> (tambahkan catatan bila perlu) lalu submit agar Receiving langsung menerima informasi kekurangan.</li>
                        </ol>
                    </div>
                </div>

                @if ($recentScannedHistory !== [])
                    <div class="pt-3 border-t border-slate-100 dark:border-white/10 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Baru Diterima Sesi Ini
                        </div>
                        <div class="space-y-1.5 max-h-32 overflow-y-auto pr-1">
                            @foreach ($recentScannedHistory as $hist)
                                <div class="flex items-center justify-between gap-2 text-[11px] px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-white/[0.04] border border-slate-200/70 dark:border-white/10">
                                    <div class="min-w-0 truncate">
                                        <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $hist['mat_doc_105'] }}</span>
                                        <span class="text-slate-400 mx-1">&middot;</span>
                                        <span class="text-slate-500">{{ $hist['warehouse'] }}</span>
                                    </div>
                                    <div class="shrink-0 flex items-center gap-1.5">
                                        @if ($hist['discrepancies'] > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300 font-bold">
                                                Kurang ({{ $hist['discrepancies'] }})
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 font-bold">
                                                Cocok ({{ $hist['matched'] }})
                                            </span>
                                        @endif
                                        <span class="font-mono text-[10px] text-slate-400">{{ $hist['time'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Bagian 2: Panel Verifikasi Qty untuk Kode 105 yang Discan --}}
        @if ($activeItems->isNotEmpty())
            <div
                id="scanned-105-card"
                class="rounded-2xl border-2 {{ $hasAnyShortageInput ? 'border-rose-400 dark:border-rose-500/60' : 'border-emerald-500/60 dark:border-emerald-500/40' }} bg-white dark:bg-slate-900 p-5 shadow-sm space-y-5"
            >
                {{-- Header Kode 105 & Pemilih Gudang --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/10">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 font-mono text-base font-extrabold text-emerald-700 dark:text-emerald-300">
                                <x-heroicon-m-document-text class="w-4 h-4" />
                                Kode 105: {{ $activeMatDoc105 }}
                            </span>
                            @if ($activeTransmittal)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 font-mono text-xs font-bold text-slate-700 dark:text-slate-200">
                                    {{ $activeTransmittal->transmittal_no }}
                                </span>
                            @endif
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300">
                                {{ $activeItems->count() }} Baris Material
                            </span>
                        </div>

                        @if ($activeTransmittal)
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Tujuan: <strong class="text-slate-800 dark:text-slate-200">{{ $activeTransmittal->destination?->name ?? '-' }}</strong>
                                &middot; Tanggal: {{ $activeTransmittal->tanggal?->format('d/m/Y') ?? '-' }}
                                &middot; Pengirim Receiving: {{ $activeTransmittal->createdBy?->name ?? '-' }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 whitespace-nowrap">Gudang / SLoc Penerima:</label>
                        <select
                            wire:model.live="targetWarehouseId"
                            class="rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-xs font-semibold text-slate-900 dark:text-white"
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

                {{-- Daftar Material dalam Kode 105 (Mobile-Friendly Card Stack) --}}
                <div class="space-y-4">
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
                        @endphp

                        <div class="rounded-xl border {{ $isLocked ? 'border-slate-200 dark:border-white/10 bg-slate-50/70 dark:bg-white/[0.02]' : ($isShortage ? 'border-rose-300 dark:border-rose-500/50 bg-rose-50/60 dark:bg-rose-950/20' : ($isExcess ? 'border-amber-400 bg-amber-50/60 dark:bg-amber-950/20' : 'border-slate-200 dark:border-white/10 bg-white dark:bg-slate-950/50')) }} p-4 space-y-3">
                            {{-- Info Material --}}
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-sm font-extrabold text-slate-900 dark:text-white">{{ $matCode }}</span>
                                        <span class="text-xs font-mono text-slate-500 dark:text-slate-400">PO: {{ $poNo }} (Item {{ $itemNo }})</span>
                                        @if ($sloc !== '-')
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-white/10 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                SLoc {{ $sloc }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-700 dark:text-slate-200 leading-snug">{{ $desc }}</p>
                                </div>

                                <div>
                                    @if ($item->receive_status === 'matched')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                            <x-heroicon-m-check-circle class="w-4 h-4" />
                                            Diterima (Sesuai)
                                        </span>
                                    @elseif ($item->receive_status === 'discrepancy')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300">
                                            <x-heroicon-m-exclamation-triangle class="w-4 h-4" />
                                            Tercatat Kurang ({{ rtrim(rtrim(number_format(abs((float) $item->qty_discrepancy), 3, ',', '.'), '0'), ',') }} {{ $uom }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300">
                                            Menunggu Verifikasi
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Kontrol Pencocokan Qty Kirim vs Qty Diterima --}}
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end pt-2 border-t border-slate-200/70 dark:border-white/10">
                                {{-- Qty Kirim Receiving --}}
                                <div class="md:col-span-3">
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        Qty Kirim (Receiving)
                                    </div>
                                    <div class="mt-1 text-lg font-mono font-extrabold text-slate-900 dark:text-white">
                                        {{ $fmtSent }} <span class="text-xs font-semibold text-slate-500">{{ $uom }}</span>
                                    </div>
                                </div>

                                {{-- Qty Diterima Fisik dengan Tombol Stepper Mobile --}}
                                <div class="md:col-span-5">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                            Qty Diterima (Fisik Gudang)
                                        </label>
                                        @if (! $isLocked && $isShortage)
                                            <button
                                                type="button"
                                                wire:click="setFullQty({{ $item->id }})"
                                                class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline cursor-pointer"
                                            >
                                                Samakan ({{ $fmtSent }})
                                            </button>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="adjustQty({{ $item->id }}, -1)"
                                            @disabled($isLocked || $qtyInput <= 0)
                                            aria-label="Kurangi Qty"
                                            class="h-10 w-10 shrink-0 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 text-slate-800 dark:text-white font-bold text-lg hover:bg-rose-50 hover:border-rose-300 dark:hover:bg-rose-950/40 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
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
                                            class="h-10 flex-1 min-w-0 rounded-xl border {{ $isShortage ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500' : 'border-slate-300 dark:border-white/15 focus:border-emerald-600 focus:ring-emerald-600' }} bg-white dark:bg-slate-950 px-3 text-center font-mono text-base font-bold text-slate-900 dark:text-white"
                                        />

                                        <button
                                            type="button"
                                            wire:click="adjustQty({{ $item->id }}, 1)"
                                            @disabled($isLocked || $qtyInput >= $qtySent)
                                            aria-label="Tambah Qty"
                                            class="h-10 w-10 shrink-0 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 text-slate-800 dark:text-white font-bold text-lg hover:bg-emerald-50 hover:border-emerald-300 dark:hover:bg-emerald-950/40 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>

                                {{-- Status Selisih Live --}}
                                <div class="md:col-span-4">
                                    @if ($isShortage)
                                        <div class="rounded-xl bg-rose-100 dark:bg-rose-500/20 border border-rose-300 dark:border-rose-500/40 px-3 py-2 text-xs font-bold text-rose-800 dark:text-rose-200">
                                            Kurang {{ $fmtShortage }} {{ $uom }} — akan diinfokan ke Receiving
                                        </div>
                                    @elseif ($isExcess)
                                        <div class="rounded-xl bg-amber-100 dark:bg-amber-500/20 border border-amber-300 px-3 py-2 text-xs font-bold text-amber-800 dark:text-amber-200">
                                            Melebihi Qty Kirim (maks. {{ $fmtSent }} {{ $uom }})
                                        </div>
                                    @else
                                        <div class="rounded-xl bg-emerald-100 dark:bg-emerald-500/20 border border-emerald-300 dark:border-emerald-500/40 px-3 py-2 text-xs font-bold text-emerald-800 dark:text-emerald-200">
                                            Qty Cocok ({{ $fmtSent }} {{ $uom }})
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Bin Lokasi & Catatan Kekurangan --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">
                                        Rak / Bin Lokasi (Opsional)
                                    </label>
                                    <input
                                        type="text"
                                        wire:model="itemInputs.{{ $item->id }}.bin_lokasi"
                                        placeholder="Contoh: R2-B1"
                                        @disabled($isLocked)
                                        class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold {{ $isShortage ? 'text-rose-700 dark:text-rose-300' : 'text-slate-500 dark:text-slate-400' }} mb-1">
                                        {{ $isShortage ? 'Catatan Kekurangan untuk Receiving (Disarankan)' : 'Catatan Penerimaan (Opsional)' }}
                                    </label>
                                    <input
                                        type="text"
                                        wire:model="itemInputs.{{ $item->id }}.notes"
                                        placeholder="{{ $isShortage ? 'Contoh: Fisik di dus hanya '.$qtyInput.' '.$uom : 'Catatan kondisi fisik barang...' }}"
                                        @disabled($isLocked)
                                        class="w-full rounded-xl border {{ $isShortage ? 'border-rose-300 dark:border-rose-500/50' : 'border-slate-300 dark:border-white/15' }} bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-white"
                                    />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Footer Aksi Konfirmasi --}}
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-4 border-t border-slate-200/80 dark:border-white/10">
                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                            Catatan Serah Terima Umum (Opsional)
                        </label>
                        <input
                            type="text"
                            wire:model="handoverNotes"
                            placeholder="Catatan penerimaan gudang untuk Kode 105 ini..."
                            @disabled(! $hasPendingActiveItems)
                            class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2.5 text-xs text-slate-900 dark:text-white"
                        />
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <button
                            type="button"
                            wire:click="clearActiveScan"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 dark:border-white/15 px-4 py-2.5 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/10 transition-colors cursor-pointer"
                        >
                            <span>Scan Kode 105 Lainnya</span>
                        </button>

                        @if ($hasPendingActiveItems)
                            <button
                                type="button"
                                wire:click="confirmReceipt"
                                wire:loading.attr="disabled"
                                @disabled(! $canManageSelected)
                                class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold text-white transition-colors {{ ! $canManageSelected ? 'bg-slate-400 cursor-not-allowed' : ($hasAnyShortageInput ? 'bg-rose-600 hover:bg-rose-700 cursor-pointer' : 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer') }}"
                            >
                                @if (! $canManageSelected)
                                    <span>Hanya Baca (Di Luar Grup Gudang Anda)</span>
                                @elseif ($hasAnyShortageInput)
                                    <x-heroicon-m-exclamation-triangle class="w-4 h-4" />
                                    <span>Submit &amp; Info Kekurangan ke Receiving</span>
                                @else
                                    <x-heroicon-m-check-circle class="w-4 h-4" />
                                    <span>Submit Penerimaan Kode 105</span>
                                @endif
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Bagian 3: Antrean Kode 105 dari Receiving yang Belum Diterima --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Antrean Kode 105 Menunggu Diterima</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Daftar Kode 105 yang sudah masuk Transmittal Receiving dan belum dikonfirmasi oleh gudang.
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                    {{ $pendingMatDocGroups->count() }} Kode 105 Aktif
                </span>
            </div>

            @if ($pendingMatDocGroups->isEmpty())
                <p class="text-xs text-slate-500 py-6 text-center">
                    Belum ada antrean Kode 105 dari Receiving yang menunggu penerimaan.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500">
                                <th class="px-3 py-2.5">Kode 105</th>
                                <th class="px-3 py-2.5">No. Transmittal</th>
                                <th class="px-3 py-2.5">Tujuan / SLoc</th>
                                <th class="px-3 py-2.5">Material</th>
                                <th class="px-3 py-2.5 text-center">Baris</th>
                                <th class="px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/60 dark:divide-white/10">
                            @foreach ($pendingMatDocGroups as $row)
                                <tr class="{{ $activeMatDoc105 === $row['mat_doc_105'] ? 'bg-emerald-50/70 dark:bg-emerald-950/25' : '' }}">
                                    <td class="px-3 py-2.5 font-mono font-bold text-emerald-700 dark:text-emerald-300 whitespace-nowrap">
                                        {{ $row['mat_doc_105'] }}
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                        {{ $row['transmittal_no'] }}
                                        <div class="text-[10px] text-slate-400">{{ $row['tanggal'] }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $row['destination'] }}</div>
                                        <div class="text-[10px] font-mono text-slate-500">SLoc: {{ $row['sloc'] }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 max-w-xs truncate" title="{{ $row['sample_material'] }}">
                                        {{ $row['sample_material'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold">{{ $row['items_count'] }}</td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            wire:click="loadByMatDoc105('{{ $row['mat_doc_105'] }}')"
                                            class="px-3 py-1.5 rounded-lg bg-emerald-600/10 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white font-semibold transition-colors cursor-pointer"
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

    @push('styles')
    <style>
        #qr-reader-warehouse {
            border: none !important;
        }
        #qr-reader-warehouse video {
            border-radius: 0.75rem;
            object-fit: cover;
        }
        #qr-reader-warehouse__scan_region {
            border-radius: 0.75rem;
        }
    </style>
    @endpush
</x-filament-panels::page>

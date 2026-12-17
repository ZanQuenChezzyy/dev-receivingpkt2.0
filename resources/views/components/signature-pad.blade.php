@props(['id' => 'signature', 'placeholder' => 'Tanda Tangan di sini'])

<div wire:ignore x-data="{
    value: @entangle($attributes->wire('model')),
    isDrawing: false,
    hasSavedPreview: false,
    lastDrawnValue: null,
    ctx: null,
    lastPos: null,
    
    init() {
        const canvas = this.$refs.canvas;
        this.ctx = canvas.getContext('2d');
        
        const resizeCanvas = () => {
            // Jika ukuran tidak berubah, jangan lakukan apa-apa (mencegah canvas terhapus saat scroll HP)
            if (canvas.width === canvas.offsetWidth && canvas.height === canvas.offsetHeight) {
                return;
            }
            if (canvas.offsetWidth === 0 || canvas.offsetHeight === 0) {
                return;
            }

            // Simpan gambar yang sudah ada
            const savedImage = new Image();
            savedImage.src = canvas.toDataURL();

            canvas.width = canvas.offsetWidth;
            canvas.height = canvas.offsetHeight;
            
            this.ctx.lineWidth = 3;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';
            
            const isDark = document.documentElement.classList.contains('dark');
            this.ctx.strokeStyle = isDark ? '#FFFFFF' : '#0F172A';

            // Kembalikan gambar setelah di-resize
            savedImage.onload = () => {
                this.ctx.drawImage(savedImage, 0, 0);
            };
        };
        
        setTimeout(resizeCanvas, 100);
        window.addEventListener('resize', resizeCanvas);
        
        this.$watch('value', (val) => {
            if (!val) {
                this.hasSavedPreview = false;
                this.lastDrawnValue = null;
                if (this.ctx) {
                    const canvas = this.$refs.canvas;
                    this.ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
                this.$dispatch('signature-updated', { id: '{{ $id }}', hasSignature: false, value: null });
            } else {
                if (!this.isDrawing && val !== this.lastDrawnValue) {
                    this.hasSavedPreview = true;
                }
                this.$dispatch('signature-updated', { id: '{{ $id }}', hasSignature: true, value: val });
            }
        });

        if (this.value) {
            this.hasSavedPreview = true;
            this.$dispatch('signature-updated', { id: '{{ $id }}', hasSignature: true, value: this.value });
        }
    },

    syncExternalValue(detail) {
        if (!detail || !detail.signatures) return;
        if (!Object.prototype.hasOwnProperty.call(detail.signatures, '{{ $id }}')) return;

        const incoming = detail.signatures['{{ $id }}'] || null;
        this.lastDrawnValue = null;
        this.value = incoming;
        this.hasSavedPreview = Boolean(incoming);
        if (!incoming && this.ctx) {
            const canvas = this.$refs.canvas;
            this.ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
        this.$dispatch('signature-updated', {
            id: '{{ $id }}',
            hasSignature: Boolean(incoming),
            value: incoming
        });
    },
    
    getMousePos(e) {
        const rect = this.$refs.canvas.getBoundingClientRect();
        const scaleX = this.$refs.canvas.width / rect.width;
        const scaleY = this.$refs.canvas.height / rect.height;
        return {
            x: (e.clientX - rect.left) * scaleX,
            y: (e.clientY - rect.top) * scaleY
        };
    },
    
    getTouchPos(e) {
        const rect = this.$refs.canvas.getBoundingClientRect();
        const scaleX = this.$refs.canvas.width / rect.width;
        const scaleY = this.$refs.canvas.height / rect.height;
        return {
            x: (e.touches[0].clientX - rect.left) * scaleX,
            y: (e.touches[0].clientY - rect.top) * scaleY
        };
    },
    
    startDrawing(e) {
        if (this.hasSavedPreview) return;
        this.isDrawing = true;
        this.lastPos = this.getMousePos(e);
        const isDark = document.documentElement.classList.contains('dark');
        this.ctx.strokeStyle = isDark ? '#FFFFFF' : '#0F172A';
    },
    
    startTouch(e) {
        if (this.hasSavedPreview) return;
        this.isDrawing = true;
        this.lastPos = this.getTouchPos(e);
        const isDark = document.documentElement.classList.contains('dark');
        this.ctx.strokeStyle = isDark ? '#FFFFFF' : '#0F172A';
    },
    
    draw(e) {
        if (!this.isDrawing) return;
        const currentPos = this.getMousePos(e);
        
        this.ctx.beginPath();
        this.ctx.moveTo(this.lastPos.x, this.lastPos.y);
        this.ctx.lineTo(currentPos.x, currentPos.y);
        this.ctx.stroke();
        
        this.lastPos = currentPos;
    },
    
    drawTouch(e) {
        if (!this.isDrawing) return;
        const currentPos = this.getTouchPos(e);
        
        this.ctx.beginPath();
        this.ctx.moveTo(this.lastPos.x, this.lastPos.y);
        this.ctx.lineTo(currentPos.x, currentPos.y);
        this.ctx.stroke();
        
        this.lastPos = currentPos;
    },
    
    stopDrawing() {
        if (!this.isDrawing) return;
        this.isDrawing = false;
        
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = this.$refs.canvas.width;
        tempCanvas.height = this.$refs.canvas.height;
        const tempCtx = tempCanvas.getContext('2d');
        
        const isDark = document.documentElement.classList.contains('dark');
        
        // Fill background: black for dark mode (so it inverts to white), white for light mode
        tempCtx.fillStyle = isDark ? '#000000' : '#FFFFFF';
        tempCtx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
        
        // Draw the strokes
        tempCtx.drawImage(this.$refs.canvas, 0, 0);
        
        if (isDark) {
            const imgData = tempCtx.getImageData(0, 0, tempCanvas.width, tempCanvas.height);
            const data = imgData.data;
            for (let i = 0; i < data.length; i += 4) {
                data[i] = 255 - data[i];
                data[i+1] = 255 - data[i+1];
                data[i+2] = 255 - data[i+2];
            }
            tempCtx.putImageData(imgData, 0, 0);
        }
        
        const dataUrl = tempCanvas.toDataURL('image/png');
        this.lastDrawnValue = dataUrl;
        this.value = dataUrl;
        this.$dispatch('signature-updated', { id: '{{ $id }}', hasSignature: true, value: this.value });
    },
    
    clear() {
        const canvas = this.$refs.canvas;
        if (this.ctx) {
            this.ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
        this.hasSavedPreview = false;
        this.lastDrawnValue = null;
        this.value = null;
        this.$dispatch('signature-updated', { id: '{{ $id }}', hasSignature: false, value: null });
    }
}" @draft-signatures-sync.window="syncExternalValue($event.detail)" class="glass-panel relative w-full overflow-hidden group/sig">
    <canvas id="{{ $id }}" x-ref="canvas" 
        class="w-full h-48 cursor-crosshair touch-none" style="touch-action: none;"
        @mousedown="startDrawing($event)"
        @mousemove="draw($event)"
        @mouseup="stopDrawing()"
        @mouseleave="stopDrawing()"
        @touchstart.prevent="startTouch($event)"
        @touchmove.prevent="drawTouch($event)"
        @touchend.prevent="stopDrawing()"></canvas>

    <!-- Preview Tanda Tangan Tersimpan (dari Draft MIR) -->
    <div x-show="hasSavedPreview && value"
         x-cloak
         class="absolute inset-0 bg-white flex items-center justify-center p-2 z-10">
        <img :src="value" alt="Tanda tangan tersimpan" class="max-h-full max-w-full object-contain select-none pointer-events-none" />
        <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold shadow-xs">
            <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            {{ __('TTD Tersimpan') }}
        </span>
    </div>
    
    <div class="absolute bottom-3 left-3 pointer-events-none" x-show="!value">
        <span class="text-xs text-slate-400 font-medium">{{ $placeholder }}</span>
    </div>
    
    <button type="button" @click="clear()" x-show="value" x-transition class="absolute top-2.5 right-2.5 z-20 inline-flex items-center gap-1 px-2 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition-colors border border-red-200 text-[11px] font-bold cursor-pointer shadow-xs" title="Hapus / Ulangi Tanda Tangan">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
        <span x-show="hasSavedPreview">{{ __('Ulangi') }}</span>
    </button>
</div>

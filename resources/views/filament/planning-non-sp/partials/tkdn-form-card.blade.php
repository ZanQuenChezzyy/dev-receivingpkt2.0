<section class="pkt-bento-card pkt-glass-card !border-[#F47920]/45 p-5 sm:p-6 space-y-5">
    {{-- Header Form TKDN --}}
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-black/[0.06] dark:border-white/[0.08]">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#0D67BF] to-[#0054A6] text-white flex items-center justify-center shadow-sm shadow-[#0054A6]/30 shrink-0">
                <x-heroicon-o-document-check class="w-5 h-5" />
            </span>
            <div>
                <span class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">
                    Formulir Resmi D28600 &bull; P3DN Kemenperin
                </span>
                <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                    Formulir Identifikasi Kebutuhan Barang (Form TKDN)
                </h3>
            </div>
        </div>
        <button type="button" wire:click="$set('showTkdnForm', false)" class="pkt-btn-glass !py-1.5 !px-3">
            <x-heroicon-m-x-mark class="w-4 h-4" />
            Tutup
        </button>
    </div>

    {{-- Callout Info Prefill --}}
    <div class="rounded-2xl bg-[#0054A6]/8 dark:bg-[#0054A6]/18 border border-[#0054A6]/20 px-4 py-3 text-xs text-slate-700 dark:text-slate-200 flex items-start gap-2.5">
        <x-heroicon-o-information-circle class="w-4 h-4 text-[#0054A6] dark:text-[#83A2DB] shrink-0 mt-0.5" />
        <span>
            Kolom <strong>Manufacture</strong>, <strong>Ref Pencatatan</strong>, <strong>TKDN</strong>, <strong>BMP</strong>, <strong>Kategori</strong>, dan <strong>TKDN Minimum</strong> terisi otomatis dari formulir terakhir material yang sama. Periksa kembali kesesuaiannya pada laman P3DN Kemenperin lalu pastikan tanggal pengecekannya.
        </span>
    </div>

    {{-- Identitas Umum Pengadaan --}}
    <div class="space-y-3">
        <div class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
            1. Identitas Pengadaan
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
                <label class="pkt-glass-label">Nama Pengadaan <span class="text-[#CE6969]">*</span></label>
                <div class="pkt-glass-input-wrap">
                    <input type="text" wire:model="tkdnForm.procurement_name" placeholder="Nama pengadaan barang..." class="pkt-glass-input" />
                </div>
            </div>
            <div>
                <label class="pkt-glass-label">Unit Kerja Peminta</label>
                <div class="pkt-glass-input-wrap">
                    <input type="text" wire:model="tkdnForm.requesting_unit_name" placeholder="PP&P" class="pkt-glass-input" />
                </div>
            </div>
            <div>
                <label class="pkt-glass-label">Estimasi Kebutuhan Barang</label>
                <div class="pkt-glass-input-wrap">
                    <input type="text" wire:model="tkdnForm.estimated_need_label" placeholder="Contoh: Februari 2027" class="pkt-glass-input" />
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar Item Material (Card-per-Item Responsif, Bebas Scroll Horizontal Sempit) --}}
    <div class="space-y-3">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                2. Rincian Pengecekan P3DN per Material
            </span>
            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300 tabular-nums">
                {{ count($tkdnForm['items'] ?? []) }} item
            </span>
        </div>

        <div class="space-y-3">
            @foreach (($tkdnForm['items'] ?? []) as $idx => $it)
                <div class="pkt-glass-inset p-4 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-black/[0.05] dark:border-white/[0.07]">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded-md bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB]">
                                {{ $it['code'] ?? '-' }}
                            </span>
                            <strong class="text-xs font-extrabold text-[#10141A] dark:text-white truncate">
                                {{ $it['name'] ?? '' }}
                            </strong>
                        </div>
                        <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400 tabular-nums">
                            {{ number_format((float) ($it['qty'] ?? 0), 0, ',', '.') }} {{ $it['sat'] ?? 'Kg' }}
                            &middot;
                            <span class="text-[#0054A6] dark:text-[#83A2DB]">Rp {{ number_format((float) ($it['total'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="pkt-glass-label">Manufacture / Produsen</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.manuf" placeholder="PT ..." class="pkt-glass-input" />
                            </div>
                        </div>
                        <div>
                            <label class="pkt-glass-label">Ref. Pencatatan P3DN</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.ref" placeholder="Kemenperin P3DN" class="pkt-glass-input" />
                            </div>
                        </div>
                        <div>
                            <label class="pkt-glass-label">Nilai TKDN</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.tkdn" placeholder="42,50%" class="pkt-glass-input tabular-nums" />
                            </div>
                        </div>
                        <div>
                            <label class="pkt-glass-label">Nilai BMP</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.bmp" placeholder="-" class="pkt-glass-input tabular-nums" />
                            </div>
                        </div>
                        <div>
                            <label class="pkt-glass-label">Tanggal Cek P3DN</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.cek" placeholder="dd/mm/yyyy" class="pkt-glass-input tabular-nums" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="pkt-glass-label">Kategori Barang</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.kat" placeholder="Barang Wajib / Dimaksimalkan / Diberdayakan" class="pkt-glass-input" />
                            </div>
                        </div>
                        <div>
                            <label class="pkt-glass-label">TKDN Minimum</label>
                            <div class="pkt-glass-input-wrap">
                                <input type="text" wire:model="tkdnForm.items.{{ $idx }}.min" placeholder="40%" class="pkt-glass-input tabular-nums" />
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Keterangan Tambahan --}}
    <div>
        <label class="pkt-glass-label">Keterangan / Dasar Pencatatan</label>
        <div class="pkt-glass-input-wrap !rounded-2xl">
            <textarea wire:model="tkdnForm.notes" rows="2" placeholder="Hasil penelusuran sertifikat TKDN aktif pada laman tkdn.kemenperin.go.id..." class="pkt-glass-input resize-y"></textarea>
        </div>
    </div>

    {{-- Footer Aksi --}}
    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-black/[0.06] dark:border-white/[0.08]">
        <button type="button" wire:click="$set('showTkdnForm', false)" class="pkt-btn-glass">
            Batal
        </button>
        <button type="button" wire:click="saveTkdnForm" class="pkt-btn-primary">
            <x-heroicon-o-check-badge class="w-4 h-4" />
            Terbitkan Form TKDN &amp; Ambil Nomor Urut
        </button>
    </div>
</section>

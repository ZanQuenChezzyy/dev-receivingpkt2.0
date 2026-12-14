<div class="min-h-screen bg-slate-50 dark:bg-[#0B0F17] py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        Unit Pergudangan Sparepart · Departemen PP&amp;P
                    </span>
                    <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">
                        Formulir Pengambilan Material Gudang Sparepart (MIR)
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Pilih gudang asal (3B01–3C02) dan kategori pengambilan (Rutin atau Turn Around).
                    </p>
                </div>
            </div>
        </div>

        @if ($submittedMirNumber)
            <div class="rounded-2xl border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/30 p-5 space-y-2">
                <div class="text-sm font-bold text-emerald-900 dark:text-emerald-200">
                    Pengajuan MIR Berhasil Dicatat: <span class="font-mono">{{ $submittedMirNumber }}</span>
                </div>
                <p class="text-xs text-emerald-800 dark:text-emerald-300">
                    Data telah masuk ke antrean Inspect Reservasi &amp; Inspect CI petugas gudang terkait.
                </p>
                @if ($submittedWithNegativeWarning)
                    <p class="text-xs font-semibold text-red-700 dark:text-red-300">
                        Catatan: Pengambilan ini tercatat dengan penanda audit BOH Negatif karena jumlah melebihi saldo sistem saat input.
                    </p>
                @endif
            </div>
        @endif

        <form wire:submit="submit" class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-6 shadow-xs space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Gudang / SLoc Asal *</label>
                    <select wire:model.live="sparepart_warehouse_id" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                        <option value="">-- Pilih Gudang --</option>
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->storage_location }} — {{ $wh->name }} ({{ $wh->group_name }})</option>
                        @endforeach
                    </select>
                    @error('sparepart_warehouse_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Kategori Pengambilan *</label>
                    <select wire:model="issue_type" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                        <option value="rutin">Pengambilan Rutin</option>
                        <option value="ta">Pengambilan Turn Around (TA)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">NPK SAP Pemohon *</label>
                    <input type="text" wire:model.blur="requester_npk" placeholder="Masukkan NPK SAP" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                    @error('requester_npk') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Nama Pemohon / Pengambil *</label>
                    <input type="text" wire:model="requester_name" placeholder="Nama lengkap" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                    @error('requester_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Unit Kerja *</label>
                    <input type="text" wire:model="unit_kerja" placeholder="Contoh: HARMEKANIK P1A" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                    @error('unit_kerja') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">No. Reservasi SAP</label>
                    <input type="text" wire:model="reservation_no" placeholder="Opsional" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Nomor Equipment</label>
                    <input type="text" wire:model="equipment_no" placeholder="Contoh: P-101A" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">No. HP</label>
                    <input type="text" wire:model="no_hp" placeholder="08xx" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Pabrik</label>
                    <input type="text" list="pabrik-list" wire:model="pabrik" placeholder="Pabrik" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                    <datalist id="pabrik-list">
                        @foreach ($pabrikOptions as $p)
                            <option value="{{ $p }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Area</label>
                    <input type="text" list="area-list" wire:model="area" placeholder="Area" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                    <datalist id="area-list">
                        @foreach ($areaOptions as $a)
                            <option value="{{ $a }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Planner</label>
                    <input type="text" list="planner-list" wire:model="planner_name" placeholder="Nama Planner" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-sm" />
                    <datalist id="planner-list">
                        @foreach ($planners as $pl)
                            <option value="{{ $pl }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>

            @if ($hasNegativeWarning)
                <div class="rounded-xl border border-red-300 bg-red-50 dark:bg-red-950/30 dark:border-red-700 p-4 text-xs text-red-800 dark:text-red-200">
                    <strong>Peringatan — Melebihi BOH Tercatat:</strong> Satu atau lebih material diminta melebihi saldo BOH sistem saat ini. Pengajuan tetap dapat diproses dan akan diberi penanda audit BOH Negatif untuk rekonsiliasi SAP.
                </div>
            @endif

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Material</h2>
                    <button type="button" wire:click="addItem" class="px-3 py-1.5 rounded-lg bg-emerald-600/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold hover:bg-emerald-600 hover:text-white transition-colors cursor-pointer">
                        + Tambah Baris Material
                    </button>
                </div>

                @foreach ($items as $idx => $item)
                    @php
                        $rowNegative = ($item['current_boh'] ?? null) !== null && (float) ($item['qty_requested'] ?? 0) > (float) $item['current_boh'];
                    @endphp
                    <div class="rounded-xl border {{ $rowNegative ? 'border-red-400 bg-red-50/50 dark:bg-red-950/20' : 'border-slate-200 dark:border-white/10' }} p-4 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Kode Material SAP *</label>
                                <input type="text" wire:model.blur="items.{{ $idx }}.material_code_sap" wire:change="lookupMaterial({{ $idx }})" class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2.5 py-2 text-xs font-mono" />
                            </div>
                            <div class="md:col-span-5">
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Deskripsi Material *</label>
                                <input type="text" wire:model="items.{{ $idx }}.description" class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2.5 py-2 text-xs" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Qty *</label>
                                <input type="number" step="any" min="0.0001" wire:model.live="items.{{ $idx }}.qty_requested" class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2.5 py-2 text-xs text-right font-mono" />
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">UoM</label>
                                <input type="text" wire:model="items.{{ $idx }}.uom" class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2 py-2 text-xs text-center" />
                            </div>
                            <div class="md:col-span-1 text-right">
                                @if (count($items) > 1)
                                    <button type="button" wire:click="removeItem({{ $idx }})" class="px-2 py-2 text-xs font-semibold text-red-600 hover:underline cursor-pointer">Hapus</button>
                                @endif
                            </div>
                        </div>
                        @if (($item['current_boh'] ?? null) !== null)
                            <div class="text-[11px] {{ $rowNegative ? 'text-red-700 font-bold' : 'text-slate-500' }}">
                                BOH Tercatat di Gudang: {{ number_format((float) $item['current_boh'], 2, ',', '.') }} {{ $item['uom'] }}
                                @if ($rowNegative)
                                    — Melebihi BOH (akan tercatat dengan penanda audit BOH Negatif)
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white transition-colors cursor-pointer">
                    <span>Kirim Pengajuan MIR Gudang</span>
                </button>
            </div>
        </form>
    </div>
</div>

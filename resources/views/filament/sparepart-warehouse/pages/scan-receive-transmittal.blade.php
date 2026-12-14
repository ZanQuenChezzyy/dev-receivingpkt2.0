<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Panel Input Scan QR / Barcode / Manual --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Scan QR Transmittal atau Masukkan Kode</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Pindai QR pada lembar cetak Transmittal dari Receiving, atau ketik nomor Transmittal, MatDoc 105, atau nomor PO lalu tekan Enter.
                </p>
            </div>

            <form wire:submit="lookupTransmittal" class="flex flex-col sm:flex-row gap-3">
                <input
                    type="text"
                    wire:model="scanCode"
                    placeholder="Contoh: TRM-GDG/202612/0001 atau MatDoc 105..."
                    class="flex-1 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-emerald-600 focus:ring-emerald-600"
                    autofocus
                />
                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors cursor-pointer"
                >
                    <span>Cari Transmittal</span>
                </button>
            </form>
        </div>

        {{-- Detail Pencocokan BOH Transmittal Terpilih --}}
        @if ($activeTransmittal)
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-white/10">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-lg font-extrabold text-slate-900 dark:text-white font-mono">
                                {{ $activeTransmittal->transmittal_no }}
                            </span>
                            @php
                                $statusBadge = match ($activeTransmittal->handover_status) {
                                    'received' => ['Diterima (Sesuai)', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'],
                                    'discrepancy' => ['Selisih BOH', 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300'],
                                    'partially_received' => ['Diterima Sebagian', 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'],
                                    default => ['Menunggu Konfirmasi Gudang', 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300'],
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $statusBadge[1] }}">
                                {{ $statusBadge[0] }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Tujuan Receiving: <strong class="text-slate-800 dark:text-slate-200">{{ $activeTransmittal->destination?->name ?? '-' }}</strong>
                            &middot; Tanggal: {{ $activeTransmittal->tanggal?->format('d/m/Y') ?? '-' }}
                            &middot; Pengirim: {{ $activeTransmittal->createdBy?->name ?? '-' }}
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Gudang / SLoc Penerima:</label>
                        <select
                            wire:model.live="targetWarehouseId"
                            class="rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-xs font-semibold text-slate-900 dark:text-white"
                        >
                            <option value="">-- Pilih SLoc Gudang --</option>
                            @foreach ($manageableWarehouses as $wh)
                                <option value="{{ $wh->id }}">
                                    {{ $wh->storage_location }} — {{ $wh->name }} ({{ $wh->group_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-3 py-2.5">Material &amp; PO</th>
                                <th class="px-3 py-2.5">Deskripsi</th>
                                <th class="px-3 py-2.5 text-right">Qty Kirim (Receiving)</th>
                                <th class="px-3 py-2.5 text-right w-32">Qty Terima (Fisik)</th>
                                <th class="px-3 py-2.5 text-center">Selisih BOH</th>
                                <th class="px-3 py-2.5 w-36">Bin Lokasi</th>
                                <th class="px-3 py-2.5 w-44">Catatan / BA Selisih</th>
                                <th class="px-3 py-2.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-white/10">
                            @foreach ($activeTransmittal->items as $item)
                                @php
                                    $batchItem = $item->batchItem;
                                    $detail = $item->detail;
                                    $matCode = $batchItem?->material_code ?: ($detail?->material_code ?: '-');
                                    $desc = $batchItem?->description ?: ($detail?->description ?: '-');
                                    $poNo = $batchItem?->po_number ?: ($detail?->purchaseOrderIssued?->purchase_order_no ?: '-');
                                    $uom = $batchItem?->uom ?: ($detail?->uoi ?: 'EA');
                                    $qtySent = $item->qty_sent !== null ? (float) $item->qty_sent : (float) ($batchItem?->quantity ?? $detail?->quantity ?? 0);
                                    $qtyInput = (float) ($itemInputs[$item->id]['qty_received'] ?? $qtySent);
                                    $diff = round($qtyInput - $qtySent, 4);
                                    $isLocked = in_array($item->receive_status, ['matched', 'discrepancy'], true);
                                @endphp
                                <tr class="{{ abs($diff) > 0.0001 ? 'bg-red-50/70 dark:bg-red-950/20' : '' }}">
                                    <td class="px-3 py-2.5 align-top">
                                        <div class="font-mono font-bold text-slate-900 dark:text-white">{{ $matCode }}</div>
                                        <div class="text-[11px] text-slate-500">PO: {{ $poNo }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 align-top text-slate-700 dark:text-slate-200 max-w-xs">
                                        {{ $desc }}
                                    </td>
                                    <td class="px-3 py-2.5 align-top text-right font-mono font-bold text-slate-800 dark:text-slate-100">
                                        {{ number_format($qtySent, 2, ',', '.') }} {{ $uom }}
                                    </td>
                                    <td class="px-3 py-2.5 align-top">
                                        <input
                                            type="number"
                                            step="any"
                                            min="0"
                                            wire:model.live="itemInputs.{{ $item->id }}.qty_received"
                                            @disabled($isLocked)
                                            class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-right font-mono text-xs"
                                        />
                                    </td>
                                    <td class="px-3 py-2.5 align-top text-center font-mono font-bold">
                                        @if (abs($diff) > 0.0001)
                                            <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300">
                                                {{ $diff > 0 ? '+'.$diff : $diff }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                Sesuai
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 align-top">
                                        <input
                                            type="text"
                                            wire:model="itemInputs.{{ $item->id }}.bin_lokasi"
                                            placeholder="Rak / Bin"
                                            @disabled($isLocked)
                                            class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs"
                                        />
                                    </td>
                                    <td class="px-3 py-2.5 align-top">
                                        <input
                                            type="text"
                                            wire:model="itemInputs.{{ $item->id }}.notes"
                                            placeholder="Catatan fisik / selisih"
                                            @disabled($isLocked)
                                            class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs"
                                        />
                                    </td>
                                    <td class="px-3 py-2.5 align-top text-center">
                                        @if ($item->receive_status === 'matched')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Diterima</span>
                                        @elseif ($item->receive_status === 'discrepancy')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-700">Selisih</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Menunggu</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-3 border-t border-slate-200/80 dark:border-white/10">
                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Catatan Serah Terima (Opsional)</label>
                        <input
                            type="text"
                            wire:model="handoverNotes"
                            placeholder="Catatan berita acara penerimaan gudang..."
                            class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-950 px-3 py-2 text-xs"
                        />
                    </div>
                    <button
                        type="button"
                        wire:click="confirmReceipt"
                        @disabled(! $canManageSelected)
                        class="inline-flex items-center justify-center gap-2 rounded-xl {{ $canManageSelected ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer' : 'bg-slate-400 cursor-not-allowed' }} px-5 py-2.5 text-sm font-bold text-white transition-colors"
                    >
                        <span>{{ $canManageSelected ? 'Konfirmasi Terima & Posting ke BOH' : 'Hanya Baca (Di Luar Grup Gudang Anda)' }}</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Daftar Transmittal Masuk dari Receiving yang Menunggu Konfirmasi --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Antrean Transmittal dari Receiving</h3>
                <span class="text-xs text-slate-500">{{ $pendingTransmittals->count() }} dokumen aktif</span>
            </div>

            @if ($pendingTransmittals->isEmpty())
                <p class="text-xs text-slate-500 py-4 text-center">Belum ada antrean transmittal yang menunggu penerimaan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500">
                                <th class="px-3 py-2">No. Transmittal</th>
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2">Tujuan Receiving</th>
                                <th class="px-3 py-2 text-center">Item</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/60 dark:divide-white/10">
                            @foreach ($pendingTransmittals as $row)
                                <tr>
                                    <td class="px-3 py-2 font-mono font-bold text-slate-900 dark:text-white">{{ $row->transmittal_no }}</td>
                                    <td class="px-3 py-2 text-slate-600 dark:text-slate-300">{{ $row->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row->destination?->name ?? '-' }}</td>
                                    <td class="px-3 py-2 text-center font-semibold">{{ $row->items_count }}</td>
                                    <td class="px-3 py-2">{{ $row->handover_status ?? 'sent' }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <button
                                            type="button"
                                            wire:click="loadTransmittal({{ $row->id }})"
                                            class="px-3 py-1 rounded-lg bg-emerald-600/10 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white font-semibold transition-colors cursor-pointer"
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
</x-filament-panels::page>

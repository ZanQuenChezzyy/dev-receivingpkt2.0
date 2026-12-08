<div class="space-y-5 text-sm">
    {{-- Ringkasan Fakta Stok --}}
    <div class="rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/[0.08] p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0054A6]/12 text-[#0054A6] dark:text-[#83A2DB]">
                    SAP {{ $material->material_code }}
                </span>
                @if ($material->spec_reference)
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $material->spec_reference }}</span>
                @endif
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ match ($status['key']) { 'urgent' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300', 'soon' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'pr' => 'bg-[#0054A6]/15 text-[#0054A6] dark:text-sky-300', 'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', default => 'bg-slate-200/70 dark:bg-white/10 text-slate-600 dark:text-slate-300' } }}">
                {{ $status['label'] }}
            </span>
        </div>

        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $status['reason'] }}</p>

        @php
            $facts = [
                ['BOH (Gudang)', number_format((float) $material->boh, 0, ',', '.').' '.$material->uom],
                ['BOH + BOO', number_format($material->booh(), 0, ',', '.').' '.$material->uom],
                ['In QC', number_format((float) $material->qc_qty, 0, ',', '.')],
                ['Pemakaian / Bln', number_format((float) $material->monthly_usage, 0, ',', '.')],
                ['Batas ROP', number_format((float) $material->rop, 0, ',', '.')],
                ['Max Stock', $material->max_stock !== null ? number_format((float) $material->max_stock, 0, ',', '.') : '-'],
                ['Sisa Stok', $material->monthsOfCoverageBoh() !== null ? $material->monthsOfCoverageBoh().' bln' : '-'],
                ['Habis (BOH)', $material->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '-'],
                ['Habis (BOOH)', $material->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '-'],
                ['Delivery Time', $material->delivery_time_days ? $material->delivery_time_days.' hari' : '-'],
                ['Total Lead Time', $material->total_lead_time_days ? $material->total_lead_time_days.' hari' : '-'],
                ['Rencana PR', $material->planned_pr_date?->translatedFormat('d M Y') ?? '-'],
            ];
        @endphp

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5">
            @foreach ($facts as [$fl, $fv])
                <div class="rounded-xl bg-white dark:bg-[#151B24] border border-black/[0.05] dark:border-white/[0.07] p-2.5">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $fl }}</div>
                    <div class="text-xs font-extrabold text-[#10141A] dark:text-white mt-0.5 tabular-nums">{{ $fv }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Riwayat OE / HPS --}}
    <div class="rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/[0.08] p-4 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h4 class="text-xs font-bold uppercase tracking-wider text-[#0054A6] dark:text-[#83A2DB]">
                Riwayat OE / HPS ({{ $oes->count() }})
            </h4>
            @if ($hasSpek)
                <x-filament::button
                    size="xs"
                    color="info"
                    icon="heroicon-o-document-arrow-down"
                    wire:click="downloadSpekPdf('{{ $material->material_code }}', 'SPEK_{{ $material->material_code }}')"
                >
                    Unduh SPEK (PDF)
                </x-filament::button>
            @endif
        </div>

        @if ($oes->isEmpty())
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Belum ada riwayat OE. Gunakan aksi <strong>Buat OE Baru (Kalkulator)</strong> pada baris material di tabel.
            </p>
        @else
            <div class="overflow-x-auto rounded-xl border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-white/[0.04] text-slate-500 dark:text-slate-400 border-b border-black/[0.06] dark:border-white/[0.08]">
                        <tr>
                            <th class="px-3 py-2 font-semibold">No. PR / Draft</th>
                            <th class="px-3 py-2 font-semibold">Tgl Est.</th>
                            <th class="px-3 py-2 font-semibold">Metode</th>
                            <th class="px-3 py-2 font-semibold text-right">Qty</th>
                            <th class="px-3 py-2 font-semibold text-right">OE/Unit</th>
                            <th class="px-3 py-2 font-semibold text-right">Total OE</th>
                            <th class="px-3 py-2 font-semibold text-right">PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                        @foreach ($oes as $oe)
                            <tr>
                                <td class="px-3 py-2 font-mono font-bold {{ $oe->is_draft ? 'text-amber-600 dark:text-amber-400' : 'text-[#0054A6] dark:text-[#83A2DB]' }}">
                                    {{ $oe->pr_number }}
                                </td>
                                <td class="px-3 py-2 tabular-nums">{{ $oe->estimation_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $oe->method }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $oe->quantity, 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right font-semibold tabular-nums">Rp {{ number_format((float) $oe->final_unit_price_idr, 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right font-bold tabular-nums">Rp {{ number_format((float) $oe->total_oe_idr, 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right">
                                    <x-filament::button
                                        size="xs"
                                        color="gray"
                                        icon="heroicon-o-arrow-down-tray"
                                        wire:click="downloadOePdf('{{ $oe->pr_number }}', '{{ $oe->kind }}')"
                                    >
                                        PDF OE
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Form TKDN & Surat Klarifikasi (bila ada) --}}
    @if ($tkdns->isNotEmpty() || $letters->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if ($tkdns->isNotEmpty())
                <div class="rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/[0.08] p-4 space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Form TKDN Terbit</h4>
                    @foreach ($tkdns as $tf)
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-white dark:bg-[#151B24] border border-black/[0.05] dark:border-white/[0.07] px-3 py-2 text-xs">
                            <div class="min-w-0">
                                <div class="font-mono font-bold text-[#0054A6] dark:text-[#83A2DB] truncate">{{ $tf->form_number }}</div>
                                <div class="text-[11px] text-slate-500 truncate">PR {{ $tf->pr_number }} &middot; {{ $tf->procurement_name }}</div>
                            </div>
                            <x-filament::button size="xs" color="success" wire:click="downloadTkdnPdf({{ $tf->id }})">
                                PDF
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($letters->isNotEmpty())
                <div class="rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/[0.08] p-4 space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#F47920]">Riwayat Surat Klarifikasi</h4>
                    @foreach ($letters as $ltr)
                        <div class="rounded-xl bg-white dark:bg-[#151B24] border border-black/[0.05] dark:border-white/[0.07] px-3 py-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#10141A] dark:text-white">{{ $ltr->sender }} &rarr; {{ $ltr->recipient }}</span>
                                <span class="font-mono text-[10.5px] text-slate-500">{{ $ltr->letter_date?->format('d/m/Y') ?? '-' }}</span>
                            </div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">{{ $ltr->subject }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Teks PR SAP (Siap Salin) --}}
    <div x-data="{ copiedHead: false, copiedItem: false }" class="rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/[0.08] p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-xs font-bold uppercase tracking-wider text-[#F47920]">
                Teks PR SAP (Siap Salin)
            </h4>
            <div class="flex items-center gap-1.5">
                @if ($prText['has_b3'])
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/15 text-rose-700 dark:text-rose-300">B3</span>
                @endif
                @if ($prText['has_k3'])
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300">Syarat K3 Angkut</span>
                @endif
            </div>
        </div>

        @foreach ($prText['warnings'] as $warn)
            <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 px-3 py-2 text-xs text-amber-800 dark:text-amber-200">
                {{ $warn }}
            </div>
        @endforeach

        <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-[#10141A] dark:text-white">Header Note</span>
                <x-filament::button
                    size="xs"
                    color="gray"
                    icon="heroicon-o-clipboard-document"
                    x-on:click="navigator.clipboard.writeText($refs.prHead.value); copiedHead = true; setTimeout(() => copiedHead = false, 2000)"
                >
                    <span x-text="copiedHead ? 'Tersalin' : 'Salin Header Note'">Salin Header Note</span>
                </x-filament::button>
            </div>
            <textarea
                x-ref="prHead"
                readonly
                rows="8"
                class="w-full rounded-xl border border-black/[0.08] dark:border-white/[0.1] bg-white dark:bg-[#0B1627] p-3 font-mono text-[11.5px] leading-relaxed text-[#10141A] dark:text-slate-100"
            >{{ $prText['header_note'] }}</textarea>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-[#10141A] dark:text-white">Item Text</span>
                <x-filament::button
                    size="xs"
                    color="gray"
                    icon="heroicon-o-clipboard-document"
                    x-on:click="navigator.clipboard.writeText($refs.prItem.value); copiedItem = true; setTimeout(() => copiedItem = false, 2000)"
                >
                    <span x-text="copiedItem ? 'Tersalin' : 'Salin Item Text'">Salin Item Text</span>
                </x-filament::button>
            </div>
            <textarea
                x-ref="prItem"
                readonly
                rows="12"
                class="w-full rounded-xl border border-black/[0.08] dark:border-white/[0.1] bg-white dark:bg-[#0B1627] p-3 font-mono text-[11.5px] leading-relaxed text-[#10141A] dark:text-slate-100"
            >{{ $prText['item_text'] }}</textarea>
        </div>
    </div>
</div>

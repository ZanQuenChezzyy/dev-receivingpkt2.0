<?php

namespace App\Filament\Resources\DeliveryOrderReceipts\Schemas;

use App\Models\DeliveryOrderReceiptDetail;
use App\Models\MaterialIssue;
use App\Models\PurchaseOrderIssued;
use App\Models\WarehouseDeliveryBatchItem;
use App\Models\WarehouseTransmittalItem;
use App\Services\UserBadgeRenderer;
use Carbon\Carbon;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class DeliveryOrderReceiptInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make([
                    Section::make(function ($record): string {
                        $latest = $record?->rdtvCompliances()->latest()->first();
                        if ($latest?->status === 'Menunggu Review') {
                            return 'Pemberitahuan: Vendor Mengunggah Softcopy Sertifikat (Harus Segera Diajukan Ulang)';
                        }

                        if ($latest?->status === 'Disetujui') {
                            return 'Softcopy Sertifikat Susulan — Disetujui (Siap Diajukan Ulang / GRS)';
                        }

                        return 'Softcopy Sertifikat Susulan RDTV';
                    })
                        ->icon('heroicon-o-document-arrow-up')
                        ->iconColor(function ($record): string {
                            $latest = $record?->rdtvCompliances()->latest()->first();

                            return match ($latest?->status) {
                                'Menunggu Review' => 'warning',
                                'Disetujui' => 'success',
                                'Ditolak' => 'danger',
                                default => 'gray',
                            };
                        })
                        ->visible(fn ($record): bool => $record !== null && DbSchema::hasTable('rdtv_compliances') && $record->rdtvCompliances()->exists())
                        ->schema([
                            TextEntry::make('rdtv_softcopy_notice')
                                ->hiddenLabel()
                                ->html()
                                ->getStateUsing(function ($record): HtmlString {
                                    $latest = $record->rdtvCompliances()->latest()->first();
                                    if (! $latest) {
                                        return new HtmlString('');
                                    }

                                    $poNo = e($record->deliveryOrderReceiptDetails->first()?->purchaseOrderIssued?->purchase_order_no ?? '-');
                                    $docType = e($latest->document_type ?: 'Sertifikat / Dokumen Pemenuhan');
                                    $filename = e($latest->original_filename);
                                    $uploadedAt = $latest->created_at?->format('d M Y H:i') ?? '-';
                                    $vendorNotes = e($latest->vendor_notes ?: '-');
                                    $reviewNotes = e($latest->review_notes ?: '');
                                    $fileUrl = asset('storage/'.$latest->file_path);

                                    $statusBanner = match ($latest->status) {
                                        'Menunggu Review' => "<div class='font-bold text-amber-800 dark:text-amber-300 mb-2'>PO {$poNo} memiliki softcopy sertifikat susulan yang baru diunggah vendor melalui portal Lacak PO. Mohon segera periksa dan ajukan ulang ke tim QC/GRS.</div>",
                                        'Disetujui' => "<div class='font-bold text-emerald-700 dark:text-emerald-300 mb-2'>Softcopy sertifikat untuk PO {$poNo} telah disetujui dan siap diproses ulang untuk penerbitan GRS.</div>",
                                        default => "<div class='font-bold text-rose-700 dark:text-rose-300 mb-2'>Softcopy sertifikat sebelumnya ditolak. Menunggu unggahan revisi dari vendor.</div>",
                                    };

                                    $boxClasses = match ($latest->status) {
                                        'Menunggu Review' => 'bg-amber-50 dark:bg-amber-950/30 border-amber-300 dark:border-amber-600/50',
                                        'Disetujui' => 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-300 dark:border-emerald-600/50',
                                        default => 'bg-rose-50 dark:bg-rose-950/30 border-rose-300 dark:border-rose-600/50',
                                    };

                                    $reviewHtml = $reviewNotes !== ''
                                        ? "<div class='mt-1.5 text-slate-700 dark:text-slate-300'><span class='font-semibold'>Catatan Review Petugas:</span> {$reviewNotes}</div>"
                                        : '';

                                    return new HtmlString("
                                        <div class='p-4 rounded-xl border {$boxClasses} text-xs space-y-1.5'>
                                            {$statusBanner}
                                            <div class='grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-slate-700 dark:text-slate-300'>
                                                <div><span class='font-semibold text-slate-500 dark:text-slate-400'>Jenis Dokumen:</span> <span class='font-bold text-slate-900 dark:text-white'>{$docType}</span></div>
                                                <div><span class='font-semibold text-slate-500 dark:text-slate-400'>Waktu Unggah:</span> {$uploadedAt}</div>
                                            </div>
                                            <div><span class='font-semibold text-slate-500 dark:text-slate-400'>Nama File:</span> <span class='font-mono font-bold text-primary-600 dark:text-primary-400 break-all'>{$filename}</span></div>
                                            <div><span class='font-semibold text-slate-500 dark:text-slate-400'>Catatan Vendor:</span> <span class='italic'>{$vendorNotes}</span></div>
                                            {$reviewHtml}
                                            <div class='pt-2'>
                                                <a href='{$fileUrl}' target='_blank' rel='noopener noreferrer' class='inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary-600 text-white font-bold text-xs hover:bg-primary-700 transition'>
                                                    Buka / Unduh Softcopy Sertifikat
                                                </a>
                                            </div>
                                        </div>
                                    ");
                                }),
                        ]),

                    Section::make('Informasi Surat Jalan & PO')
                        ->icon('heroicon-o-document-text')
                        ->schema([
                            Grid::make(2)->schema([
                                TextEntry::make('document_code')
                                    ->label('Kode Dokumen')
                                    ->weight(FontWeight::Bold)
                                    ->color('primary')
                                    ->icon('heroicon-m-qr-code')
                                    ->copyable()
                                    ->columnSpanFull(),

                                TextEntry::make('deliveryOrderReceiptDetails.0.purchaseOrderIssued.purchase_order_no')
                                    ->label('Nomor Purchase Order')
                                    ->icon('heroicon-m-shopping-cart')
                                    ->placeholder('Tidak ada PO terkait')
                                    ->weight(FontWeight::Medium),

                                TextEntry::make('delivery_order_no')
                                    ->label('No. Surat Jalan (DO)')
                                    ->icon('heroicon-m-truck')
                                    ->weight(FontWeight::Medium),

                                Grid::make(3)
                                    ->schema([
                                        TextEntry::make('received_date')
                                            ->label('Tanggal Kedatangan')
                                            ->icon('heroicon-m-calendar-days')
                                            ->date('d F Y'),

                                        TextEntry::make('source_type')
                                            ->label('Tipe Material')
                                            ->badge()
                                            ->color(fn (string $state): string => match ($state) {
                                                'Bahan Baku NPK' => 'success',
                                                'Chemical/Karung' => 'warning',
                                                'Sparepart' => 'info',
                                                default => 'gray',
                                            }),

                                        TextEntry::make('receipt_mode')
                                            ->label('Mode Kedatangan')
                                            ->icon('heroicon-m-truck')
                                            ->badge()
                                            ->color(fn (string $state): string => $state === 'Indent' ? 'warning' : 'success'),

                                        TextEntry::make('stage')
                                            ->label('Termin / Tahapan')
                                            ->icon('heroicon-m-tag')
                                            ->badge()
                                            ->getStateUsing(function ($record) {
                                                if ($record?->receipt_mode === 'Termin') {
                                                    if ($record->termins->isEmpty()) {
                                                        return ['Belum Ada Termin'];
                                                    }

                                                    return $record->termins->map(function ($termin) {
                                                        $percentage = (float) $termin->percentage;

                                                        return "{$termin->stage}: {$percentage}%";
                                                    })->toArray();
                                                }

                                                return empty($record?->stage) ? ['-'] : [$record->stage];
                                            })
                                            ->listWithLineBreaks()
                                            ->color('info')
                                            ->visible(fn ($record) => $record?->receipt_mode === 'Termin' || ! empty($record?->stage)),
                                    ])->columnSpanFull(),

                                Grid::make(2)
                                    ->schema([
                                        TextEntry::make('dof_number')
                                            ->label('No. DOF')
                                            ->icon('heroicon-m-document')
                                            ->visible(fn ($record) => ! empty($record?->dof_number)),

                                        TextEntry::make('dof_date')
                                            ->label('Tanggal DOF')
                                            ->icon('heroicon-m-calendar')
                                            ->date('d M Y')
                                            ->visible(fn ($record) => ! empty($record?->dof_date)),
                                    ])->columnSpanFull(),
                            ]),
                        ]),

                    Section::make('Informasi Kedatangan Material')
                        ->icon('heroicon-o-truck')
                        ->schema([
                            Grid::make(3)->schema([
                                TextEntry::make('is_physically_received')
                                    ->label('Status Kedatangan')
                                    ->badge()
                                    ->formatStateUsing(fn ($state, $record) => ($record?->receipt_mode === 'Standard' || $state) ? 'Fisik Tiba' : 'Menunggu / Transit')
                                    ->color(fn ($state, $record) => ($record?->receipt_mode === 'Standard' || $state) ? 'success' : 'warning')
                                    ->icon(fn ($state, $record) => ($record?->receipt_mode === 'Standard' || $state) ? 'heroicon-m-check-badge' : 'heroicon-m-truck'),

                                TextEntry::make('arrival_sequence')
                                    ->label('Kedatangan Ke-')
                                    ->visible(fn ($record) => ! empty($record?->arrival_sequence)),

                                TextEntry::make('physical_received_date')
                                    ->label('Tgl Fisik Tiba')
                                    ->date('d M Y')
                                    ->visible(fn ($record) => ! empty($record?->physical_received_date)),

                                TextEntry::make('current_location')
                                    ->label('Posisi Saat Ini')
                                    ->visible(fn ($record) => ! empty($record?->current_location)),

                                TextEntry::make('incoterms')
                                    ->label('Incoterms')
                                    ->visible(fn ($record) => ! empty($record?->incoterms)),

                                TextEntry::make('eta_date')
                                    ->label('Estimasi Tiba (ETA)')
                                    ->date('d M Y')
                                    ->visible(fn ($record) => ! empty($record?->eta_date)),
                            ]),
                        ])
                        ->collapsible()
                        ->collapsed(fn ($record) => $record?->receipt_mode === 'Standard' && empty($record?->arrival_sequence)),

                    Section::make('Riwayat Termin')
                        ->icon('heroicon-o-bars-3-bottom-left')
                        ->schema([
                            RepeatableEntry::make('termins')
                                ->hiddenLabel()
                                ->schema([
                                    Grid::make(4)->schema([
                                        TextEntry::make('stage')
                                            ->label('Tahapan')
                                            ->weight(FontWeight::Bold)
                                            ->color('primary'),

                                        TextEntry::make('percentage')
                                            ->label('Persentase')
                                            ->formatStateUsing(fn ($state) => (float) $state.'%')
                                            ->weight(FontWeight::Bold),

                                        TextEntry::make('post_103')
                                            ->label('Tanggal Post 103')
                                            ->dateTime('d M Y H:i')
                                            ->placeholder('Belum Post')
                                            ->icon(fn ($state) => $state ? 'heroicon-m-check-circle' : 'heroicon-m-clock')
                                            ->color(fn ($state) => $state ? 'success' : 'gray'),

                                        TextEntry::make('qr_103_code')
                                            ->label('Kode QR 103')
                                            ->placeholder('Belum ada kode')
                                            ->icon('heroicon-m-qr-code')
                                            ->copyable()
                                            ->color('info'),
                                    ]),
                                ]),
                        ])
                        ->visible(fn ($record) => $record?->receipt_mode === 'Termin'),

                    Section::make('Dokumen GRS & RDTV Terkait')
                        ->icon(Heroicon::OutlinedDocumentCurrencyDollar)
                        ->schema([
                            RepeatableEntry::make('grsRdtvItems')
                                ->hiddenLabel()
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextEntry::make('grsRdtv.category')
                                            ->label('Kategori')
                                            ->badge()
                                            ->color(fn ($state) => match ($state) {
                                                'GRS' => 'success',
                                                'RDTV' => 'warning',
                                                default => 'gray',
                                            }),
                                        TextEntry::make('created_at')
                                            ->label('Waktu Unggah')
                                            ->dateTime(),
                                        TextEntry::make('file_path')
                                            ->label('File Dokumen')
                                            ->formatStateUsing(fn () => 'Lihat Dokumen')
                                            ->url(fn ($record) => $record->document_url)
                                            ->openUrlInNewTab()
                                            ->icon('heroicon-m-arrow-top-right-on-square')
                                            ->color('primary'),
                                        TextEntry::make('grsRdtv.createdBy.name')
                                            ->label('Diunggah Oleh'),
                                    ]),
                                ])
                                ->visible(fn ($record) => $record->grsRdtvItems()->exists()),

                            TextEntry::make('no_docs')
                                ->hiddenLabel()
                                ->placeholder('Belum ada dokumen GRS/RDTV yang ditautkan ke DO ini.')
                                ->visible(fn ($record) => ! $record->grsRdtvItems()->exists()),
                        ]),

                    // 📦 TABEL DETAIL MATERIAL (LENGKAP)
                    Section::make('Daftar Material Diterima')
                        ->icon('heroicon-o-cube')
                        ->schema([
                            RepeatableEntry::make('deliveryOrderReceiptDetails')
                                ->hiddenLabel()
                                ->schema([
                                    // Baris 1: Informasi Utama Material
                                    Grid::make(4)->schema([
                                        TextEntry::make('material_code')
                                            ->label('Kode Material')
                                            ->placeholder('None')
                                            ->weight(FontWeight::SemiBold)
                                            ->color('gray'),

                                        TextEntry::make('description')
                                            ->label('Deskripsi')
                                            ->columnSpan(2),

                                        TextEntry::make('quantity')
                                            ->label('Qty Aktual')
                                            ->weight(FontWeight::Bold)
                                            ->color('success')
                                            ->suffix(fn ($record) => " {$record->uoi}")
                                            ->formatStateUsing(fn ($state) => rtrim(rtrim(number_format($state, 3, ',', '.'), '0'), ',')),
                                    ]),

                                    // Baris 2: Lokasi & Status Toleransi
                                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                                        TextEntry::make('locationReceiving.name')
                                            ->label('Lokasi Penyimpanan')
                                            ->icon('heroicon-m-map-pin')
                                            ->badge()
                                            ->color('info')
                                            ->placeholder('Belum diatur'),

                                        TextEntry::make('warehouseDestination.name')
                                            ->label('Tujuan Gudang')
                                            ->icon('heroicon-m-building-storefront')
                                            ->badge()
                                            ->color('primary')
                                            ->placeholder('-'),

                                        TextEntry::make('is_different_location')
                                            ->label('Beda Lokasi?')
                                            ->badge()
                                            ->color(fn ($state) => $state ? 'warning' : 'gray')
                                            ->formatStateUsing(fn ($state) => $state ? 'Ya' : 'Tidak'),

                                        TextEntry::make('is_qty_tolerance')
                                            ->label('Status Toleransi')
                                            ->badge()
                                            ->color(fn ($state) => $state ? 'danger' : 'success')
                                            ->icon(fn ($state) => $state ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle')
                                            ->formatStateUsing(function ($state, $record) {
                                                // 1. Jika False (Normal), tampilkan teks biasa
                                                if (! $state) {
                                                    return 'Normal';
                                                }

                                                // 2. Jika True (Toleransi), hitung jumlah kelebihannya
                                                $poId = $record->purchase_order_issued_id;
                                                $itemNo = $record->item_no;

                                                if ($poId && $itemNo) {
                                                    // Ambil target Qty dari PO
                                                    $poItem = PurchaseOrderIssued::find($poId);
                                                    $qtyPo = $poItem ? (float) $poItem->qty_po : 0;

                                                    // Hitung total Qty yang sudah masuk ke database untuk item ini
                                                    $totalReceived = DeliveryOrderReceiptDetail::where('purchase_order_issued_id', $poId)
                                                        ->where('item_no', $itemNo)
                                                        ->sum('quantity');

                                                    // Kalkulasi selisih (kelebihan)
                                                    $lebihan = $totalReceived - $qtyPo;

                                                    // Jika benar-benar berlebih, tampilkan angkanya
                                                    if ($lebihan > 0) {
                                                        // Format angka agar rapi (misal: +1.500 EA)
                                                        $fmtLebihan = rtrim(rtrim(number_format($lebihan, 3, ',', '.'), '0'), ',');

                                                        return "Toleransi (+{$fmtLebihan} {$record->uoi})";
                                                    }
                                                }

                                                return 'Toleransi Aktif';
                                            }),
                                    ]),

                                    // Baris 3: Data Teknis Tambahan (SAP / Master Data)
                                    Grid::make(5)->schema([
                                        TextEntry::make('item_no')
                                            ->label('Item No.')
                                            ->size(TextSize::Small)
                                            ->color('gray'),

                                        TextEntry::make('material_type')
                                            ->label('Mat. Type')
                                            ->size(TextSize::Small)
                                            ->color('gray'),

                                        TextEntry::make('mrp_type')
                                            ->label('MRP Type')
                                            ->size(TextSize::Small)
                                            ->color('gray'),

                                        TextEntry::make('aac')
                                            ->label('AAC')
                                            ->size(TextSize::Small)
                                            ->color('gray'),

                                        TextEntry::make('abc_indicator')
                                            ->label('ABC Ind.')
                                            ->size(TextSize::Small)
                                            ->color('gray'),
                                    ])
                                        ->extraAttributes(['style' => 'border-top: 1px dashed #e5e7eb; padding-top: 12px; margin-top: 12px;']), // Garis pemisah halus

                                    // Baris 4: Informasi Finansial & Pengaju
                                    Grid::make(3)->schema([
                                        TextEntry::make('requisitioner')
                                            ->label('Requisitioner')
                                            ->icon('heroicon-m-user-circle')
                                            ->size(TextSize::Small)
                                            ->color('gray'),

                                        // Menarik Net Price dari hasil konversi Local Currency (IDR)
                                        TextEntry::make('net_price_lc')
                                            ->label('Net Price (IDR)')
                                            ->size(TextSize::Small)
                                            ->color('warning') // Diberi warna berbeda agar menonjol
                                            ->money('IDR', locale: 'id')
                                            ->getStateUsing(function ($record) {
                                                $po = $record->purchaseOrderIssued;
                                                if ($po && $po->qty_po > 0) {
                                                    return (float) $po->total_amount_in_lc / (float) $po->qty_po;
                                                }

                                                return $po ? $po->net_price : 0;
                                            })
                                            ->placeholder('Harga tidak tersedia'),

                                        TextEntry::make('total_amount_snapshot')
                                            ->label('Estimasi Total Harga')
                                            ->size(TextSize::Small)
                                            ->color('gray')
                                            ->money('IDR', locale: 'id'),
                                    ]),
                                ])
                                ->columns(1), // Memastikan setiap kelompok material (card) turun ke baris baru
                        ]),
                ]),

                Group::make([
                    Section::make('Riwayat Pengambilan Barang (MIR)')
                        ->icon('heroicon-o-arrow-right-on-rectangle')
                        ->schema([
                            TextEntry::make('riwayat_pengambilan')
                                ->hiddenLabel()
                                ->html()
                                ->getStateUsing(function ($record) {
                                    $details = $record->deliveryOrderReceiptDetails()->with('materialIssueDetails.materialIssue')->get();
                                    $mirs = [];

                                    // 1. MIR Digital
                                    foreach ($details as $d) {
                                        foreach ($d->materialIssueDetails as $mid) {
                                            $mirs[] = [
                                                'jenis' => 'digital',
                                                'mir_number' => $mid->materialIssue->mir_number,
                                                'tanggal' => $mid->materialIssue->tanggal,
                                                'peminta' => $mid->materialIssue->diminta_oleh,
                                                'item' => $d->description,
                                                'qty' => rtrim(rtrim(number_format((float) $mid->diserahkan, 4, ',', '.'), '0'), ',').' '.$d->uoi,
                                                'stage' => $mid->stage_when_issued ?? 'Default',
                                            ];
                                        }
                                    }

                                    // 2. MIR Manual
                                    $manualMirs = MaterialIssue::where('delivery_order_receipt_id', $record->id)
                                        ->where('jenis_mir', 'manual')
                                        ->get();

                                    foreach ($manualMirs as $manual) {
                                        $dokumenLink = '';
                                        if ($manual->image_path) {
                                            $url = Storage::url($manual->image_path);
                                            $dokumenLink = '<a href="'.$url.'" target="_blank" class="text-primary-600 hover:underline">Lihat Bukti Fisik</a>';
                                        } else {
                                            $dokumenLink = '<span class="text-gray-400">Tanpa Bukti</span>';
                                        }

                                        $mirs[] = [
                                            'jenis' => 'manual',
                                            'mir_number' => '<span class="text-warning-600 font-bold">MIR Manual</span>',
                                            'tanggal' => $manual->tanggal ?? $manual->created_at,
                                            'peminta' => $manual->diminta_oleh ?? '-',
                                            'item' => $dokumenLink,
                                            'qty' => '-',
                                            'stage' => '-',
                                        ];
                                    }

                                    if (empty($mirs)) {
                                        return '<p class="text-sm text-gray-500 dark:text-gray-400">Belum ada barang yang diambil.</p>';
                                    }

                                    // Urutkan riwayat berdasarkan tanggal terbaru
                                    usort($mirs, function ($a, $b) {
                                        return Carbon::parse($b['tanggal']) <=> Carbon::parse($a['tanggal']);
                                    });

                                    $html = '<div class="relative overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10"><table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-white/5 dark:text-gray-300">
                                            <tr>
                                                <th class="px-4 py-3">No. MIR</th>
                                                <th class="px-4 py-3">Tanggal</th>
                                                <th class="px-4 py-3">Peminta</th>
                                                <th class="px-4 py-3">Item / Dokumen</th>
                                                <th class="px-4 py-3">Qty Diambil</th>
                                                <th class="px-4 py-3">Stage Saat Diambil</th>
                                            </tr>
                                        </thead>
                                        <tbody>';
                                    foreach ($mirs as $m) {
                                        $stageHtml = $m['jenis'] === 'manual' ? '-' : '<span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded-md dark:bg-blue-900/30 dark:text-blue-300">'.$m['stage'].'</span>';
                                        $qtyHtml = $m['jenis'] === 'manual' ? '-' : '<span class="text-success-600 dark:text-success-400 font-bold">'.$m['qty'].'</span>';

                                        $html .= '<tr class="bg-white border-b dark:bg-transparent dark:border-white/5">
                                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap dark:text-white">'.$m['mir_number'].'</td>
                                            <td class="px-4 py-3">'.Carbon::parse($m['tanggal'])->format('d M Y').'</td>
                                            <td class="px-4 py-3">'.$m['peminta'].'</td>
                                            <td class="px-4 py-3">'.$m['item'].'</td>
                                            <td class="px-4 py-3">'.$qtyHtml.'</td>
                                            <td class="px-4 py-3">'.$stageHtml.'</td>
                                        </tr>';
                                    }
                                    $html .= '</tbody></table></div>';

                                    return $html;
                                }),
                        ]),

                    Section::make('Status Progress')
                        ->icon('heroicon-o-chart-bar')
                        ->schema([
                            Grid::make(3)
                                ->schema([
                                    TextEntry::make('status')
                                        ->badge()
                                        ->color(fn (string $state): string => match ($state) {
                                            'Pending' => 'warning',
                                            'Diterima' => 'success',
                                            default => 'primary',
                                        }),

                                    TextEntry::make('delay_reason')
                                        ->label(fn ($record) => $record->status === 'Pending' ? 'Alasan Pending' : 'Riwayat Pending (Alasan)')
                                        ->icon('heroicon-m-exclamation-triangle')
                                        ->color(fn ($record) => $record->status === 'Pending' ? 'danger' : 'gray')
                                        ->weight(FontWeight::Bold)
                                        ->visible(fn ($record) => ! empty($record->delay_reason)),

                                    TextEntry::make('pending_date')
                                        ->label('Tanggal Mulai Pending')
                                        ->dateTime('d M Y')
                                        ->color('gray')
                                        ->icon('heroicon-m-calendar')
                                        ->visible(fn ($record) => ! empty($record->pending_date)),

                                    TextEntry::make('pending_resolved_date')
                                        ->label('Tanggal Selesai Pending')
                                        ->dateTime('d M Y')
                                        ->color('success')
                                        ->icon('heroicon-m-check-circle')
                                        ->visible(fn ($record) => ! empty($record->pending_resolved_date)),

                                    TextEntry::make('delay_notes')
                                        ->label('Catatan Pending')
                                        ->color('gray')
                                        ->visible(fn ($record) => ! empty($record->delay_notes)),

                                    TextEntry::make('stage')
                                        ->label(function ($record) {
                                            // Ubah label secara dinamis berdasarkan isi kolom stage
                                            if (str_contains(strtoupper($record->stage ?? ''), 'DOF')) {
                                                return 'Sumber Dokumen';
                                            } elseif (str_contains(strtoupper($record->stage ?? ''), 'TERMIN')) {
                                                return 'Termin Penerimaan';
                                            }

                                            return 'Tahapan Penerimaan';
                                        })
                                        ->badge()
                                        ->color(function ($record) {
                                            // Ubah warna secara dinamis
                                            if (str_contains(strtoupper($record->stage ?? ''), 'DOF')) {
                                                return 'info'; // Biru untuk DOF
                                            } elseif (str_contains(strtoupper($record->stage ?? ''), 'TERMIN')) {
                                                return 'warning'; // Kuning/Oranye untuk Termin
                                            }

                                            return 'success'; // Hijau untuk Default
                                        })
                                        ->icon(function ($record) {
                                            // Ubah ikon secara dinamis
                                            if (str_contains(strtoupper($record->stage ?? ''), 'DOF')) {
                                                return 'heroicon-m-document-duplicate';
                                            } elseif (str_contains(strtoupper($record->stage ?? ''), 'TERMIN')) {
                                                return 'heroicon-m-chart-pie';
                                            }

                                            return 'heroicon-m-tag';
                                        })
                                        ->formatStateUsing(function ($state, $record) {
                                            // Jika tidak ada isi (null atau kosong), ini pasti mode Default tanpa tahapan
                                            if (empty($state)) {
                                                return 'Tidak Ada Tahapan (Default)';
                                            }

                                            $upperState = strtoupper($state);

                                            // Jika mode SURAT DOF
                                            if (str_contains($upperState, 'DOF')) {
                                                return 'Dari Surat DOF ('.$state.')';
                                            }

                                            // Jika mode TERMIN
                                            if (str_contains($upperState, 'TERMIN')) {
                                                // Ambil persentase dari kolom termin_percentage jika ada,
                                                // atau hitung persentase jika tidak ada kolom tersebut
                                                $percentage = $record->termin_percentage ?? null;

                                                if ($percentage) {
                                                    return "{$state}: {$percentage}%";
                                                } else {
                                                    return "{$state}"; // Fallback jika tidak ada data persentase
                                                }
                                            }

                                            // Jika mode Default TAPI ada isi tahapannya (Misal: "Tahap 1")
                                            return $state;
                                        })
                                        // Placeholder digunakan ketika formatStateUsing mengembalikan string kosong
                                        // (namun logika di atas sudah menangani empty state, ini hanya lapisan keamanan ganda)
                                        ->placeholder('Tidak Ada Tahapan')
                                        ->hidden(fn ($record) => $record?->receipt_mode === 'Termin'),

                                    TextEntry::make('post_103')
                                        ->label('Status Post 103 (SAP)')
                                        ->placeholder('Belum Post 103')
                                        ->formatStateUsing(fn ($state) => $state ? 'Sudah di-Post' : 'Belum Post')
                                        ->icon(fn ($state) => $state ? 'heroicon-m-check-circle' : 'heroicon-m-clock')
                                        ->color(fn ($state) => $state ? 'success' : 'gray')
                                        ->weight(fn ($state) => $state ? FontWeight::Bold : FontWeight::Normal)
                                        ->hidden(fn ($record) => $record?->receipt_mode === 'Termin'),

                                    TextEntry::make('post_103_date')
                                        ->label('Waktu Post 103')
                                        ->getStateUsing(fn ($record) => $record?->post_103)
                                        ->dateTime('l, d F Y')
                                        ->visible(fn ($record) => $record?->post_103 !== null && $record?->receipt_mode !== 'Termin')
                                        ->color('gray'),

                                    TextEntry::make('qr_103_code')
                                        ->label('Kode 103')
                                        ->icon('heroicon-m-qr-code')
                                        ->copyable()
                                        ->weight(FontWeight::Bold)
                                        ->color('info')
                                        ->visible(fn ($record) => ! empty($record?->qr_103_code) && $record?->receipt_mode !== 'Termin'),
                                ]),
                        ]),

                    Section::make('Timeline & Riwayat Pemeriksaan')
                        ->icon('heroicon-o-clock')
                        ->schema([
                            TextEntry::make('timeline_view')
                                ->hiddenLabel()
                                ->columnSpanFull()
                                ->html()
                                ->getStateUsing(function ($record) {
                                    $events = [];

                                    if ($record->physical_received_date) {
                                        $events[] = [
                                            'date' => Carbon::parse($record->physical_received_date),
                                            'title' => 'Kedatangan Fisik Barang',
                                            'desc' => 'Tiba di Gudang/Lokasi Penerimaan',
                                            'color' => 'bg-green-500',
                                        ];
                                    } elseif ($record->received_date) {
                                        $events[] = [
                                            'date' => Carbon::parse($record->received_date),
                                            'title' => 'Kedatangan Barang (Sistem)',
                                            'desc' => 'Dicatat di sistem',
                                            'color' => 'bg-green-500',
                                        ];
                                    }

                                    foreach ($record->qcHistories as $qc) {
                                        $events[] = [
                                            'date' => Carbon::parse($qc->created_at),
                                            'title' => $qc->status === 'Kirim' ? 'Dikirim ke ISTEK / QC' : ($qc->status === 'Kembali' ? 'Kembali dari ISTEK / QC' : 'Status QC: '.$qc->status),
                                            'desc' => 'Oleh: '.($qc->createdBy->name ?? 'Sistem'),
                                            'color' => $qc->status === 'Kirim' ? 'bg-blue-500' : 'bg-purple-500',
                                        ];
                                    }

                                    foreach ($record->grsRdtvItems as $item) {
                                        if ($item->grsRdtv && $item->grsRdtv->transaction_date) {
                                            $category = $item->grsRdtv->category;
                                            $author = $item->grsRdtv->createdBy->name ?? 'Sistem';
                                            $reasonText = ! empty($item->reason) ? $item->reason : ($record->delay_reason === $category ? $record->delay_notes : null);

                                            if (! empty($reasonText)) {
                                                $desc = "Alasan: {$category} - {$reasonText} (Oleh: {$author})";
                                            } else {
                                                $desc = "Oleh: {$author}";
                                            }

                                            $events[] = [
                                                'date' => Carbon::parse($item->grsRdtv->transaction_date)->endOfDay(),
                                                'title' => 'Dokumen '.$category.' Terbit',
                                                'desc' => $desc,
                                                'color' => 'bg-orange-500',
                                            ];
                                        }
                                    }

                                    if ($record->receipt_mode === 'Termin') {
                                        foreach ($record->termins as $termin) {
                                            if ($termin->post_103) {
                                                $events[] = [
                                                    'date' => Carbon::parse($termin->post_103),
                                                    'title' => 'Post 103 (SAP) - '.$termin->stage,
                                                    'desc' => $termin->qr_103_code ? 'Kode: '.$termin->qr_103_code : 'Telah di-post 103',
                                                    'color' => 'bg-indigo-500',
                                                ];
                                            }
                                        }
                                    } else {
                                        if ($record->post_103) {
                                            $events[] = [
                                                'date' => Carbon::parse($record->post_103),
                                                'title' => 'Post 103 (SAP)',
                                                'desc' => $record->qr_103_code ? 'Kode: '.$record->qr_103_code : 'Telah di-post 103',
                                                'color' => 'bg-indigo-500',
                                            ];
                                        }
                                    }

                                    if ($record->delayLogs && $record->delayLogs->isNotEmpty()) {
                                        foreach ($record->delayLogs as $log) {
                                            if ($log->delay_reason === 'Penundaan Selesai (Clear)') {
                                                $events[] = [
                                                    'date' => Carbon::parse($log->created_at),
                                                    'title' => 'Pending Diselesaikan',
                                                    'desc' => 'Proses dilanjutkan'.($log->createdBy ? ' (Oleh: '.$log->createdBy->name.')' : ''),
                                                    'color' => 'bg-emerald-500',
                                                ];
                                            } elseif (in_array($log->delay_reason, ['RDTV', 'GRS'])) {
                                                $hasGrsRdtvEvent = collect($events)->contains(fn ($e) => str_starts_with($e['title'], 'Dokumen '.$log->delay_reason));

                                                if (! $hasGrsRdtvEvent) {
                                                    $desc = 'Alasan: '.$log->delay_reason;
                                                    if ($log->delay_notes) {
                                                        $desc .= ' - '.$log->delay_notes;
                                                    }
                                                    $desc .= ($log->createdBy ? ' (Oleh: '.$log->createdBy->name.')' : '');

                                                    $events[] = [
                                                        'date' => Carbon::parse($log->created_at),
                                                        'title' => 'Dokumen '.$log->delay_reason.' Terbit',
                                                        'desc' => $desc,
                                                        'color' => 'bg-orange-500',
                                                    ];
                                                }
                                            } else {
                                                $desc = 'Alasan: '.$log->delay_reason;
                                                if ($log->delay_notes) {
                                                    $desc .= ' - '.$log->delay_notes;
                                                }
                                                $desc .= ($log->createdBy ? ' (Oleh: '.$log->createdBy->name.')' : '');

                                                $events[] = [
                                                    'date' => Carbon::parse($log->created_at),
                                                    'title' => 'Status Pending',
                                                    'desc' => $desc,
                                                    'color' => 'bg-red-500',
                                                ];
                                            }
                                        }
                                    } else {
                                        // Legacy Fallback
                                        if ($record->pending_date || ! empty($record->delay_reason)) {
                                            $reason = ! empty($record->delay_reason) ? $record->delay_reason : 'Tidak diketahui';
                                            $descPending = 'Alasan: '.$reason;
                                            if ($record->delay_notes) {
                                                $descPending .= ' - '.$record->delay_notes;
                                            }

                                            $pendingDate = $record->pending_date ?? $record->pending_resolved_date ?? $record->updated_at;

                                            if (in_array($reason, ['RDTV', 'GRS'])) {
                                                $hasGrsRdtvEvent = collect($events)->contains(fn ($e) => str_starts_with($e['title'], 'Dokumen '.$reason));

                                                if (! $hasGrsRdtvEvent) {
                                                    $events[] = [
                                                        'date' => Carbon::parse($pendingDate),
                                                        'title' => 'Dokumen '.$reason.' Terbit',
                                                        'desc' => $descPending,
                                                        'color' => 'bg-orange-500',
                                                    ];
                                                }
                                            } else {
                                                $events[] = [
                                                    'date' => Carbon::parse($pendingDate),
                                                    'title' => 'Status Pending',
                                                    'desc' => $descPending,
                                                    'color' => 'bg-red-500',
                                                ];
                                            }
                                        }

                                        if ($record->pending_resolved_date) {
                                            $events[] = [
                                                'date' => Carbon::parse($record->pending_resolved_date),
                                                'title' => 'Pending Diselesaikan',
                                                'desc' => 'Proses dilanjutkan',
                                                'color' => 'bg-emerald-500',
                                            ];
                                        }
                                    }

                                    // Event Pengiriman ke Gudang (Warehouse Transmittal)
                                    $warehouseTransmittals = collect();
                                    $detailIds = $record->deliveryOrderReceiptDetails->pluck('id')->filter()->all();

                                    $wtiQuery = WarehouseTransmittalItem::query()
                                        ->with(['transmittal.destination', 'transmittal.createdBy', 'batchItem']);

                                    if (! empty($detailIds)) {
                                        $wtiQuery->where(function ($q) use ($detailIds, $record) {
                                            $q->whereIn('delivery_order_receipt_detail_id', $detailIds)
                                                ->orWhereHas('batchItem', function ($bQ) use ($record, $detailIds) {
                                                    $bQ->where('delivery_order_receipt_id', $record->id)
                                                        ->orWhereIn('delivery_order_receipt_detail_id', $detailIds);
                                                });
                                        });
                                    } else {
                                        $wtiQuery->whereHas('batchItem', function ($bQ) use ($record) {
                                            $bQ->where('delivery_order_receipt_id', $record->id);
                                        });
                                    }

                                    $transmittalItems = $wtiQuery->get();

                                    foreach ($transmittalItems as $wti) {
                                        $transmittal = $wti->transmittal;
                                        if (! $transmittal) {
                                            continue;
                                        }

                                        $tId = $transmittal->id;
                                        if (! $warehouseTransmittals->has($tId)) {
                                            $eventDate = $wti->created_at ?? ($transmittal->tanggal ? Carbon::parse($transmittal->tanggal) : $transmittal->created_at);
                                            $warehouseTransmittals->put($tId, [
                                                'transmittal' => $transmittal,
                                                'date' => Carbon::parse($eventDate),
                                                'items_count' => 0,
                                                'mat_docs' => collect(),
                                            ]);
                                        }

                                        $entry = $warehouseTransmittals->get($tId);
                                        $entry['items_count']++;
                                        if ($wti->batchItem?->mat_doc_105) {
                                            $entry['mat_docs']->push($wti->batchItem->mat_doc_105);
                                        }
                                        $warehouseTransmittals->put($tId, $entry);
                                    }

                                    // Fallback: periksa WarehouseDeliveryBatchItem langsung
                                    $directBatchItems = WarehouseDeliveryBatchItem::where('delivery_order_receipt_id', $record->id)
                                        ->whereNotNull('warehouse_transmittal_id')
                                        ->with(['warehouseTransmittal.destination', 'warehouseTransmittal.createdBy'])
                                        ->get();

                                    foreach ($directBatchItems as $bi) {
                                        $transmittal = $bi->warehouseTransmittal;
                                        if (! $transmittal) {
                                            continue;
                                        }

                                        $tId = $transmittal->id;
                                        if (! $warehouseTransmittals->has($tId)) {
                                            $eventDate = $bi->updated_at ?? ($transmittal->tanggal ? Carbon::parse($transmittal->tanggal) : $transmittal->created_at);
                                            $warehouseTransmittals->put($tId, [
                                                'transmittal' => $transmittal,
                                                'date' => Carbon::parse($eventDate),
                                                'items_count' => 1,
                                                'mat_docs' => collect($bi->mat_doc_105 ? [$bi->mat_doc_105] : []),
                                            ]);
                                        }
                                    }

                                    foreach ($warehouseTransmittals as $wtData) {
                                        $transmittal = $wtData['transmittal'];
                                        $destName = $transmittal->destination?->name ?? 'Gudang Tujuan';
                                        $creator = $transmittal->createdBy?->name ?? 'Sistem';

                                        $title = 'Dikirim Ke Gudang';
                                        $desc = $destName.' - Oleh: '.$creator;

                                        $events[] = [
                                            'date' => $wtData['date'],
                                            'title' => $title,
                                            'desc' => $desc,
                                            'color' => 'bg-teal-500',
                                        ];
                                    }

                                    usort($events, fn ($a, $b) => $a['date'] <=> $b['date']);

                                    if (empty($events)) {
                                        return '<span class="text-gray-500 italic">Belum ada riwayat timeline.</span>';
                                    }

                                    $html = '<div class="p-4 bg-gray-50 dark:bg-white/5 rounded-xl border border-gray-200 dark:border-white/10 mb-6">';
                                    $html .= '<ol class="relative border-l-2 border-gray-200 dark:border-gray-700 ml-3 mt-2">';
                                    foreach ($events as $index => $event) {
                                        $isLast = $index === count($events) - 1;
                                        $mbClass = $isLast ? '' : 'mb-6';

                                        $dateStr = $event['date']->format('d M Y');
                                        $title = $event['title'];
                                        $desc = $event['desc'] ?? '';
                                        $color = $event['color'] ?? 'bg-gray-400';

                                        $html .= '<li class="'.$mbClass.' ml-6">';
                                        $html .= '<div class="absolute w-4 h-4 '.$color.' rounded-full -left-[9px] border-2 border-white dark:border-gray-900 mt-1.5 shadow"></div>';
                                        $html .= '<time class="mb-1 text-xs font-normal leading-none text-gray-500 dark:text-gray-400">'.$dateStr.'</time>';
                                        $html .= '<h3 class="text-sm font-semibold text-gray-900 dark:text-white">'.$title.'</h3>';
                                        if ($desc) {
                                            $html .= '<p class="text-xs font-normal text-gray-500 dark:text-gray-400 mt-1">'.$desc.'</p>';
                                        }
                                        $html .= '</li>';
                                    }
                                    $html .= '</ol></div>';

                                    return $html;
                                }),

                            Grid::make(['default' => 2, 'sm' => 2, 'lg' => 4])
                                ->schema([
                                    TextEntry::make('dikirim_ke_istek')
                                        ->label('Dikirim ke ISTEK')
                                        ->getStateUsing(fn ($record) => $record->qcHistories()->where('status', 'Kirim')->latest()->first()?->created_at)
                                        ->dateTime('d F Y')
                                        ->placeholder('Belum Dikirim')
                                        ->icon('heroicon-m-paper-airplane')
                                        ->color(fn ($state) => $state ? 'info' : 'gray'),

                                    TextEntry::make('kembali_dari_istek')
                                        ->label('Kembali dari ISTEK')
                                        ->getStateUsing(fn ($record) => $record->qcHistories()->where('status', 'Kembali')->latest()->first()?->created_at)
                                        ->dateTime('d F Y')
                                        ->placeholder('Belum Kembali')
                                        ->icon('heroicon-m-arrow-uturn-left')
                                        ->color(fn ($state) => $state ? 'success' : 'gray'),

                                    TextEntry::make('grs_rdtv_date')
                                        ->label('Tanggal GRS / RDTV')
                                        ->getStateUsing(fn ($record) => $record->grsRdtvItems()->latest()->first()?->grsRdtv?->transaction_date)
                                        ->date('d F Y')
                                        ->placeholder('Belum Diproses')
                                        ->icon('heroicon-m-document-check')
                                        ->color(fn ($state) => $state ? 'primary' : 'gray'),

                                    TextEntry::make('dikirim_ke_gudang')
                                        ->label('Dikirim ke Gudang')
                                        ->getStateUsing(function ($record) {
                                            $detailIds = $record->deliveryOrderReceiptDetails->pluck('id')->filter()->all();
                                            $wti = WarehouseTransmittalItem::whereIn('delivery_order_receipt_detail_id', $detailIds)
                                                ->with(['transmittal.destination'])
                                                ->latest('id')
                                                ->first();

                                            if ($wti && $wti->transmittal) {
                                                $dest = $wti->transmittal->destination?->name;
                                                $tgl = $wti->created_at ? Carbon::parse($wti->created_at)->format('d F Y') : ($wti->transmittal->tanggal ? Carbon::parse($wti->transmittal->tanggal)->format('d F Y') : null);

                                                return $dest ? "{$tgl} ({$dest})" : $tgl;
                                            }

                                            $bi = WarehouseDeliveryBatchItem::where('delivery_order_receipt_id', $record->id)
                                                ->whereNotNull('warehouse_transmittal_id')
                                                ->with(['warehouseTransmittal.destination'])
                                                ->latest('id')
                                                ->first();

                                            if ($bi && $bi->warehouseTransmittal) {
                                                $dest = $bi->warehouseTransmittal->destination?->name;
                                                $tgl = $bi->updated_at ? Carbon::parse($bi->updated_at)->format('d F Y') : ($bi->warehouseTransmittal->tanggal ? Carbon::parse($bi->warehouseTransmittal->tanggal)->format('d F Y') : null);

                                                return $dest ? "{$tgl} ({$dest})" : $tgl;
                                            }

                                            return null;
                                        })
                                        ->placeholder('Belum Dikirim')
                                        ->icon('heroicon-m-truck')
                                        ->color(fn ($state) => $state ? 'success' : 'gray'),

                                    TextEntry::make('vendor_wait_time')
                                        ->label('Total Waktu Tunggu Vendor')
                                        ->getStateUsing(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);

                                            return $details ? $details['totalVendorDays'].' Hari' : null;
                                        })
                                        ->visible(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);

                                            return $details && $details['totalVendorDays'] > 0;
                                        })
                                        ->badge()
                                        ->color('warning')
                                        ->icon('heroicon-m-pause-circle'),

                                    TextEntry::make('qc_wait_time')
                                        ->label('Total Waktu QC / ISTEK')
                                        ->getStateUsing(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);

                                            return $details ? $details['totalQcDays'].' Hari' : null;
                                        })
                                        ->visible(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);

                                            return $details && $details['totalQcDays'] > 0;
                                        })
                                        ->badge()
                                        ->color('info')
                                        ->icon('heroicon-m-beaker'),

                                    TextEntry::make('lead_time')
                                        ->label('Lead Time GRS / RDTV')
                                        ->getStateUsing(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);
                                            if (! $details) {
                                                return 'Belum GRS / RDTV';
                                            }

                                            return $details['initialLeadTime'].' Hari';
                                        })
                                        ->badge()
                                        ->color(fn ($state) => ($state === 'Belum GRS / RDTV') ? 'gray' : ((int) $state > 3 ? 'danger' : 'success'))
                                        ->icon('heroicon-m-check-badge'),

                                    TextEntry::make('lead_time_resubmission')
                                        ->label('Lead Time GRS / RDTV (Pengajuan Ulang)')
                                        ->getStateUsing(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);

                                            return $details ? $details['resubmissionLeadTime'].' Hari' : null;
                                        })
                                        ->visible(function ($record) {
                                            $details = self::calculateLeadTimeDetails($record);

                                            return $details && $details['hasRdtv'];
                                        })
                                        ->badge()
                                        ->color(fn ($state) => ((int) $state > 3 ? 'danger' : 'success'))
                                        ->icon('heroicon-m-arrow-path'),
                                ]),
                        ])
                        ->collapsible(),

                    Section::make('Informasi Petugas')
                        ->icon('heroicon-o-users')
                        ->schema([
                            TextEntry::make('receivedBy.name')
                                ->label('Diterima Oleh')
                                ->html()
                                ->formatStateUsing(fn ($state, $record): string => UserBadgeRenderer::render($record?->receivedBy)),

                            TextEntry::make('createdBy.name')
                                ->label('Dibuat Oleh')
                                ->html()
                                ->formatStateUsing(fn ($state, $record): string => UserBadgeRenderer::render($record?->createdBy, 'Tidak diketahui')),

                            TextEntry::make('created_at')
                                ->label('Dibuat Pada')
                                ->dateTime('d M Y H:i')
                                ->color('gray'),

                            TextEntry::make('updated_at')
                                ->label('Terakhir Diubah')
                                ->since()
                                ->color('gray'),
                        ])->columns(2),

                    Section::make('Ringkasan Dokumen')
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->schema([
                            Grid::make(2)->schema([

                                // 1. Total Item Unik
                                TextEntry::make('total_item_summary')
                                    ->label('Total Item')
                                    ->weight(FontWeight::Bold)
                                    ->color('primary')
                                    ->getStateUsing(function ($record) {
                                        $total = $record->deliveryOrderReceiptDetails->count();

                                        return "{$total} Item";
                                    }),

                                // 2. Agregasi AAC (Menghitung jumlah tiap kategori AAC)
                                TextEntry::make('aac_summary')
                                    ->label('Account Assignment')
                                    ->html() // Izinkan HTML agar bisa diformat rapi ke bawah
                                    ->getStateUsing(function ($record) {
                                        $details = $record->deliveryOrderReceiptDetails;
                                        if ($details->isEmpty()) {
                                            return '-';
                                        }

                                        // Kumpulkan, Grouping, dan Hitung jumlahnya
                                        $aacCounts = $details->groupBy('aac')
                                            ->map(fn ($group) => $group->count())
                                            ->sortDesc(); // Urutkan dari yang terbanyak

                                        // Format menjadi list HTML
                                        $output = [];
                                        foreach ($aacCounts as $aac => $count) {
                                            $label = $aac ?: 'Tidak Ada'; // Jaga-jaga jika ada AAC yang kosong
                                            $output[] = "<span class='text-sm text-gray-400'>{$label}: {$count}</span>";
                                        }

                                        return implode('<br>', $output);
                                    }),

                                // 3. Agregasi ABC Indicator
                                TextEntry::make('abc_summary')
                                    ->label('ABC Indicator')
                                    ->html()
                                    ->getStateUsing(function ($record) {
                                        $details = $record->deliveryOrderReceiptDetails;
                                        if ($details->isEmpty()) {
                                            return '-';
                                        }

                                        $abcCounts = $details->groupBy('abc_indicator')
                                            ->map(fn ($group) => $group->count())
                                            ->sortDesc();

                                        $output = [];
                                        foreach ($abcCounts as $abc => $count) {
                                            // Jika nilainya null atau string kosong, lewati (jangan dimasukkan)
                                            if (empty($abc)) {
                                                continue;
                                            }

                                            $output[] = "<span class='text-sm text-gray-400'>{$abc}: {$count}</span>";
                                        }

                                        // Jika setelah difilter ternyata tidak ada data sama sekali, tampilkan strip
                                        if (empty($output)) {
                                            return "<span class='text-sm text-gray-400'>Tidak ada data</span>";
                                        }

                                        return implode('<br>', $output);
                                    }),

                                // 5. Agregasi Nilai per MRP Type (Sum Amount)
                                TextEntry::make('mrp_type_summary')
                                    ->label('Nilai per MRP Type')
                                    ->html()
                                    ->getStateUsing(function ($record) {
                                        $details = $record->deliveryOrderReceiptDetails;

                                        if ($details->isEmpty()) {
                                            // Gunakan text-gray-500 untuk light mode, dark:text-gray-400 untuk dark mode
                                            return "<span class='text-sm text-gray-500 dark:text-gray-400'>-</span>";
                                        }

                                        // Mengelompokkan berdasarkan mrp_type lalu MENJUMLAHKAN total_amount_snapshot
                                        $mrpSums = $details->groupBy('mrp_type')
                                            ->map(fn ($group) => $group->sum('total_amount_snapshot'))
                                            ->sortDesc(); // Urutkan dari nilai Rupiah terbesar

                                        $output = [];
                                        foreach ($mrpSums as $mrp => $total) {
                                            // Lewati jika MRP Type kosong
                                            if (empty($mrp)) {
                                                continue;
                                            }

                                            // Format angka menjadi Rupiah (misal: Rp 1.500.000)
                                            $fmtTotal = 'Rp '.number_format($total, 2, ',', '.');

                                            // Set warna teks standar menjadi abu-abu adaptif, dan warna Rupiah persis mengikuti ->color('success') Filament
                                            $output[] = "<span class='text-sm text-gray-500 dark:text-gray-400'>{$mrp}: <strong class='text-success-600 dark:text-success-400'>{$fmtTotal}</strong></span>";
                                        }

                                        // Jika setelah difilter kosong
                                        if (empty($output)) {
                                            return "<span class='text-sm text-gray-500 dark:text-gray-400'>-</span>";
                                        }

                                        return implode('<br>', $output);
                                    }),

                                // 4. Total Amount (Sum dari total_amount_snapshot)
                                TextEntry::make('total_amount_summary')
                                    ->label('Total Nilai Penerimaan')
                                    ->weight(FontWeight::ExtraBold)
                                    ->color('success') // Secara otomatis menggunakan text-success-600 dark:text-success-400
                                    ->money('IDR', locale: 'id')
                                    ->getStateUsing(function ($record) {
                                        return $record->deliveryOrderReceiptDetails->sum('total_amount_snapshot');
                                    }),

                                TextEntry::make('total_po_summary')
                                    ->label('Total Nilai Keseluruhan PO')
                                    ->weight(FontWeight::ExtraBold)
                                    ->color('info') // Gunakan warna berbeda (misal: biru/info) agar beda dengan nilai penerimaan
                                    ->money('IDR', locale: 'id') // Format otomatis Rupiah
                                    ->getStateUsing(function ($record) {
                                        $details = $record->deliveryOrderReceiptDetails;

                                        if ($details->isEmpty()) {
                                            return 0;
                                        }

                                        // 1. Ambil ID PO yang unik dari detail penerimaan ini
                                        // Menggunakan unique() karena satu DO bisa memuat beberapa item dari PO yang sama.
                                        // Kita hanya ingin menjumlahkan total PO-nya satu kali saja.
                                        $poIds = $details->pluck('purchase_order_issued_id')->unique()->filter();

                                        // 2. Jumlahkan field total_amount_in_lc dari tabel PurchaseOrderIssued
                                        $totalPoValue = PurchaseOrderIssued::whereIn('id', $poIds)
                                            ->sum('total_amount_in_lc');

                                        return (float) $totalPoValue;
                                    }),
                            ]),
                        ]),

                    Section::make('Referensi Monitoring')
                        ->icon(Heroicon::OutlinedKey)
                        ->schema([
                            TextEntry::make('npk_monitoring_id')
                                ->label('ID Monitoring NPK')
                                ->icon('heroicon-m-link')
                                ->placeholder('Tidak tertaut')
                                ->url(fn ($record) => $record->npk_monitoring_id ? url('/receiving/monitoring-npk/'.$record->npk_monitoring_id) : null, true)
                                ->color(fn ($state) => $state ? 'primary' : 'gray'),

                            TextEntry::make('chemical_monitoring_id')
                                ->label('ID Monitoring Chemical')
                                ->icon('heroicon-m-link')
                                ->placeholder('Tidak tertaut')
                                ->url(fn ($record) => $record->chemical_monitoring_id ? url('/receiving/monitoring-chemical/'.$record->chemical_monitoring_id) : null, true)
                                ->color(fn ($state) => $state ? 'primary' : 'gray'),
                        ])
                        ->columns(2)
                        ->collapsed(),
                ]),
            ]);
    }

    public static function calculateLeadTimeDetails($record)
    {
        $receivedDate = $record->received_date;
        $grsDate = $record->grsRdtvItems()->latest()->first()?->grsRdtv?->transaction_date;

        if (! $receivedDate || ! $grsDate) {
            return null;
        }

        $getWorkingDays = function ($start, $end) {
            if (! $start || ! $end) {
                return 0;
            }
            $s = Carbon::parse($start)->startOfDay();
            $e = Carbon::parse($end)->startOfDay();
            if ($e->lessThan($s)) {
                return 0;
            }

            $holidays = Cache::remember('national_holidays', 86400, function () {
                try {
                    $response = Http::timeout(5)->get('https://libur.deno.dev/api');
                    if ($response->successful()) {
                        return collect($response->json())
                            ->filter(fn ($h) => isset($h['is_national_holiday']) && $h['is_national_holiday'] === true)
                            ->pluck('date')
                            ->toArray();
                    }
                } catch (\Exception $e) {
                }

                return [];
            });

            $days = 0;
            $current = $s->copy()->addDay();
            while ($current->lessThanOrEqualTo($e)) {
                if (! $current->isWeekend() && ! in_array($current->format('Y-m-d'), $holidays)) {
                    $days++;
                }
                $current->addDay();
            }

            return $days;
        };

        $totalDays = $getWorkingDays($receivedDate, $grsDate);
        $events = [];

        if ($record->relationLoaded('qcHistories') || $record->qcHistories()->exists()) {
            foreach ($record->qcHistories as $qc) {
                if (in_array($qc->status, ['Kirim', 'Kembali'])) {
                    $events[] = [
                        'type' => $qc->status === 'Kirim' ? 'QC_START' : 'QC_END',
                        'date' => Carbon::parse($qc->created_at),
                    ];
                }
            }
        }

        if ($record->relationLoaded('grsRdtvItems') || $record->grsRdtvItems()->exists()) {
            foreach ($record->grsRdtvItems as $item) {
                if (in_array($item->status, ['RDTV', 'GRS'])) {
                    $tDate = $item->grsRdtv->transaction_date ?? $item->created_at;
                    $events[] = [
                        'type' => $item->status === 'RDTV' ? 'VENDOR_START' : 'GRS_END',
                        'date' => Carbon::parse($tDate),
                    ];
                }
            }
        }

        usort($events, fn ($a, $b) => $a['date']->timestamp <=> $b['date']->timestamp);

        $totalQcDays = 0;
        $totalQcDays = 0;
        $totalVendorDays = 0;
        $initialLeadTime = 0;
        $resubmissionLeadTime = 0;
        $hasRdtv = false;

        $inQc = false;
        $inVendor = false;
        $currentStart = Carbon::parse($receivedDate);

        foreach ($events as $event) {
            $eventDate = $event['date'];
            $days = $getWorkingDays($currentStart, $eventDate);

            if ($inQc) {
                $totalQcDays += $days;
            } elseif ($inVendor) {
                $totalVendorDays += $days;
            } else {
                if ($hasRdtv) {
                    $resubmissionLeadTime += $days;
                } else {
                    $initialLeadTime += $days;
                }
            }

            if ($event['type'] === 'QC_START') {
                $inQc = true;
                $inVendor = false;
            } elseif ($event['type'] === 'QC_END') {
                $inQc = false;
            } elseif ($event['type'] === 'VENDOR_START') {
                $inVendor = true;
                $inQc = false;
                $hasRdtv = true;
            } elseif ($event['type'] === 'GRS_END') {
                $inVendor = false;
                $inQc = false;
            }

            $currentStart = $eventDate;
        }

        $grsCarbon = Carbon::parse($grsDate);
        if ($currentStart->lessThan($grsCarbon)) {
            $days = $getWorkingDays($currentStart, $grsCarbon);
            if ($inQc) {
                $totalQcDays += $days;
            } elseif ($inVendor) {
                $totalVendorDays += $days;
            } else {
                if ($hasRdtv) {
                    $resubmissionLeadTime += $days;
                } else {
                    $initialLeadTime += $days;
                }
            }
        }

        $leadTime = $initialLeadTime + $resubmissionLeadTime;

        return [
            'totalDays' => $totalDays,
            'totalQcDays' => $totalQcDays,
            'totalVendorDays' => $totalVendorDays,
            'initialLeadTime' => $initialLeadTime,
            'resubmissionLeadTime' => $resubmissionLeadTime,
            'leadTime' => $leadTime,
            'hasRdtv' => $hasRdtv,
        ];
    }
}

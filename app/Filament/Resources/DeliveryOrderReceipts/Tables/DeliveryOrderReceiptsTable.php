<?php

namespace App\Filament\Resources\DeliveryOrderReceipts\Tables;

use App\Models\DeliveryOrderReceipt;
use App\Models\GrsRdtvItem;
use App\Models\LocationReceiving;
use App\Services\UserBadgeRenderer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class DeliveryOrderReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                if (Schema::hasTable('rdtv_compliances')) {
                    $query->with(['rdtvCompliances' => fn ($q) => $q->latest()]);
                }

                $query->with(['deliveryOrderReceiptDetails.purchaseOrderIssued']);

                return $query;
            })
            ->recordClasses(function (DeliveryOrderReceipt $record): ?string {
                if (! $record->relationLoaded('rdtvCompliances')) {
                    return null;
                }

                $hasPendingSoftcopy = $record->rdtvCompliances->contains(fn ($c) => $c->status === 'Menunggu Review');

                return $hasPendingSoftcopy
                    ? 'bg-amber-50/70 dark:bg-amber-950/25 border-l-4 border-l-amber-500'
                    : null;
            })
            ->defaultSort('created_at', 'desc')
            ->persistColumnsInSession()
            ->deferColumnManager(false)
            ->columns([
                // 📄 GRUP 1: INFORMASI DOKUMEN
                ColumnGroup::make('Informasi Dokumen', [
                    TextColumn::make('po_and_do')
                        ->label('Nomor PO & DO')
                        ->icon('heroicon-m-document-duplicate')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->first()?->purchaseOrderIssued?->purchase_order_no ?? 'TIDAK ADA PO')
                        ->description(function ($record) {
                            $doNumber = $record->delivery_order_no;
                            $js = 'event.stopPropagation(); event.preventDefault(); ';
                            $js .= "if(navigator.clipboard) { navigator.clipboard.writeText('{$doNumber}'); } else { let t = document.createElement('textarea'); t.value = '{$doNumber}'; document.body.appendChild(t); t.select(); document.execCommand('copy'); document.body.removeChild(t); } ";
                            $js .= "new FilamentNotification().title('Nomor DO disalin!').success().send();";

                            $doInfo = "<span onclick=\"{$js}\" class='text-gray-500 font-medium cursor-pointer hover:text-primary-600 hover:underline transition' title='Klik untuk menyalin DO'>DO: {$doNumber}</span>";

                            if ($record->relationLoaded('rdtvCompliances')) {
                                $pendingCompliance = $record->rdtvCompliances->firstWhere('status', 'Menunggu Review');
                                if ($pendingCompliance) {
                                    $docLabel = e($pendingCompliance->document_type ?: 'Sertifikat');
                                    $doInfo .= "<div class='mt-1.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300 border border-amber-300 dark:border-amber-500/40 text-[11px] font-bold leading-tight'>"
                                        ."<span class='inline-block w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse shrink-0'></span>"
                                        ."<span>Softcopy {$docLabel} Masuk &bull; Ajukan Ulang</span>"
                                        .'</div>';
                                }
                            }

                            return new HtmlString($doInfo);
                        })
                        ->searchable(query: function (Builder $query, string $search) {
                            $query->where('delivery_order_no', 'like', "%{$search}%")
                                ->orWhereHas('deliveryOrderReceiptDetails.purchaseOrderIssued', function ($q) use ($search) {
                                    $q->where('purchase_order_no', 'like', "%{$search}%")
                                        ->orWhere('requisitioner', 'like', "%{$search}%");
                                });
                        })
                        ->copyable()
                        ->copyMessage('Nomor PO disalin!')
                        ->sortable(),

                    TextColumn::make('document_code')
                        ->label('Kode Dokumen')
                        ->icon(Heroicon::QrCode)
                        ->iconColor('primary')
                        ->color('primary')
                        ->searchable()
                        ->copyable()
                        ->copyableState(fn ($record) => $record->document_code)
                        ->weight(FontWeight::SemiBold)
                        ->limit(10)
                        ->tooltip(fn ($record) => $record->document_code)
                        ->copyMessage('Kode dokumen disalin!')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('received_date')
                        ->label('Tanggal Terima')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->date('d F Y')
                        ->description(fn ($record) => Carbon::parse($record->received_date)->translatedFormat('l')) // Nama hari di bawahnya
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('source_type')
                        ->label('Tipe Sumber')
                        ->badge()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('receipt_mode')
                        ->label('Mode Kedatangan')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('dof_number')
                        ->label('No. DOF')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('dof_date')
                        ->label('Tgl DOF')
                        ->date('d M Y')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('monitoringNpk.id')
                        ->label('Monitoring NPK (ID)')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('monitoringChemical.id')
                        ->label('Monitoring Chemical (ID)')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('qr_103_code')
                        ->label('QR 103')
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),

                // 📦 GRUP 2: DETAIL PENERIMAAN
                ColumnGroup::make('Detail Penerimaan', [
                    TextColumn::make('deskripsi_item')
                        ->label('Material')
                        ->icon(Heroicon::Cube)
                        ->iconColor('gray')
                        ->getStateUsing(function ($record) {
                            $details = $record->deliveryOrderReceiptDetails;
                            if ($details->isEmpty()) {
                                return ['Tidak ada item'];
                            }

                            return $details->map(function ($detail) {
                                return $detail->description;
                            })->toArray();
                        })
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->listWithLineBreaks() // Menampilkan data array berbaris ke bawah
                        ->bulleted() // Menambahkan titik (bullet)
                        ->limitList(2) // Batasi tampilan awal misal 2 baris agar tabel tidak terlalu panjang
                        ->limit(15)
                        ->expandableLimitedList() // Bisa diklik "View more"
                        ->searchable(query: function (Builder $query, string $search) {
                            $query->whereHas('deliveryOrderReceiptDetails', function ($q) use ($search) {
                                $q->where('description', 'like', "%{$search}%");
                            });
                        })
                        ->tooltip(function ($record) {
                            $details = $record->deliveryOrderReceiptDetails;

                            $htmlList = '';
                            foreach ($details->pluck('description') as $index => $desc) {
                                $number = $index + 1;
                                $htmlList .= "{$number}. {$desc}<br>"; // Gunakan <br> sebagai enter HTML
                            }

                            return new HtmlString($htmlList);
                        }),

                    TextColumn::make('quantity_item')
                        ->label('Quantity')
                        ->iconColor('success')
                        ->getStateUsing(function ($record) {
                            $details = $record->deliveryOrderReceiptDetails;
                            if ($details->isEmpty()) {
                                return ['-'];
                            }

                            return $details->map(function ($detail) {
                                $qty = rtrim(rtrim(number_format($detail->quantity, 3, ',', '.'), '0'), ',');

                                return "{$qty} {$detail->uoi}";
                            })->toArray();
                        })
                        ->listWithLineBreaks() // Harus sama persis dengan kolom sebelahnya
                        ->limitList(2)
                        ->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->color('success') // Memberikan warna hijau pada teks quantity agar kontras
                        ->weight(FontWeight::SemiBold),

                    TextColumn::make('lokasi')
                        ->label('Lokasi')
                        ->icon('heroicon-m-map-pin')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->first()?->locationReceiving?->name ?? 'BELUM DITENTUKAN')
                        ->badge()
                        ->color('info'),

                    TextColumn::make('status_pengambilan')
                        ->label('Status Pengambilan')
                        ->icon('heroicon-m-arrow-right-on-rectangle')
                        ->getStateUsing(function ($record) {
                            $details = $record->deliveryOrderReceiptDetails;
                            if ($details->isEmpty()) {
                                return 'Belum Diambil';
                            }

                            $totalReceived = $details->sum('quantity');
                            $totalIssued = $details->sum(function ($d) {
                                return $d->materialIssueDetails->sum('diserahkan');
                            });

                            if ($totalIssued == 0) {
                                return 'Belum Diambil';
                            }
                            if ($totalIssued >= $totalReceived) {
                                return 'Full Diambil';
                            }

                            return 'Sebagian Diambil';
                        })
                        ->description(function ($record) {
                            $details = $record->deliveryOrderReceiptDetails;
                            if ($details->isEmpty()) {
                                return '';
                            }

                            $totalReceived = $details->sum('quantity');
                            $totalIssued = $details->sum(function ($d) {
                                return $d->materialIssueDetails->sum('diserahkan');
                            });

                            if ($totalReceived == 0) {
                                return '';
                            }
                            $percentage = round(($totalIssued / $totalReceived) * 100);

                            $fmtIssued = rtrim(rtrim(number_format($totalIssued, 3, ',', '.'), '0'), ',');
                            $fmtReceived = rtrim(rtrim(number_format($totalReceived, 3, ',', '.'), '0'), ',');

                            return "{$percentage}% ({$fmtIssued} dari {$fmtReceived})";
                        })
                        ->badge()
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->color(fn ($state) => match ($state) {
                            'Belum Diambil' => 'danger',
                            'Sebagian Diambil' => 'warning',
                            'Full Diambil' => 'success',
                            default => 'gray',
                        }),

                    // Dipindahkan ke sini dari Log Sistem
                    TextColumn::make('receivedBy.name')
                        ->label('Penerima')
                        ->html()
                        ->formatStateUsing(fn ($state, ?DeliveryOrderReceipt $record) => UserBadgeRenderer::render($record?->receivedBy))
                        ->searchable(query: fn (Builder $query, string $search): Builder => UserBadgeRenderer::searchQuery($query, 'receivedBy', $search))
                        ->sortable(),

                    TextColumn::make('requisitioner')
                        ->label('Requisitioner')
                        ->icon('heroicon-m-user-circle')
                        ->getStateUsing(function ($record): array {
                            $list = $record->deliveryOrderReceiptDetails
                                ->map(fn ($detail) => trim((string) ($detail->purchaseOrderIssued?->requisitioner ?? '')))
                                ->filter()
                                ->unique()
                                ->values()
                                ->all();

                            return $list !== [] ? $list : ['-'];
                        })
                        ->listWithLineBreaks()
                        ->limitList(2)
                        ->expandableLimitedList()
                        ->searchable(query: function (Builder $query, string $search): void {
                            $query->whereHas('deliveryOrderReceiptDetails.purchaseOrderIssued', function (Builder $q) use ($search): void {
                                $q->where('requisitioner', 'like', "%{$search}%");
                            });
                        })
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('item_no')
                        ->label('Item No')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('item_no')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('material_code')
                        ->label('Material Code')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('material_code')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('mrp_type')
                        ->label('MRP Type')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('mrp_type')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('material_type')
                        ->label('Material Type')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('material_type')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('aac')
                        ->label('AAC')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('aac')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('abc_indicator')
                        ->label('ABC Indicator')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('abc_indicator')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('requisitioner')
                        ->label('Requisitioner')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->pluck('requisitioner')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('total_amount_snapshot')
                        ->label('Total Amount')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->map(fn ($d) => number_format((float) $d->total_amount_snapshot, 0, ',', '.'))->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('warehouseDestination.name')
                        ->label('Tujuan Gudang')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->map(fn ($d) => $d->warehouseDestination?->name ?? '-')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('is_different_location')
                        ->label('Beda Lokasi?')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->map(fn ($d) => $d->is_different_location ? 'Ya' : 'Tidak')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('is_qty_tolerance')
                        ->label('Toleransi Qty?')
                        ->getStateUsing(fn ($record) => $record->deliveryOrderReceiptDetails->map(fn ($d) => $d->is_qty_tolerance ? 'Ya' : 'Tidak')->toArray())
                        ->listWithLineBreaks()->limitList(2)->expandableLimitedList()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),

                // ⚙️ GRUP 3: STATUS & TAHAPAN
                ColumnGroup::make('Status & Tahapan', [
                    TextColumn::make('stage')
                        ->label('Termin / Tahapan')
                        ->placeholder('Tidak Ada Tahapan')
                        ->badge()
                        ->default('')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->getStateUsing(function ($record) {
                            if ($record->receipt_mode === 'Termin') {
                                if ($record->termins->isEmpty()) {
                                    return ['Belum Ada Termin'];
                                }

                                return $record->termins->map(function ($termin) {
                                    $percentage = (float) $termin->percentage;

                                    return "{$termin->stage}: {$percentage}%";
                                })->toArray();
                            }

                            $state = $record->stage;
                            if (empty($state)) {
                                return ['Default'];
                            }
                            if (str_contains(strtoupper($state), 'DOF')) {
                                return ['Surat DOF'];
                            }

                            return [$state];
                        })
                        ->listWithLineBreaks()
                        ->color(function ($state) {
                            if ($state === 'Default') {
                                return 'success';
                            }
                            if ($state === 'Surat DOF') {
                                return 'info';
                            }
                            if (str_contains(strtoupper((string) $state), 'TERMIN')) {
                                return 'warning';
                            }
                            if ($state === 'Belum Ada Termin') {
                                return 'danger';
                            }

                            return 'gray';
                        })
                        ->icon(function ($state) {
                            if ($state === 'Default') {
                                return 'heroicon-m-check-circle';
                            }
                            if ($state === 'Surat DOF') {
                                return 'heroicon-m-document-duplicate';
                            }
                            if (str_contains(strtoupper((string) $state), 'TERMIN')) {
                                return 'heroicon-m-chart-pie';
                            }

                            return 'heroicon-m-tag';
                        })
                        ->searchable(query: function (Builder $query, string $search) {
                            $query->where('stage', 'like', "%{$search}%")
                                ->orWhereHas('termins', function ($q) use ($search) {
                                    $q->where('stage', 'like', "%{$search}%");
                                });
                        }),

                    TextColumn::make('post_103')
                        ->label('Status POST 103')
                        ->badge()
                        ->default(false) // Wajib ditambah agar null tetap dirender sebagai 'Belum Post'
                        ->getStateUsing(function ($record) {
                            if ($record->receipt_mode === 'Termin') {
                                if ($record->termins->isEmpty()) {
                                    return ['Belum Ada Termin'];
                                }

                                return $record->termins->map(function ($termin) {
                                    if ($termin->post_103) {
                                        $date = Carbon::parse($termin->post_103)->translatedFormat('d M Y');

                                        return "{$termin->stage}: Posted ({$date})";
                                    }

                                    return "{$termin->stage}: Belum Post";
                                })->toArray();
                            }

                            if ($record->post_103) {
                                $date = Carbon::parse($record->post_103)->translatedFormat('d M Y');

                                return ["Posted 103 ({$date})"];
                            }

                            return ['Belum Post'];
                        })
                        ->listWithLineBreaks()
                        ->color(function ($state) {
                            if (str_contains((string) $state, 'Posted')) {
                                return 'success';
                            }
                            if (str_contains((string) $state, 'Belum Post')) {
                                return 'gray';
                            }

                            return 'gray';
                        })
                        ->icon(function ($state) {
                            if (str_contains((string) $state, 'Posted')) {
                                return 'heroicon-m-check-badge';
                            }
                            if (str_contains((string) $state, 'Belum Post')) {
                                return 'heroicon-m-clock';
                            }

                            return 'heroicon-m-clock';
                        })
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(query: function (Builder $query, string $direction): Builder {
                            return $query->orderBy('post_103', $direction);
                        }),

                    TextColumn::make('is_physically_received')
                        ->label('Kedatangan Fisik')
                        ->getStateUsing(fn ($record) => $record->receipt_mode === 'Standard' ? true : $record->is_physically_received)
                        ->formatStateUsing(fn ($state) => $state ? 'Fisik Tiba' : 'Menunggu / Transit')
                        ->badge()
                        ->color(fn ($state) => $state ? 'success' : 'warning')
                        ->icon(fn ($state) => $state ? 'heroicon-m-check-badge' : 'heroicon-m-truck')
                        ->description(function ($record) {
                            if ($record->receipt_mode === 'Standard' || $record->is_physically_received) {
                                return null;
                            }
                            $loc = $record->current_location ?? 'Transit';
                            $incoterm = $record->incoterms ? " ({$record->incoterms})" : '';

                            return new HtmlString("<span class='text-xs'>Posisi: {$loc}{$incoterm}</span>");
                        })
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(),
                ]),

                // 🚚 GRUP BARU: INFO PENGIRIMAN & PENUNDAAN
                ColumnGroup::make('Info Pengiriman & Penundaan', [
                    TextColumn::make('arrival_sequence')
                        ->label('Kedatangan Ke-')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('incoterms')
                        ->label('Incoterms')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('current_location')
                        ->label('Posisi (Current Location)')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('eta_date')
                        ->label('ETA')
                        ->date('d M Y')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('physical_received_date')
                        ->label('Tgl Fisik Tiba')
                        ->date('d M Y')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('delay_reason')
                        ->label('Alasan Pending')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('delay_notes')
                        ->label('Catatan Pending')
                        ->limit(20)
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('pending_date')
                        ->label('Tgl Pending')
                        ->dateTime('d M Y H:i')
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('pending_resolved_date')
                        ->label('Tgl Pending Selesai')
                        ->dateTime('d M Y H:i')
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),

                // 👤 GRUP 4: LOG SISTEM (Bisa disembunyikan user)
                ColumnGroup::make('Log Sistem', [
                    TextColumn::make('createdBy.name')
                        ->label('Dibuat Oleh')
                        ->html()
                        ->formatStateUsing(fn ($state, ?DeliveryOrderReceipt $record) => UserBadgeRenderer::render($record?->createdBy))
                        ->searchable(query: fn (Builder $query, string $search): Builder => UserBadgeRenderer::searchQuery($query, 'createdBy', $search))
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('created_at')
                        ->label('Tgl Dibuat')
                        ->dateTime('d M Y H:i')
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('updated_at')
                        ->label('Tgl Diperbarui')
                        ->dateTime('d M Y H:i')
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),
            ])
            ->columnManagerColumns(4)
            ->filters([
                Filter::make('has_pending_softcopy')
                    ->label('Ada Softcopy Sertifikat (Perlu Ajukan Ulang)')
                    ->query(fn (Builder $query): Builder => $query->whereHas('rdtvCompliances', fn (Builder $q) => $q->where('status', 'Menunggu Review'))),
            ])
            ->recordActions([
                Action::make('cek_softcopy_ajukan_ulang')
                    ->label('Cek Softcopy')
                    ->tooltip('Vendor telah mengunggah softcopy sertifikat susulan — klik untuk memeriksa dan ajukan ulang')
                    ->icon('heroicon-m-document-arrow-up')
                    ->color('warning')
                    ->button()
                    ->size(Size::Small)
                    ->visible(function (DeliveryOrderReceipt $record): bool {
                        if ($record->relationLoaded('rdtvCompliances')) {
                            return $record->rdtvCompliances->contains(fn ($c) => $c->status === 'Menunggu Review');
                        }

                        return Schema::hasTable('rdtv_compliances')
                            && $record->rdtvCompliances()->where('status', 'Menunggu Review')->exists();
                    })
                    ->modalHeading(fn (DeliveryOrderReceipt $record): string => "Softcopy Sertifikat Susulan — DO: {$record->delivery_order_no}")
                    ->modalDescription('Vendor telah mengunggah softcopy sertifikat pemenuhan melalui portal Lacak PO. Periksa berkas di bawah untuk diajukan ulang ke proses GRS.')
                    ->modalSubmitActionLabel('Simpan & Tindak Lanjuti')
                    ->schema(fn (DeliveryOrderReceipt $record): array => static::buildRdtvComplianceModalSchema($record))
                    ->action(fn (DeliveryOrderReceipt $record, array $data) => static::handleRdtvComplianceReview($record, $data)),
                ActionGroup::make([
                    Action::make('post_103_action')
                        ->label('Sudah Posting 103')
                        ->icon(Heroicon::OutlinedDocumentCheck)
                        ->color('success')
                        ->outlined()
                        ->form(function ($record) {
                            if ($record->receipt_mode === 'Termin') {
                                return [
                                    Select::make('termin_id')
                                        ->label('Pilih Termin yang di-Post')
                                        ->options(function () use ($record) {
                                            return $record->termins()->whereNull('post_103')->pluck('stage', 'id');
                                        })
                                        ->required(),
                                ];
                            }

                            return [];
                        })
                        ->requiresConfirmation(fn ($record) => $record->receipt_mode !== 'Termin')
                        ->modalHeading('Konfirmasi Post 103')
                        ->modalDescription('Apakah Anda yakin ingin melakukan Post 103 pada dokumen ini? Tanggal hari ini akan tercatat sebagai tanggal post.')
                        ->modalSubmitActionLabel('Ya, Post Sekarang')
                        ->hidden(function ($record): bool {
                            if ($record->receipt_mode === 'Termin') {
                                return $record->termins()->whereNull('post_103')->count() === 0;
                            }

                            return $record->post_103 !== null;
                        })
                        ->action(function (array $data, $record) {
                            if ($record->receipt_mode === 'Termin') {
                                $termin = $record->termins()->find($data['termin_id']);
                                if ($termin) {
                                    $termin->update([
                                        'post_103' => Carbon::now(),
                                    ]);
                                }
                            } else {
                                $record->update([
                                    'post_103' => Carbon::now(),
                                ]);
                            }

                            Notification::make()
                                ->title('Berhasil!')
                                ->body('Tanggal Post 103 berhasil dicatat.')
                                ->success()
                                ->send();
                        }),
                    Action::make('undo_post_103_action')
                        ->label('Batal Post')
                        ->icon(Heroicon::ArrowUturnLeft)
                        ->color('danger')
                        ->outlined()
                        ->form(function ($record) {
                            if ($record->receipt_mode === 'Termin') {
                                return [
                                    Select::make('termin_id')
                                        ->label('Pilih Termin yang Dibatalkan')
                                        ->options(function () use ($record) {
                                            return $record->termins()->whereNotNull('post_103')->pluck('stage', 'id');
                                        })
                                        ->required(),
                                ];
                            }

                            return [];
                        })
                        ->requiresConfirmation(fn ($record) => $record->receipt_mode !== 'Termin')
                        ->modalHeading('Batalkan Post 103')
                        ->modalDescription('Apakah Anda yakin ingin membatalkan Post 103? Data tanggal post sebelumnya akan dihapus dari dokumen ini.')
                        ->modalSubmitActionLabel('Ya, Batalkan')
                        ->hidden(function ($record): bool {
                            if ($record->receipt_mode === 'Termin') {
                                return $record->termins()->whereNotNull('post_103')->count() === 0;
                            }

                            return $record->post_103 === null;
                        })
                        ->action(function (array $data, $record) {
                            if ($record->receipt_mode === 'Termin') {
                                $termin = $record->termins()->find($data['termin_id']);
                                if ($termin) {
                                    $termin->update([
                                        'post_103' => null,
                                    ]);
                                }
                            } else {
                                $record->update([
                                    'post_103' => null,
                                ]);
                            }

                            Notification::make()
                                ->title('Dibatalkan!')
                                ->body('Status Post 103 berhasil ditarik kembali.')
                                ->warning()
                                ->send();
                        }),
                    Action::make('pending_dokumen_action')
                        ->label('Pending Dokumen')
                        ->icon(Heroicon::OutlinedClock)
                        ->color('warning')
                        ->outlined()
                        ->schema([
                            Select::make('delay_reason')
                                ->label('Alasan Penundaan POST 103')
                                ->placeholder('Pilih Alasan Penundaan Dokumen')
                                ->native(false)
                                ->options([
                                    'PO Belum Confirm' => 'PO Belum Confirm',
                                    'Barang Diambil User Langsung (Tanpa Monitor)' => 'Barang Diambil User Langsung (Tanpa Monitor)',
                                    'Fisik Kelebihan Kirim (Over-delivery)' => 'Fisik Kelebihan Kirim (Over-delivery)',
                                    'Lainnya' => 'Lainnya',
                                ])
                                ->required()
                                ->live(),
                            Textarea::make('delay_notes')
                                ->label('Catatan Penundaan (Lainnya)')
                                ->placeholder('Masukkan Alasan Penundaan Lainnya')
                                ->autosize()
                                ->rows(3)
                                ->visible(fn (Get $get) => $get('delay_reason') === 'Lainnya')
                                ->required(fn (Get $get) => $get('delay_reason') === 'Lainnya'),
                        ])
                        ->modalHeading('Pending Dokumen')
                        ->modalDescription('Masukkan alasan penundaan proses dokumen ini.')
                        ->modalSubmitActionLabel('Simpan')
                        ->hidden(fn ($record): bool => $record->status === 'Pending')
                        ->action(function (array $data, $record) {
                            $record->update([
                                'status' => 'Pending',
                                'delay_reason' => $data['delay_reason'],
                                'delay_notes' => $data['delay_notes'] ?? null,
                                'pending_date' => Carbon::now(),
                                'pending_resolved_date' => null,
                            ]);

                            Notification::make()
                                ->title('Dokumen Di-pending!')
                                ->body('Dokumen berhasil ditandai sebagai Pending.')
                                ->warning()
                                ->send();
                        }),
                    Action::make('undo_pending_action')
                        ->label('Batal Pending')
                        ->icon(Heroicon::ArrowUturnLeft)
                        ->color('warning')
                        ->outlined()
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Status Pending')
                        ->modalDescription('Apakah Anda yakin ingin membatalkan status Pending pada dokumen ini? Dokumen akan kembali diproses seperti biasa.')
                        ->modalSubmitActionLabel('Ya, Batalkan')
                        ->visible(fn ($record): bool => $record->status === 'Pending')
                        ->action(function ($record) {
                            $record->update([
                                'status' => 'Diterima',
                                'delay_reason' => null,
                                'delay_notes' => null,
                                'pending_resolved_date' => Carbon::now(),
                            ]);

                            Notification::make()
                                ->title('Pending Dibatalkan!')
                                ->body('Status dokumen telah kembali normal.')
                                ->success()
                                ->send();
                        }),
                    Action::make('undo_grs_action')
                        ->label('Tarik / Hapus Berkas GRS / RDTV')
                        ->icon(Heroicon::ArrowUturnLeft)
                        ->color('danger')
                        ->outlined()
                        ->requiresConfirmation()
                        ->modalHeading('Tarik / Hapus Berkas GRS / RDTV')
                        ->modalDescription('Apakah Anda yakin ingin membatalkan/menghapus berkas GRS/RDTV pada DO ini? Berkas PDF dan catatan tagihan terkait akan dihapus agar dokumen dapat diunggah ulang.')
                        ->modalSubmitActionLabel('Ya, Hapus & Tarik Kembali')
                        ->visible(fn ($record): bool => in_array($record->status, ['GRS', 'RDTV']) || $record->grsRdtvItems()->exists())
                        ->action(function ($record) {
                            foreach ($record->grsRdtvItems()->get() as $item) {
                                $item->delete();
                            }

                            GrsRdtvItem::syncDeliveryOrderStatus($record);

                            Notification::make()
                                ->title('Berkas GRS/RDTV Berhasil Dihapus')
                                ->body('Status dokumen telah dikembalikan normal sehingga berkas GRS/RDTV dapat diunggah ulang.')
                                ->success()
                                ->send();
                        }),
                    Action::make('review_rdtv_compliance_action')
                        ->label('Review Softcopy Sertifikat RDTV')
                        ->icon('heroicon-o-document-check')
                        ->color('warning')
                        ->outlined()
                        ->visible(fn (DeliveryOrderReceipt $record): bool => $record->relationLoaded('rdtvCompliances')
                            ? $record->rdtvCompliances->isNotEmpty()
                            : (Schema::hasTable('rdtv_compliances') && $record->rdtvCompliances()->exists()))
                        ->modalHeading(fn (DeliveryOrderReceipt $record): string => "Softcopy Sertifikat Susulan — DO: {$record->delivery_order_no}")
                        ->modalDescription('Periksa berkas softcopy sertifikat / dokumen pemenuhan yang diunggah oleh vendor melalui portal Lacak PO.')
                        ->modalSubmitActionLabel('Simpan Hasil Review')
                        ->schema(fn (DeliveryOrderReceipt $record): array => static::buildRdtvComplianceModalSchema($record))
                        ->action(fn (DeliveryOrderReceipt $record, array $data) => static::handleRdtvComplianceReview($record, $data)),
                    Action::make('barang_telah_tiba_action')
                        ->label('Barang Telah Tiba')
                        ->icon(Heroicon::CheckBadge)
                        ->color('success')
                        ->outlined()
                        ->modalHeading('Konfirmasi Kedatangan Fisik Barang')
                        ->modalDescription('Masukkan tanggal kedatangan fisik dan lokasi rak gudang yang sebenarnya.')
                        ->modalSubmitActionLabel('Simpan')
                        ->visible(fn ($record): bool => $record->is_physically_received === false && in_array($record->receipt_mode, ['Termin', 'DOF_Incoterm']))
                        ->schema([
                            DatePicker::make('physical_received_date')
                                ->label('Tanggal Barang Fisik Tiba')
                                ->native(false)
                                ->required()
                                ->default(now())
                                ->maxDate(now()),
                            Select::make('location_id')
                                ->label('Lokasi Rak Gudang (Aktual)')
                                ->options(LocationReceiving::where('name', '!=', 'BARANG BELUM DATANG')->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->action(function (array $data, $record) {
                            $location = LocationReceiving::find($data['location_id']);

                            $record->update([
                                'is_physically_received' => true,
                                'physical_received_date' => $data['physical_received_date'],
                                'current_location' => $location ? $location->name : 'Gudang',
                            ]);

                            // Update semua detail agar dipindah ke lokasi fisik aktual
                            foreach ($record->deliveryOrderReceiptDetails as $detail) {
                                $detail->update([
                                    'location_id' => $data['location_id'],
                                    'is_different_location' => false,
                                ]);
                            }

                            Notification::make()
                                ->title('Barang Telah Tiba!')
                                ->body('Status kedatangan fisik barang dan lokasi berhasil diperbarui.')
                                ->success()
                                ->send();
                        }),
                ])
                    ->label('Tindakan')
                    ->icon(Heroicon::OutlinedDocumentPlus)
                    ->color('info')
                    ->button()
                    ->outlined(),

                ActionGroup::make([
                    Action::make('cetak_material')
                        ->label('Label Material')
                        ->icon(Heroicon::OutlinedTag)
                        ->url(fn ($record) => route('filament.admin.resources.delivery-order-receipts.print_qr', ['deliveryOrderReceipt' => $record->document_code, 'mode' => 'material']))
                        ->openUrlInNewTab(),
                    Action::make('cetak_dokumen')
                        ->label('Kode Dokumen')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->url(fn ($record) => route('filament.admin.resources.delivery-order-receipts.print_qr', ['deliveryOrderReceipt' => $record->document_code, 'mode' => 'document']))
                        ->openUrlInNewTab(),
                    Action::make('cetak_keduanya')
                        ->label('Material & Dokumen')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->url(fn ($record) => route('filament.admin.resources.delivery-order-receipts.print_qr', ['deliveryOrderReceipt' => $record->document_code, 'mode' => 'both']))
                        ->openUrlInNewTab(),
                ])
                    ->label('Cetak')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->button()
                    ->outlined(),

                ActionGroup::make([
                    ViewAction::make()
                        ->color('gray')
                        ->slideOver(),
                    EditAction::make()
                        ->color('info')
                        ->slideOver(),
                    DeleteAction::make()
                        ->requiresConfirmation(),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_cetak_material')
                        ->label('Cetak Label Material')
                        ->icon('heroicon-m-tag')
                        ->color('gray')
                        ->action(
                            fn (Collection $records) => redirect()->to(route('filament.admin.resources.delivery-order-receipts.bulk_print_qr', ['ids' => $records->pluck('id')->join(','), 'mode' => 'material']))
                        )
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_cetak_dokumen')
                        ->label('Cetak Kode Dokumen')
                        ->icon('heroicon-m-document-text')
                        ->color('gray')
                        ->action(
                            fn (Collection $records) => redirect()->to(route('filament.admin.resources.delivery-order-receipts.bulk_print_qr', ['ids' => $records->pluck('id')->join(','), 'mode' => 'document']))
                        )
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_cetak_keduanya')
                        ->label('Cetak Keduanya')
                        ->icon('heroicon-m-printer')
                        ->color('gray')
                        ->action(
                            fn (Collection $records) => redirect()->to(route('filament.admin.resources.delivery-order-receipts.bulk_print_qr', ['ids' => $records->pluck('id')->join(','), 'mode' => 'both']))
                        )
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->label('Cetak Dipilih')
                    ->icon(Heroicon::Printer),
                BulkActionGroup::make([
                    BulkAction::make('bulk_post_103')
                        ->label('Bulk Post 103')
                        ->icon(Heroicon::OutlinedDocumentCheck)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Konfirmasi Bulk Post 103')
                        ->modalDescription('Apakah Anda yakin ingin melakukan Post 103 pada dokumen yang dipilih? Tanggal post akan mengikuti tanggal penerimaan barang masing-masing dokumen.')
                        ->modalSubmitActionLabel('Ya, Post Sekarang')
                        ->visible(fn () => Auth::user()->hasRole('Developer'))
                        ->action(function (Collection $records) {
                            foreach ($records as $record) {
                                if ($record->receipt_mode === 'Termin') {
                                    $unpostedTermins = $record->termins()->whereNull('post_103')->get();
                                    foreach ($unpostedTermins as $termin) {
                                        $termin->update([
                                            'post_103' => $record->received_date,
                                        ]);
                                    }
                                } else {
                                    if ($record->post_103 === null) {
                                        $record->update([
                                            'post_103' => $record->received_date,
                                        ]);
                                    }
                                }
                            }

                            Notification::make()
                                ->title('Berhasil!')
                                ->body('Tanggal Post 103 berhasil dicatat untuk dokumen terpilih.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada Dokumen Penerimaan')
            ->emptyStateDescription('Buat dokumen penerimaan barang baru dari PO yang tersedia.')
            ->emptyStateIcon('heroicon-o-document-text');
    }

    /**
     * @return array<int, Component>
     */
    public static function buildRdtvComplianceModalSchema(DeliveryOrderReceipt $record): array
    {
        $latestCompliance = $record->rdtvCompliances()->latest()->first();
        if (! $latestCompliance) {
            return [];
        }

        $fileUrl = asset('storage/'.$latestCompliance->file_path);
        $poNo = $record->deliveryOrderReceiptDetails->first()?->purchaseOrderIssued?->purchase_order_no ?? '-';
        $docType = e($latestCompliance->document_type ?: 'Sertifikat / Dokumen Pemenuhan');
        $filename = e($latestCompliance->original_filename);
        $uploadedAt = $latestCompliance->created_at?->format('d M Y H:i') ?? '-';
        $vendorNotes = e($latestCompliance->vendor_notes ?: '-');
        $statusLabel = e($latestCompliance->status);

        return [
            Placeholder::make('detail_dokumen')
                ->label('Rincian Softcopy Sertifikat dari Vendor')
                ->content(new HtmlString("
                    <div class='p-4 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-700/50 text-xs space-y-2'>
                        <div class='font-bold text-amber-900 dark:text-amber-300'>
                            Vendor telah mengunggah softcopy sertifikat susulan untuk PO {$poNo}. Segera periksa dan ajukan ulang ke tim QC/GRS.
                        </div>
                        <div class='grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-1 text-slate-700 dark:text-slate-300'>
                            <div><span class='text-slate-500 dark:text-slate-400 font-semibold'>Nomor PO:</span> <span class='font-mono font-bold text-slate-900 dark:text-white'>{$poNo}</span></div>
                            <div><span class='text-slate-500 dark:text-slate-400 font-semibold'>Status Saat Ini:</span> <span class='font-bold text-amber-700 dark:text-amber-300'>{$statusLabel}</span></div>
                            <div><span class='text-slate-500 dark:text-slate-400 font-semibold'>Jenis Dokumen:</span> <span class='font-bold text-slate-900 dark:text-white'>{$docType}</span></div>
                            <div><span class='text-slate-500 dark:text-slate-400 font-semibold'>Tanggal Unggah:</span> <span>{$uploadedAt}</span></div>
                        </div>
                        <div><span class='text-slate-500 dark:text-slate-400 font-semibold'>Nama File:</span> <span class='font-mono font-bold text-primary-600 dark:text-primary-400 break-all'>{$filename}</span></div>
                        <div><span class='text-slate-500 dark:text-slate-400 font-semibold'>Catatan Vendor:</span> <span class='italic text-slate-700 dark:text-slate-300'>{$vendorNotes}</span></div>
                        <div class='pt-2'>
                            <a href='{$fileUrl}' target='_blank' rel='noopener noreferrer' class='inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary-600 text-white font-bold text-xs hover:bg-primary-700 transition'>
                                Buka / Unduh Softcopy Sertifikat
                            </a>
                        </div>
                    </div>
                ")),

            Select::make('review_status')
                ->label('Keputusan Tindak Lanjut')
                ->options([
                    'Disetujui' => 'Setujui & Ajukan Ulang (Kembalikan ke Status Siap GRS)',
                    'Ditolak' => 'Tolak / Minta Revisi Lagi ke Vendor',
                ])
                ->default($latestCompliance->status === 'Menunggu Review' ? 'Disetujui' : $latestCompliance->status)
                ->required()
                ->native(false),

            Textarea::make('review_notes')
                ->label('Catatan Review / Instruksi Tindak Lanjut')
                ->placeholder('Wajib diisi jika ditolak agar vendor memahami perbaikan yang harus dilakukan...')
                ->default($latestCompliance->review_notes)
                ->required(fn (Get $get) => $get('review_status') === 'Ditolak')
                ->rows(3),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function handleRdtvComplianceReview(DeliveryOrderReceipt $record, array $data): void
    {
        $latestCompliance = $record->rdtvCompliances()->latest()->first();
        if (! $latestCompliance) {
            return;
        }

        $newStatus = $data['review_status'];
        $notes = $data['review_notes'] ?? null;

        $latestCompliance->update([
            'status' => $newStatus,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ]);

        if ($newStatus === 'Disetujui') {
            $latestQc = $record->qcHistories()->latest()->first();
            $record->status = ($latestQc && $latestQc->status === 'Kembali') ? 'Kembali dari ISTEK' : 'Diterima';
            $record->delay_reason = null;
            $record->delay_notes = null;
            $record->save();

            $record->delayLogs()->create([
                'delay_reason' => 'Dokumen Pemenuhan Disetujui',
                'delay_notes' => 'Sertifikat susulan '.$latestCompliance->original_filename.' disetujui oleh '.(Auth::user()?->name ?? 'Petugas').'. DO siap diajukan ulang untuk penerbitan GRS.',
                'created_by' => Auth::id(),
            ]);

            Notification::make()
                ->title('Softcopy Disetujui & Siap Diajukan Ulang')
                ->body("Berkas {$latestCompliance->original_filename} telah disetujui. DO siap diajukan ulang untuk penerbitan GRS.")
                ->success()
                ->send();
        } else {
            $record->delayLogs()->create([
                'delay_reason' => 'Dokumen Pemenuhan Ditolak',
                'delay_notes' => 'Sertifikat susulan '.$latestCompliance->original_filename.' ditolak oleh '.(Auth::user()?->name ?? 'Petugas').'. Alasan: '.($notes ?: 'Tidak memenuhi syarat.'),
                'created_by' => Auth::id(),
            ]);

            Notification::make()
                ->title('Dokumen Pemenuhan Ditolak')
                ->body('Catatan penolakan telah disimpan. Vendor dapat melihatnya di portal pelacakan PO.')
                ->warning()
                ->send();
        }
    }
}

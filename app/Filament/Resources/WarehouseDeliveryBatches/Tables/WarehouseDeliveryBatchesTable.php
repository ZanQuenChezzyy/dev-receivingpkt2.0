<?php

namespace App\Filament\Resources\WarehouseDeliveryBatches\Tables;

use App\Models\WarehouseDeliveryBatch;
use App\Services\UserBadgeRenderer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class WarehouseDeliveryBatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount([
                'items as warehouse_received_count' => fn (Builder $q): Builder => $q->whereHas(
                    'transmittalItem',
                    fn (Builder $ti): Builder => $ti->whereIn('receive_status', ['matched', 'discrepancy']),
                ),
                'items as warehouse_discrepancy_count' => fn (Builder $q): Builder => $q->whereHas(
                    'transmittalItem',
                    fn (Builder $ti): Builder => $ti->where('receive_status', 'discrepancy'),
                ),
            ]))
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('batch_title')
                    ->label('Judul Batch')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('date_range')
                    ->label('Rentang Tanggal')
                    ->icon('heroicon-m-calendar-days')
                    ->iconColor('primary')
                    ->weight(FontWeight::Bold)
                    ->color('primary')
                    ->getStateUsing(function (WarehouseDeliveryBatch $record) {
                        $start = $record->start_date ? Carbon::parse($record->start_date)->locale('id') : null;
                        $end = $record->end_date ? Carbon::parse($record->end_date)->locale('id') : null;

                        if (! $start && ! $end) {
                            return '-';
                        }

                        if ($start && ! $end) {
                            return $start->translatedFormat('d F Y');
                        }

                        if (! $start && $end) {
                            return $end->translatedFormat('d F Y');
                        }

                        if ($start->isSameDay($end)) {
                            return $start->translatedFormat('d F Y');
                        }

                        // Bulan dan tahun sama (contoh: 16 - 30 Juli 2026)
                        if ($start->format('Y-m') === $end->format('Y-m')) {
                            return $start->format('d').' - '.$end->translatedFormat('d F Y');
                        }

                        // Tahun sama, beda bulan (contoh: 16 Juli - 18 Agustus 2026)
                        if ($start->format('Y') === $end->format('Y')) {
                            return $start->translatedFormat('d F').' - '.$end->translatedFormat('d F Y');
                        }

                        // Beda tahun (contoh: 28 Desember 2025 - 5 Januari 2026)
                        return $start->translatedFormat('d F Y').' - '.$end->translatedFormat('d F Y');
                    })
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('start_date', $direction);
                    }),

                TextColumn::make('total_items')
                    ->label('Jumlah Data')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) => number_format((int) $state, 0, ',', '.').' Data')
                    ->sortable(),

                TextColumn::make('delivered_progress')
                    ->label('Status Pengiriman')
                    ->badge()
                    ->getStateUsing(function (WarehouseDeliveryBatch $record) {
                        $total = (int) $record->total_items;
                        $delivered = $record->delivered_count ?? $record->items()->where('status', 'delivered')->count();

                        if ($total === 0) {
                            return '0 / 0 Terkirim';
                        }

                        return "{$delivered} / {$total} Terkirim";
                    })
                    ->color(function (WarehouseDeliveryBatch $record) {
                        $total = (int) $record->total_items;
                        $delivered = $record->delivered_count ?? $record->items()->where('status', 'delivered')->count();

                        if ($total > 0 && $delivered === $total) {
                            return 'success';
                        }

                        if ($delivered > 0) {
                            return 'warning';
                        }

                        return 'gray';
                    }),

                TextColumn::make('warehouse_received_progress')
                    ->label('Diterima Gudang SP')
                    ->badge()
                    ->getStateUsing(function (WarehouseDeliveryBatch $record): string {
                        $delivered = (int) ($record->delivered_count ?? $record->items()->where('status', 'delivered')->count());
                        $received = (int) ($record->warehouse_received_count ?? 0);
                        $shortage = (int) ($record->warehouse_discrepancy_count ?? 0);

                        if ($delivered === 0) {
                            return 'Belum Dikirim';
                        }

                        if ($shortage > 0) {
                            return "{$received} / {$delivered} ({$shortage} Kurang)";
                        }

                        return "{$received} / {$delivered} Diterima";
                    })
                    ->color(function (WarehouseDeliveryBatch $record): string {
                        $delivered = (int) ($record->delivered_count ?? $record->items()->where('status', 'delivered')->count());
                        $received = (int) ($record->warehouse_received_count ?? 0);
                        $shortage = (int) ($record->warehouse_discrepancy_count ?? 0);

                        if ($shortage > 0) {
                            return 'danger';
                        }

                        if ($delivered > 0 && $received >= $delivered) {
                            return 'success';
                        }

                        if ($received > 0) {
                            return 'info';
                        }

                        return 'gray';
                    }),

                TextColumn::make('uploader.name')
                    ->label('Diupload Oleh')
                    ->html()
                    ->formatStateUsing(fn ($state, ?WarehouseDeliveryBatch $record) => UserBadgeRenderer::render($record?->uploader))
                    ->description(fn (WarehouseDeliveryBatch $record) => $record->created_at ? Carbon::parse($record->created_at)->locale('id')->translatedFormat('d M Y, H:i') : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => UserBadgeRenderer::searchQuery($query, 'uploader', $search))
                    ->sortable(),

                TextColumn::make('total_value')
                    ->label('Total Nominal')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('lihat_items')
                        ->label('Lihat Detail Material')
                        ->icon('heroicon-o-table-cells')
                        ->color('primary')
                        ->modalHeading(function (WarehouseDeliveryBatch $record) {
                            $start = $record->start_date ? Carbon::parse($record->start_date)->locale('id') : null;
                            $end = $record->end_date ? Carbon::parse($record->end_date)->locale('id') : null;
                            $range = ($start && $end && $start->format('Y-m') === $end->format('Y-m'))
                                ? $start->format('d').' - '.$end->translatedFormat('d F Y')
                                : ($start?->translatedFormat('d M Y').' - '.$end?->translatedFormat('d M Y'));

                            return "Detail Material Periode: {$range}";
                        })
                        ->modalWidth('7xl')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Tutup')
                        ->modalContent(function (WarehouseDeliveryBatch $record) {
                            $items = $record->items()
                                ->with([
                                    'deliveryOrderReceipt',
                                    'warehouseTransmittal.destination',
                                    'warehouseTransmittal.targetSparepartWarehouse',
                                    'transmittalItem.receivedByUser',
                                ])
                                ->orderBy('posting_date', 'asc')
                                ->get();

                            return view('filament.components.warehouse-batch-items-modal', [
                                'batch' => $record,
                                'items' => $items,
                            ]);
                        }),

                    DeleteAction::make()
                        ->before(function (DeleteAction $action, WarehouseDeliveryBatch $record) {
                            $deliveredCount = $record->items()->where('status', 'delivered')->count();

                            if ($deliveredCount > 0) {
                                Notification::make()
                                    ->title('Batch Tidak Dapat Dihapus!')
                                    ->body("Terdapat {$deliveredCount} material dalam batch ini yang sudah berstatus 'Terkirim' pada dokumen Transmittal resmi. Hapus terlebih dahulu material dari dokumen transmittal jika ingin membatalkan pengiriman.")
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                $action->halt();
                            }
                        })
                        ->modalHeading('Hapus Batch Pengiriman MB51')
                        ->modalDescription('Apakah Anda yakin ingin menghapus batch ini? Seluruh data item material di dalamnya akan ikut terhapus.')
                        ->successNotificationTitle('Batch pengiriman berhasil dihapus.'),
                ]),
            ]);
    }
}

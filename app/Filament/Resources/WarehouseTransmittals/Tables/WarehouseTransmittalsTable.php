<?php

namespace App\Filament\Resources\WarehouseTransmittals\Tables;

use App\Filament\Resources\WarehouseTransmittals\WarehouseTransmittalResource;
use App\Services\UserBadgeRenderer;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class WarehouseTransmittalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['targetSparepartWarehouse', 'receivedByUser'])
                ->withCount([
                    'items',
                    'items as received_items_count' => fn (Builder $q): Builder => $q->whereIn('receive_status', ['matched', 'discrepancy']),
                    'items as discrepancy_items_count' => fn (Builder $q): Builder => $q->where('receive_status', 'discrepancy'),
                ]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                // 📄 GRUP 1: INFORMASI TRANSMITTAL
                ColumnGroup::make('Informasi Transmittal', [
                    TextColumn::make('transmittal_no')
                        ->label('Transmittal No')
                        ->icon('heroicon-m-document-duplicate')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->searchable()
                        ->copyable()
                        ->copyMessage('Transmittal No disalin!')
                        ->sortable(),

                    TextColumn::make('tanggal')
                        ->label('Tanggal')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->date('d F Y')
                        ->description(fn ($record) => Carbon::parse($record->tanggal)->translatedFormat('l'))
                        ->sortable(),
                ]),

                // 🎯 GRUP 2: TUJUAN PENGIRIMAN
                ColumnGroup::make('Tujuan Pengiriman', [
                    TextColumn::make('destination.name')
                        ->label('Tujuan Gudang')
                        ->icon('heroicon-m-map-pin')
                        ->badge()
                        ->color('info')
                        ->searchable()
                        ->sortable(),

                    TextColumn::make('items_count')
                        ->counts('items')
                        ->label('Total Item')
                        ->badge()
                        ->color('gray')
                        ->alignCenter()
                        ->sortable(),

                    TextColumn::make('handover_status')
                        ->label('Serah Terima Gudang')
                        ->badge()
                        ->formatStateUsing(function (?string $state, $record): string {
                            $total = (int) ($record->items_count ?? 0);
                            $done = (int) ($record->received_items_count ?? 0);

                            return match ($state) {
                                'received' => 'Diterima Lengkap',
                                'discrepancy' => 'Ada Kekurangan Qty',
                                'partially_received' => $total > 0 ? "Diterima Sebagian ({$done}/{$total})" : 'Diterima Sebagian',
                                'legacy' => 'Arsip Lama',
                                default => 'Menunggu Gudang',
                            };
                        })
                        ->color(fn (?string $state): string => match ($state) {
                            'received' => 'success',
                            'discrepancy' => 'danger',
                            'partially_received' => 'warning',
                            'legacy' => 'gray',
                            default => 'info',
                        })
                        ->description(function ($record): ?string {
                            $parts = [];
                            if ($record->handover_status === 'discrepancy') {
                                $shortageCount = (int) ($record->discrepancy_items_count ?? 0);
                                if ($shortageCount > 0) {
                                    $parts[] = "{$shortageCount} item kurang";
                                }
                            } elseif ($record->handover_status === 'received' && (int) ($record->items_count ?? 0) > 0) {
                                $parts[] = "{$record->items_count}/{$record->items_count} item sesuai";
                            }
                            if ($record->received_at) {
                                $parts[] = $record->received_at->format('d/m/Y H:i');
                            }

                            return $parts !== [] ? implode(' · ', $parts) : null;
                        })
                        ->sortable(),

                    TextColumn::make('receivedByUser.name')
                        ->label('Diterima Gudang Oleh')
                        ->placeholder('Belum diterima')
                        ->description(function ($record): ?string {
                            $wh = $record->targetSparepartWarehouse;
                            if (! $wh) {
                                return null;
                            }

                            return "{$wh->storage_location} — {$wh->name}";
                        })
                        ->searchable()
                        ->toggleable(),
                ]),

                // 👤 GRUP 3: LOG SISTEM
                ColumnGroup::make('Log Sistem', [
                    TextColumn::make('createdBy.name')
                        ->label('Dibuat Oleh')
                        ->html()
                        ->formatStateUsing(fn ($state, $record) => UserBadgeRenderer::render($record?->createdBy))
                        ->searchable(query: fn (Builder $query, string $search): Builder => UserBadgeRenderer::searchQuery($query, 'createdBy', $search))
                        ->sortable(),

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
            ->filters([
                SelectFilter::make('handover_status')
                    ->label('Status Serah Terima Gudang')
                    ->options([
                        'discrepancy' => 'Ada Kekurangan Qty',
                        'partially_received' => 'Diterima Sebagian',
                        'sent' => 'Dikirim ke Gudang',
                        'received' => 'Diterima (Sesuai)',
                    ]),

                Filter::make('tanggal')
                    ->form([
                        DatePicker::make('from')
                            ->label('Dari Tanggal GRS'),
                        DatePicker::make('until')
                            ->label('Sampai Tanggal GRS'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = Indicator::make('Dari: '.Carbon::parse($data['from'])->toFormattedDateString())
                                ->removeField('from');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = Indicator::make('Sampai: '.Carbon::parse($data['until'])->toFormattedDateString())
                                ->removeField('until');
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                Action::make('cek_kekurangan')
                    ->label('Cek Kekurangan')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->button()
                    ->outlined()
                    ->visible(fn ($record): bool => $record->handover_status === 'discrepancy')
                    ->url(fn ($record): string => WarehouseTransmittalResource::getUrl('edit', ['record' => $record])),

                Action::make('detail_penerimaan')
                    ->label('Detail Terima')
                    ->icon('heroicon-o-check-badge')
                    ->color('info')
                    ->button()
                    ->outlined()
                    ->visible(fn ($record): bool => in_array($record->handover_status, ['received', 'partially_received'], true))
                    ->url(fn ($record): string => WarehouseTransmittalResource::getUrl('edit', ['record' => $record])),

                Action::make('print')
                    ->label('Cetak Transmittal')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->button()
                    ->outlined()
                    ->url(fn ($record) => route('filament.admin.resources.warehouse-transmittals.print', ['transmittal' => $record->transmittal_no]))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('print_bulk')
                        ->label('Cetak Transmittal Terpilih')
                        ->icon('heroicon-o-printer')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->toArray();

                            return redirect()->route('filament.admin.resources.warehouse-transmittals.print_bulk', ['transmittals' => $ids]);
                        }),
                ])
                    ->label('Cetak Dipilih')
                    ->icon(Heroicon::Printer),
            ])
            ->emptyStateHeading('Belum ada Transmittal Gudang')
            ->emptyStateDescription('Buat data transmittal gudang baru dengan melakukan generate melalui halaman Daftar Pengiriman Gudang.')
            ->emptyStateIcon('heroicon-o-document-text');
    }
}

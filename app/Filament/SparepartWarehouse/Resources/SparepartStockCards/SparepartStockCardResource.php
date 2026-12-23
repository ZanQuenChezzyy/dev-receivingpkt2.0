<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartStockCards;

use App\Filament\SparepartWarehouse\Resources\SparepartStockCards\Pages\ListSparepartStockCards;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SparepartStockCardResource extends Resource
{
    protected static ?string $model = SparepartStockCard::class;

    protected static ?string $slug = 'sparepart-stock-cards';

    protected static string|UnitEnum|null $navigationGroup = 'Stok & Inventaris';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ClipboardDocumentList;

    protected static ?string $navigationLabel = 'Kartu Stok (Mutasi)';

    protected static ?string $modelLabel = 'Kartu Stok';

    protected static ?string $pluralModelLabel = 'Kartu Stok (Mutasi)';

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['warehouse', 'creator']))
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('warehouse.storage_location')
                    ->label('SLoc')
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('material_code_sap')
                    ->label('Kode Material')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->searchable()
                    ->wrap()
                    ->limit(55),

                TextColumn::make('reference_no')
                    ->label('No. PP / PO / MIR')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('movement_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'in' => 'IN',
                        'out' => 'OUT',
                        'adjustment' => 'Penyesuaian',
                        'loan_in' => 'Pinjam Masuk',
                        'loan_out' => 'Pinjam Keluar',
                        default => strtoupper((string) $state),
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'in', 'loan_in' => 'success',
                        'out', 'loan_out' => 'danger',
                        'adjustment' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('qty_in')
                    ->label('IN')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),

                TextColumn::make('qty_out')
                    ->label('OUT')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),

                TextColumn::make('sisa_stok')
                    ->label('Sisa Stok')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->badge()
                    ->color(fn (SparepartStockCard $record): string => $record->is_negative_stock || (float) $record->sisa_stok < 0 ? 'danger' : 'info'),

                TextColumn::make('creator.name')
                    ->label('Petugas')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('sparepart_warehouse_id')
                    ->label('Gudang (SLoc)')
                    ->relationship('warehouse', 'storage_location')
                    ->getOptionLabelFromRecordUsing(fn (SparepartWarehouse $record): string => "{$record->storage_location} — {$record->name}")
                    ->preload(),

                SelectFilter::make('movement_type')
                    ->label('Jenis Mutasi')
                    ->options([
                        'in' => 'Masuk (IN)',
                        'out' => 'Keluar (OUT)',
                        'adjustment' => 'Penyesuaian',
                        'loan_in' => 'Peminjaman Masuk',
                        'loan_out' => 'Peminjaman Keluar',
                    ]),

                Filter::make('negative_only')
                    ->label('Mutasi BOH Negatif')
                    ->query(fn (Builder $query): Builder => $query->where('is_negative_stock', true)),
            ])
            ->emptyStateHeading('Belum ada riwayat mutasi kartu stok')
            ->emptyStateDescription('Setiap penerimaan, pengeluaran MIR, peminjaman, dan penyesuaian BOH akan tercatat otomatis di sini.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartStockCards::route('/'),
        ];
    }
}

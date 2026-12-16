<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartStocks;

use App\Filament\SparepartWarehouse\Resources\SparepartStocks\Pages\CreateSparepartStock;
use App\Filament\SparepartWarehouse\Resources\SparepartStocks\Pages\EditSparepartStock;
use App\Filament\SparepartWarehouse\Resources\SparepartStocks\Pages\ListSparepartStocks;
use App\Models\SparepartStock;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartStockLedgerService;
use App\Services\SparepartWarehouseAccessService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class SparepartStockResource extends Resource
{
    protected static ?string $model = SparepartStock::class;

    protected static ?string $slug = 'sparepart-stocks';

    protected static string|UnitEnum|null $navigationGroup = 'Stok & Inventaris';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ArchiveBox;

    protected static ?string $navigationLabel = 'Stok Barang per Gudang';

    protected static ?string $modelLabel = 'Stok Barang';

    protected static ?string $pluralModelLabel = 'Stok Barang per Gudang';

    protected static ?string $recordTitleAttribute = 'material_code_sap';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Material & Lokasi Gudang')
                    ->description('Data stok per kode Storage Location SAP (3B01–3C02). Petugas gudang hanya dapat mengelola grup gudangnya sendiri.')
                    ->icon('heroicon-o-archive-box')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('sparepart_warehouse_id')
                            ->label('Gudang / SLoc SAP')
                            ->options(function (): array {
                                $user = Auth::user();
                                $query = SparepartWarehouse::query()->where('is_active', true)->orderBy('storage_location');
                                if ($user instanceof User) {
                                    $allowedGroups = app(SparepartWarehouseAccessService::class)->assignedGroupCodes($user);
                                    if ($allowedGroups !== []) {
                                        $query->whereIn('group_code', $allowedGroups);
                                    }
                                }

                                return $query->get()
                                    ->mapWithKeys(fn (SparepartWarehouse $wh): array => [
                                        $wh->id => "{$wh->storage_location} — {$wh->name} ({$wh->group_name})",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        TextInput::make('material_code_sap')
                            ->label('Kode Material SAP')
                            ->required()
                            ->maxLength(64)
                            ->unique(
                                table: SparepartStock::class,
                                column: 'material_code_sap',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, callable $get): Unique => $rule->where('sparepart_warehouse_id', $get('sparepart_warehouse_id')),
                            )
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        TextInput::make('description')
                            ->label('Deskripsi Material')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        TextInput::make('uom')
                            ->label('Satuan (UoM)')
                            ->default('EA')
                            ->required()
                            ->maxLength(32),

                        TextInput::make('bin_lokasi')
                            ->label('Bin / Lokasi Rak')
                            ->placeholder('Contoh: A1-02-03')
                            ->maxLength(120),

                        TextInput::make('old_stock_no')
                            ->label('Old Stock No')
                            ->maxLength(120),

                        TextInput::make('qty_boh')
                            ->label('Saldo BOH Saat Ini')
                            ->numeric()
                            ->step('any')
                            ->default(0)
                            ->required()
                            ->helperText('Untuk perubahan saldo dengan jejak Kartu Stok, gunakan aksi Penyesuaian Stok di tabel.'),
                    ]),

                Section::make('Parameter SAP & Inventaris (R15)')
                    ->description('Data perencanaan MRP, nilai inventaris, dan riwayat pergerakan dari laporan SAP R15.')
                    ->icon('heroicon-o-chart-bar')
                    ->columnSpanFull()
                    ->columns(3)
                    ->collapsible()
                    ->schema([
                        TextInput::make('mrp_type')
                            ->label('MRP Type')
                            ->placeholder('Contoh: V1, PD, ND')
                            ->maxLength(16),

                        TextInput::make('abc_indicator')
                            ->label('ABC Indicator')
                            ->placeholder('Contoh: A, B, C')
                            ->maxLength(8),

                        TextInput::make('lot_size')
                            ->label('Lot Size')
                            ->placeholder('Contoh: HB, EX, FX')
                            ->maxLength(16),

                        TextInput::make('min_reorder_point')
                            ->label('MIN (Re-Order Point)')
                            ->numeric()
                            ->step('any'),

                        TextInput::make('max_stock_level')
                            ->label('MAX (Max Stock Level)')
                            ->numeric()
                            ->step('any'),

                        TextInput::make('po_on_order_stock')
                            ->label('PO On Order Stock')
                            ->numeric()
                            ->step('any'),

                        TextInput::make('pr_open_quantity')
                            ->label('PR Open Quantity')
                            ->numeric()
                            ->step('any'),

                        TextInput::make('moving_avg_price')
                            ->label('Moving Avg Price (MAP)')
                            ->numeric()
                            ->step('any')
                            ->prefix('Rp'),

                        TextInput::make('value_inventory')
                            ->label('Value Inventory')
                            ->numeric()
                            ->step('any')
                            ->prefix('Rp'),

                        DatePicker::make('last_issue_date')
                            ->label('Last Issue'),

                        DatePicker::make('last_receipt_date')
                            ->label('Last Receipt'),

                        TextInput::make('valuation_type')
                            ->label('Val. Type')
                            ->maxLength(32),

                        TextInput::make('purchasing_group')
                            ->label('Purch. Group')
                            ->maxLength(16),

                        TextInput::make('mrp_controller')
                            ->label('MRP Controller')
                            ->maxLength(16),

                        TextInput::make('material_type')
                            ->label('Mat. Type')
                            ->maxLength(16),

                        TextInput::make('material_group')
                            ->label('Material Group')
                            ->maxLength(32),

                        TextInput::make('plant')
                            ->label('Plant')
                            ->maxLength(120)
                            ->columnSpan(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('warehouse'))
            ->defaultSort('material_code_sap')
            ->columns([
                TextColumn::make('warehouse.storage_location')
                    ->label('SLoc')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        '3B01', '3B02' => 'success',
                        '3C01', '3H01' => 'info',
                        '3B04', '3C02' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->description(fn (SparepartStock $record): ?string => $record->warehouse?->group_name)
                    ->toggleable(),

                TextColumn::make('material_code_sap')
                    ->label('Kode Material SAP')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->copyable()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Deskripsi Material')
                    ->searchable()
                    ->wrap()
                    ->limit(70),

                TextColumn::make('qty_boh')
                    ->label('Saldo BOH')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable()
                    ->badge()
                    ->color(fn (SparepartStock $record): string => match (true) {
                        (float) $record->qty_boh < 0 => 'danger',
                        (float) $record->qty_boh == 0.0 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('uom')
                    ->label('UoM')
                    ->alignCenter(),

                TextColumn::make('bin_lokasi')
                    ->label('Bin Lokasi')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('mrp_type')
                    ->label('MRP')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'V1' => 'info',
                        'PD' => 'warning',
                        'ND' => 'gray',
                        default => 'gray',
                    })
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('abc_indicator')
                    ->label('ABC')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'A' => 'danger',
                        'B' => 'warning',
                        'C' => 'success',
                        default => 'gray',
                    })
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('min_reorder_point')
                    ->label('MIN')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('max_stock_level')
                    ->label('MAX')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('moving_avg_price')
                    ->label('MAP (Rp)')
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('value_inventory')
                    ->label('Value Inventory (Rp)')
                    ->numeric(decimalPlaces: 0)
                    ->alignEnd()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('last_issue_date')
                    ->label('Last Issue')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('last_receipt_date')
                    ->label('Last Receipt')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('po_on_order_stock')
                    ->label('PO On Order')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('pr_open_quantity')
                    ->label('PR Open')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('material_group')
                    ->label('Mat. Group')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('purchasing_group')
                    ->label('Purch. Group')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('mrp_controller')
                    ->label('MRP Ctrl')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('lot_size')
                    ->label('Lot Size')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('valuation_type')
                    ->label('Val. Type')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('old_stock_no')
                    ->label('Old Stock No')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('qty_issued_total')
                    ->label('Total Diambil')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('sparepart_warehouse_id')
                    ->label('Storage Location (SLoc)')
                    ->relationship('warehouse', 'storage_location')
                    ->getOptionLabelFromRecordUsing(fn (SparepartWarehouse $record): string => "{$record->storage_location} — {$record->name}")
                    ->searchable()
                    ->preload(),

                SelectFilter::make('mrp_type')
                    ->label('MRP Type')
                    ->options([
                        'V1' => 'V1 (Reorder Point)',
                        'PD' => 'PD (MRP)',
                        'ND' => 'ND (No Planning)',
                    ]),

                SelectFilter::make('abc_indicator')
                    ->label('ABC Indicator')
                    ->options([
                        'A' => 'A',
                        'B' => 'B',
                        'C' => 'C',
                        'E' => 'E',
                        'X' => 'X',
                    ]),

                SelectFilter::make('valuation_type')
                    ->label('Val. Type')
                    ->options([
                        'ZORI' => 'ZORI',
                        'ZXREP' => 'ZXREP',
                    ]),

                Filter::make('below_reorder_point')
                    ->label('Di Bawah Re-Order Point (BOH < MIN)')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('min_reorder_point')
                        ->where('min_reorder_point', '>', 0)
                        ->whereColumn('qty_boh', '<', 'min_reorder_point')),

                Filter::make('negative_boh')
                    ->label('Stok Negatif (BOH < 0)')
                    ->query(fn (Builder $query): Builder => $query->where('qty_boh', '<', 0)),

                Filter::make('empty_boh')
                    ->label('Stok Kosong (BOH <= 0)')
                    ->query(fn (Builder $query): Builder => $query->where('qty_boh', '<=', 0)),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('print_label')
                        ->label('Cetak 1 Label Barcode')
                        ->icon(Heroicon::OutlinedTag)
                        ->url(fn (SparepartStock $record): string => route('filament.sparepart-warehouse.resources.sparepart-stocks.print_label', [
                            'sparepartStock' => $record->id,
                        ]))
                        ->openUrlInNewTab(),

                    Action::make('print_label_with_boh')
                        ->label('Cetak Label + Saldo BOH')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->url(fn (SparepartStock $record): string => route('filament.sparepart-warehouse.resources.sparepart-stocks.print_label', [
                            'sparepartStock' => $record->id,
                            'show_boh' => 1,
                        ]))
                        ->openUrlInNewTab(),

                    Action::make('print_label_custom')
                        ->label('Atur Jumlah Salinan...')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->modalHeading('Cetak Label Barcode Material')
                        ->modalDescription(fn (SparepartStock $record): string => "{$record->material_code_sap} — {$record->description}")
                        ->modalSubmitActionLabel('Cetak Label')
                        ->schema([
                            TextInput::make('copies')
                                ->label('Jumlah Salinan Label')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(50)
                                ->default(1)
                                ->required(),

                            Toggle::make('show_boh')
                                ->label('Tampilkan Saldo BOH pada Label')
                                ->default(false)
                                ->helperText('Aktifkan jika label digunakan untuk pencatatan stock opname.'),
                        ])
                        ->action(function (SparepartStock $record, array $data): mixed {
                            return redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-stocks.print_label', [
                                'sparepartStock' => $record->id,
                                'copies' => max(1, min(50, (int) ($data['copies'] ?? 1))),
                                'show_boh' => ! empty($data['show_boh']) ? 1 : 0,
                            ]));
                        }),
                ])
                    ->label('Cetak')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->button(),

                Action::make('adjust_stock')
                    ->label('Sesuaikan BOH')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('warning')
                    ->visible(function (SparepartStock $record): bool {
                        $user = Auth::user();
                        if (! $user instanceof User || ! $user->can('Adjust Sparepart Stock')) {
                            return false;
                        }

                        return $record->warehouse !== null
                            && app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $record->warehouse);
                    })
                    ->fillForm(fn (SparepartStock $record): array => [
                        'new_qty_boh' => (float) $record->qty_boh,
                        'bin_lokasi' => $record->bin_lokasi,
                    ])
                    ->schema([
                        TextInput::make('new_qty_boh')
                            ->label('Saldo BOH Baru')
                            ->numeric()
                            ->step('any')
                            ->required(),
                        TextInput::make('bin_lokasi')
                            ->label('Bin Lokasi')
                            ->maxLength(120),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian / Stock Opname')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (SparepartStock $record, array $data): void {
                        $user = Auth::user();
                        if (! $user instanceof User) {
                            return;
                        }

                        app(SparepartStockLedgerService::class)->adjustStock(
                            stock: $record,
                            newQtyBoh: (float) $data['new_qty_boh'],
                            reason: (string) $data['reason'],
                            actor: $user,
                            binLokasi: $data['bin_lokasi'] ?? null,
                        );

                        Notification::make()
                            ->title('Penyesuaian Stok Tersimpan')
                            ->body("Saldo BOH material {$record->material_code_sap} telah diperbarui dan dicatat pada Kartu Stok.")
                            ->success()
                            ->send();
                    }),

                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartStock $record): bool => static::canEdit($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_print_label')
                        ->label('Cetak Label Barcode')
                        ->icon(Heroicon::OutlinedTag)
                        ->color('info')
                        ->action(fn (Collection $records): mixed => redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-stocks.bulk_print_label', [
                            'ids' => $records->pluck('id')->join(','),
                        ])))
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_print_label_with_boh')
                        ->label('Cetak Label + Saldo BOH')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->color('gray')
                        ->action(fn (Collection $records): mixed => redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-stocks.bulk_print_label', [
                            'ids' => $records->pluck('id')->join(','),
                            'show_boh' => 1,
                        ])))
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_print_label_custom')
                        ->label('Atur Salinan Massal...')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->modalHeading('Cetak Label Barcode Massal')
                        ->modalSubmitActionLabel('Cetak Semua Dipilih')
                        ->schema([
                            TextInput::make('copies')
                                ->label('Jumlah Salinan per Material')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(50)
                                ->default(1)
                                ->required(),

                            Toggle::make('show_boh')
                                ->label('Tampilkan Saldo BOH pada Label')
                                ->default(false),
                        ])
                        ->action(fn (Collection $records, array $data): mixed => redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-stocks.bulk_print_label', [
                            'ids' => $records->pluck('id')->join(','),
                            'copies' => max(1, min(50, (int) ($data['copies'] ?? 1))),
                            'show_boh' => ! empty($data['show_boh']) ? 1 : 0,
                        ])))
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->label('Cetak Dipilih')
                    ->icon(Heroicon::Printer),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartStocks::route('/'),
            'create' => CreateSparepartStock::route('/create'),
            'edit' => EditSparepartStock::route('/{record}/edit'),
        ];
    }
}

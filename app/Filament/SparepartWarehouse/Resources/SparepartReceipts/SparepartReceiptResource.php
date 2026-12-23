<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartReceipts;

use App\Filament\SparepartWarehouse\Resources\SparepartReceipts\Pages\CreateSparepartReceipt;
use App\Filament\SparepartWarehouse\Resources\SparepartReceipts\Pages\EditSparepartReceipt;
use App\Filament\SparepartWarehouse\Resources\SparepartReceipts\Pages\ListSparepartReceipts;
use App\Models\SparepartReceipt;
use App\Models\SparepartWarehouse;
use App\Models\User;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SparepartReceiptResource extends Resource
{
    protected static ?string $model = SparepartReceipt::class;

    protected static ?string $slug = 'sparepart-receipts';

    protected static string|UnitEnum|null $navigationGroup = 'Penerimaan & Serah Terima';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Daftar Penerimaan Barang';

    protected static ?string $modelLabel = 'Penerimaan Barang';

    protected static ?string $pluralModelLabel = 'Daftar Penerimaan Barang';

    protected static ?string $recordTitleAttribute = 'document_no';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Penerimaan Material Gudang')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('sparepart_warehouse_id')
                            ->label('Gudang / SLoc')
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
                                        $wh->id => "{$wh->storage_location} — {$wh->name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        DatePicker::make('inspection_date')
                            ->label('Tanggal Pengecekan Material')
                            ->default(now()),

                        TextInput::make('po_number')
                            ->label('No. PO')
                            ->maxLength(64),

                        TextInput::make('document_no')
                            ->label('No. Dokumen / MatDoc 105')
                            ->maxLength(100),

                        TextInput::make('material_code_sap')
                            ->label('Kode Material SAP')
                            ->required()
                            ->maxLength(64)
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        TextInput::make('uom')
                            ->label('Satuan (UoM)')
                            ->default('EA')
                            ->required()
                            ->maxLength(32),

                        TextInput::make('description')
                            ->label('Deskripsi Material')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        TextInput::make('qty_received')
                            ->label('Qty Diterima')
                            ->numeric()
                            ->step('any')
                            ->minValue(0.0001)
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        TextInput::make('location')
                            ->label('Lokasi / Bin')
                            ->maxLength(120),

                        DatePicker::make('document_received_date')
                            ->label('Tanggal Terima Dokumen'),

                        DatePicker::make('final_post_date')
                            ->label('Tanggal Final Post'),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['warehouse', 'transmittal', 'receiver']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('inspection_date')->label('Tgl Cek')->date('d/m/Y')->sortable()->placeholder('-'),
                TextColumn::make('warehouse.storage_location')->label('SLoc')->badge()->placeholder('-'),
                TextColumn::make('po_number')->label('No. PO')->fontFamily('mono')->searchable()->placeholder('-'),
                TextColumn::make('document_no')->label('No. Dokumen')->fontFamily('mono')->searchable()->placeholder('-'),
                TextColumn::make('material_code_sap')->label('Kode Material')->fontFamily('mono')->weight('bold')->searchable(),
                TextColumn::make('description')->label('Deskripsi')->searchable()->wrap()->limit(50),
                TextColumn::make('qty_received')->label('Qty Terima')->numeric(decimalPlaces: 2)->alignEnd(),
                TextColumn::make('qty_discrepancy')
                    ->label('Selisih BOH')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->badge()
                    ->color(fn (SparepartReceipt $record): string => abs((float) $record->qty_discrepancy) > 0.0001 ? 'danger' : 'success'),
                TextColumn::make('uom')->label('UoM')->alignCenter(),
                TextColumn::make('location')->label('Lokasi')->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'matched' => 'Sesuai',
                        'discrepancy' => 'Selisih BOH',
                        'manual' => 'Manual / Impor',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'matched' => 'success',
                        'discrepancy' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('sparepart_warehouse_id')
                    ->label('Gudang (SLoc)')
                    ->relationship('warehouse', 'storage_location')
                    ->getOptionLabelFromRecordUsing(fn (SparepartWarehouse $record): string => "{$record->storage_location} — {$record->name}")
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Status Pencocokan')
                    ->options([
                        'matched' => 'Sesuai',
                        'discrepancy' => 'Selisih BOH',
                        'manual' => 'Manual / Impor',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('print_label')
                        ->label('Cetak 1 Label Barcode')
                        ->icon(Heroicon::OutlinedTag)
                        ->url(fn (SparepartReceipt $record): string => route('filament.sparepart-warehouse.resources.sparepart-receipts.print_label', [
                            'sparepartReceipt' => $record->id,
                        ]))
                        ->openUrlInNewTab(),

                    Action::make('print_label_with_boh')
                        ->label('Cetak Label + Saldo BOH')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->url(fn (SparepartReceipt $record): string => route('filament.sparepart-warehouse.resources.sparepart-receipts.print_label', [
                            'sparepartReceipt' => $record->id,
                            'show_boh' => 1,
                        ]))
                        ->openUrlInNewTab(),

                    Action::make('print_label_custom')
                        ->label('Atur Jumlah Salinan...')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->modalHeading('Cetak Label Barcode Material')
                        ->modalDescription(fn (SparepartReceipt $record): string => "{$record->material_code_sap} — {$record->description}")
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
                        ->action(function (SparepartReceipt $record, array $data): mixed {
                            return redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-receipts.print_label', [
                                'sparepartReceipt' => $record->id,
                                'copies' => max(1, min(50, (int) ($data['copies'] ?? 1))),
                                'show_boh' => ! empty($data['show_boh']) ? 1 : 0,
                            ]));
                        }),
                ])
                    ->label('Cetak')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->button(),

                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartReceipt $record): bool => static::canEdit($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_print_label')
                        ->label('Cetak Label Barcode')
                        ->icon(Heroicon::OutlinedTag)
                        ->color('info')
                        ->action(fn (Collection $records): mixed => redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-receipts.bulk_print_label', [
                            'ids' => $records->pluck('id')->join(','),
                        ])))
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_print_label_with_boh')
                        ->label('Cetak Label + Saldo BOH')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->color('gray')
                        ->action(fn (Collection $records): mixed => redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-receipts.bulk_print_label', [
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
                        ->action(fn (Collection $records, array $data): mixed => redirect()->to(route('filament.sparepart-warehouse.resources.sparepart-receipts.bulk_print_label', [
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
            'index' => ListSparepartReceipts::route('/'),
            'create' => CreateSparepartReceipt::route('/create'),
            'edit' => EditSparepartReceipt::route('/{record}/edit'),
        ];
    }
}

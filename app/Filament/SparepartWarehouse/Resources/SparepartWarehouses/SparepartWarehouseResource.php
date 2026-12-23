<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartWarehouses;

use App\Filament\SparepartWarehouse\Resources\SparepartWarehouses\Pages\CreateSparepartWarehouse;
use App\Filament\SparepartWarehouse\Resources\SparepartWarehouses\Pages\EditSparepartWarehouse;
use App\Filament\SparepartWarehouse\Resources\SparepartWarehouses\Pages\ListSparepartWarehouses;
use App\Models\SparepartWarehouse;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SparepartWarehouseResource extends Resource
{
    protected static ?string $model = SparepartWarehouse::class;

    protected static ?string $slug = 'sparepart-warehouses';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingStorefront;

    protected static ?string $navigationLabel = 'Master Gudang & SLoc';

    protected static ?string $modelLabel = 'Gudang Sparepart';

    protected static ?string $pluralModelLabel = 'Master Gudang & SLoc';

    protected static ?string $recordTitleAttribute = 'storage_location';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konfigurasi Storage Location (SLoc) & Pemetaan Receiving')
                    ->icon('heroicon-o-building-storefront')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('group_code')
                            ->label('Grup Gudang')
                            ->options([
                                'GS1' => 'GS1 — Gudang Sparepart 1',
                                'GS2' => 'GS2 — Gudang Sparepart 2',
                                'GS3' => 'GS3 — Gudang Sparepart 3',
                            ])
                            ->required(),

                        TextInput::make('group_name')
                            ->label('Nama Grup Gudang')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('storage_location')
                            ->label('Kode SLoc SAP')
                            ->required()
                            ->maxLength(16)
                            ->unique(ignoreRecord: true),

                        TextInput::make('name')
                            ->label('Nama Gudang Detail')
                            ->required()
                            ->maxLength(150),

                        Select::make('warehouse_destination_id')
                            ->label('Pemetaan Gudang Tujuan Receiving')
                            ->relationship('warehouseDestination', 'name')
                            ->searchable()
                            ->preload(),

                        Select::make('pic_id')
                            ->label('PIC Gudang')
                            ->relationship('pic', 'name')
                            ->searchable()
                            ->preload(),

                        Toggle::make('is_active')
                            ->label('Gudang Aktif')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->defaultSort('storage_location')
            ->columns([
                TextColumn::make('group_code')
                    ->label('Grup')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'GS1' => 'success',
                        'GS2' => 'info',
                        'GS3' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('storage_location')
                    ->label('Kode SLoc')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nama Gudang Detail')
                    ->description(fn (SparepartWarehouse $record): string => $record->group_name)
                    ->searchable(),

                TextColumn::make('warehouseDestination.name')
                    ->label('Tujuan Receiving')
                    ->placeholder('-'),

                TextColumn::make('pic.name')
                    ->label('PIC')
                    ->placeholder('-'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartWarehouse $record): bool => static::canEdit($record)),
            ])
            ->emptyStateHeading('Belum ada master gudang terdaftar')
            ->emptyStateDescription('Tambahkan Storage Location (3B01–3C02) untuk mulai memetakan stok dan penerimaan gudang.')
            ->emptyStateIcon('heroicon-o-building-storefront');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartWarehouses::route('/'),
            'create' => CreateSparepartWarehouse::route('/create'),
            'edit' => EditSparepartWarehouse::route('/{record}/edit'),
        ];
    }
}

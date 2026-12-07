<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMaterials;

use App\Enums\PlanningCommodityGroup;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\Pages\CreatePlanningMaterial;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\Pages\EditPlanningMaterial;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\Pages\ListPlanningMaterials;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Models\PlanningMaterial;
use App\Services\PlanningStockSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class PlanningMaterialResource extends Resource
{
    protected static ?string $model = PlanningMaterial::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    public static function getNavigationLabel(): string
    {
        return 'Stok 6 Komoditas & ROP';
    }

    public static function getModelLabel(): string
    {
        return 'Material Perencanaan';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Stok Komoditas Non-SP';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! DbSchema::hasTable('planning_materials')) {
            return null;
        }

        $criticalCount = PlanningMaterial::query()
            ->get()
            ->filter(fn (PlanningMaterial $m): bool => $m->needsNewPr())
            ->count();

        return $criticalCount > 0 ? (string) $criticalCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Material & Komoditas')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextInput::make('material_code')
                            ->label('Kode Material SAP')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),

                        TextInput::make('name')
                            ->label('Nama Material')
                            ->required()
                            ->maxLength(255),

                        Select::make('commodity_group')
                            ->label('Kelompok Komoditas')
                            ->options(PlanningCommodityGroup::options())
                            ->required()
                            ->native(false),
                    ]),

                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('material_group')
                            ->label('Material Group (MG)')
                            ->maxLength(20),

                        TextInput::make('purchasing_group')
                            ->label('Purchasing Group (PG)')
                            ->maxLength(20),

                        TextInput::make('uom')
                            ->label('Satuan (UoM)')
                            ->default('Kg')
                            ->required()
                            ->maxLength(20),

                        Select::make('pic_user_id')
                            ->label('PIC Drafter')
                            ->relationship('pic', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),
                    ]),
                ]),

            Section::make('Parameter Stok, Pemakaian, & ROP')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('boh')
                            ->label('BOH (Stok Gudang)')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        TextInput::make('boo')
                            ->label('BOO (PR/PO Berjalan)')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        TextInput::make('qc_qty')
                            ->label('Qty Sedang QC (Receiving)')
                            ->numeric()
                            ->default(0),

                        TextInput::make('monthly_usage')
                            ->label('Pemakaian / Bulan')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ]),

                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextInput::make('min_stock')
                            ->label('Minimum Stock')
                            ->numeric()
                            ->default(0),

                        TextInput::make('safety_stock')
                            ->label('Safety Stock')
                            ->numeric()
                            ->default(0),

                        TextInput::make('rop')
                            ->label('Reorder Point (ROP)')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ]),
                ]),

            Section::make('Konfigurasi Formula OE & Template Teks PR')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        Toggle::make('is_import')
                            ->label('Material Impor')
                            ->default(false),

                        Select::make('last_oe_format')
                            ->label('Format Kalkulasi OE')
                            ->options([
                                'cif_pv' => 'Non-Impor (Present Value CIF)',
                                'import_mp' => 'Impor (Harga Pasar/Kontrak × Kurs BI)',
                            ])
                            ->default('cif_pv')
                            ->required()
                            ->native(false),

                        TextInput::make('market_or_contract_price_usd')
                            ->label('Harga Pasar / Kontrak (USD)')
                            ->numeric(),

                        TextInput::make('bi_exchange_rate')
                            ->label('Referensi Kurs BI (IDR)')
                            ->numeric(),
                    ]),

                    Textarea::make('specification_text')
                        ->label('Spesifikasi Standar Material (SPEK)')
                        ->rows(3),

                    Textarea::make('pr_text_template')
                        ->label('Template Teks PR (gunakan [ISI] untuk bagian yang wajib dilengkapi Drafter)')
                        ->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('boh', 'asc')
            ->columns([
                TextColumn::make('material_code')
                    ->label('Kode SAP')
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('name')
                    ->label('Nama Material')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('commodity_group')
                    ->label('Komoditas')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof PlanningCommodityGroup ? $state->shortLabel() : (string) $state)
                    ->color(fn (mixed $state): string => $state instanceof PlanningCommodityGroup ? $state->color() : 'gray'),

                TextColumn::make('boh')
                    ->label('BOH')
                    ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                    ->sortable(),

                TextColumn::make('boo')
                    ->label('BOO')
                    ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                    ->sortable(),

                TextColumn::make('qc_qty')
                    ->label('Qty QC')
                    ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.'),

                TextColumn::make('rop')
                    ->label('ROP')
                    ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                    ->sortable(),

                TextColumn::make('depletion_boh')
                    ->label('Est. Habis (BOH)')
                    ->state(fn (PlanningMaterial $record): string => $record->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '-'),

                TextColumn::make('depletion_booh')
                    ->label('Est. Habis (BOOH)')
                    ->state(fn (PlanningMaterial $record): string => $record->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '-'),

                TextColumn::make('stock_status')
                    ->label('Status ROP')
                    ->badge()
                    ->state(fn (PlanningMaterial $record): string => $record->stockLevelLabel())
                    ->color(fn (PlanningMaterial $record): string => match ($record->stockLevel()) {
                        'red' => 'danger',
                        'amber' => 'warning',
                        default => 'success',
                    }),
            ])
            ->filters([
                SelectFilter::make('commodity_group')
                    ->label('Komoditas')
                    ->options(PlanningCommodityGroup::options()),
            ])
            ->recordActions([
                Action::make('startDraftPr')
                    ->label('+ Mulai PR Baru')
                    ->icon('heroicon-o-document-plus')
                    ->color('primary')
                    ->visible(fn (PlanningMaterial $record): bool => $record->needsNewPr()
                        && class_exists(PlanningPurchaseRequisitionResource::class)
                        && (bool) auth()->user()?->can('Draft Planning Pr'))
                    ->url(fn (PlanningMaterial $record): string => PlanningPurchaseRequisitionResource::getUrl('create', [
                        'material_id' => $record->id,
                    ])),

                Action::make('syncQc')
                    ->label('Sinkron QC')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('Update Planning Material'))
                    ->action(function (PlanningMaterial $record): void {
                        $qty = app(PlanningStockSyncService::class)->syncQcQuantityFromReceiving($record);
                        Notification::make()
                            ->title('Stok QC Diperbarui')
                            ->body("Kuantitas QC Receiving untuk {$record->name}: ".number_format($qty, 0, ',', '.')." {$record->uom}.")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningMaterials::route('/'),
            'create' => CreatePlanningMaterial::route('/create'),
            'edit' => EditPlanningMaterial::route('/{record}/edit'),
        ];
    }
}

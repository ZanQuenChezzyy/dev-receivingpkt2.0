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
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;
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
            TextEntry::make('rop_live_preview')
                ->hiddenLabel()
                ->columnSpanFull()
                ->state(fn (Get $get): HtmlString => new HtmlString(
                    view('filament.planning-non-sp.components.material-rop-banner', [
                        'boh' => $get('boh'),
                        'boo' => $get('boo'),
                        'qcQty' => $get('qc_qty'),
                        'rop' => $get('rop'),
                        'safetyStock' => $get('safety_stock'),
                        'monthlyUsage' => $get('monthly_usage'),
                        'uom' => $get('uom'),
                    ])->render()
                )),

            Section::make('Identitas Material & Komoditas')
                ->description('Kode SAP, nama material, kelompok 6 komoditas Non-SP, serta PIC Drafter penanggung jawab.')
                ->icon('heroicon-o-beaker')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextInput::make('material_code')
                            ->label('Kode Material SAP')
                            ->placeholder('Contoh: 4000638')
                            ->prefixIcon('heroicon-o-hashtag')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),

                        TextInput::make('name')
                            ->label('Nama Material')
                            ->placeholder('Nama resmi material sesuai master SAP')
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
                            ->placeholder('Contoh: 6820')
                            ->maxLength(20),

                        TextInput::make('purchasing_group')
                            ->label('Purchasing Group (PG)')
                            ->placeholder('Contoh: 45')
                            ->maxLength(20),

                        TextInput::make('uom')
                            ->label('Satuan (UoM)')
                            ->default('Kg')
                            ->required()
                            ->live(onBlur: true)
                            ->maxLength(20),

                        Select::make('pic_user_id')
                            ->label('PIC Drafter')
                            ->relationship('pic', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),
                    ]),

                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('spec_reference')
                            ->label('Referensi Buku Spesifikasi')
                            ->placeholder('Contoh: Buku hal. 28')
                            ->prefixIcon('heroicon-o-book-open')
                            ->maxLength(120),

                        TextInput::make('manufacturer')
                            ->label('Manufacture / Produsen Utama')
                            ->placeholder('Contoh: PT Asahimas Chemical')
                            ->prefixIcon('heroicon-o-building-office-2')
                            ->maxLength(180),
                    ]),
                ]),

            Section::make('Parameter Stok, Pemakaian, ROP & Lead Time')
                ->description('Perubahan BOH, BOO, pemakaian bulanan, dan ROP langsung memperbarui pratinjau status stok di atas.')
                ->icon('heroicon-o-chart-bar')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('boh')
                            ->label('BOH (Stok Gudang)')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0)
                            ->live(onBlur: true)
                            ->required(),

                        TextInput::make('boo')
                            ->label('BOO (PR/PO Berjalan)')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0)
                            ->live(onBlur: true)
                            ->required(),

                        TextInput::make('qc_qty')
                            ->label('Qty Sedang QC')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0)
                            ->live(onBlur: true),

                        TextInput::make('monthly_usage')
                            ->label('Pemakaian / Bulan')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0)
                            ->live(onBlur: true)
                            ->required(),
                    ]),

                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('min_stock')
                            ->label('Minimum Stock')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0),

                        TextInput::make('safety_stock')
                            ->label('Safety Stock')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0)
                            ->live(onBlur: true),

                        TextInput::make('rop')
                            ->label('Reorder Point (ROP)')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric()
                            ->default(0)
                            ->live(onBlur: true)
                            ->required(),

                        TextInput::make('max_stock')
                            ->label('Maximum Stock')
                            ->suffix(fn (Get $get): string => (string) ($get('uom') ?: 'Kg'))
                            ->numeric(),
                    ]),

                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextInput::make('delivery_time_days')
                            ->label('Delivery Time')
                            ->suffix('hari')
                            ->numeric(),

                        TextInput::make('total_lead_time_days')
                            ->label('Total Lead Time')
                            ->suffix('hari')
                            ->numeric(),

                        DatePicker::make('planned_pr_date')
                            ->label('Rencana PR Terbit')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ]),
                ]),

            Section::make('Konfigurasi Formula OE & Template Teks PR')
                ->description('Pengaturan metode kalkulasi OE (Present Value CIF vs Impor × Kurs BI) serta template spesifikasi & teks PR SAP.')
                ->icon('heroicon-o-calculator')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 12])->schema([
                        ToggleButtons::make('last_oe_format')
                            ->label('Format Kalkulasi OE')
                            ->options([
                                'cif_pv' => 'Non-Impor (PV CIF)',
                                'import_mp' => 'Impor (Harga Pasar × Kurs BI)',
                            ])
                            ->icons([
                                'cif_pv' => 'heroicon-o-calculator',
                                'import_mp' => 'heroicon-o-globe-asia-australia',
                            ])
                            ->colors([
                                'cif_pv' => 'info',
                                'import_mp' => 'warning',
                            ])
                            ->inline()
                            ->default('cif_pv')
                            ->live()
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 8]),

                        Toggle::make('is_import')
                            ->label('Material Impor')
                            ->inline(false)
                            ->default(false)
                            ->columnSpan(['default' => 1, 'md' => 4]),
                    ]),

                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('market_or_contract_price_usd')
                            ->label('Harga Pasar / Kontrak (USD)')
                            ->prefix('USD')
                            ->numeric(),

                        TextInput::make('bi_exchange_rate')
                            ->label('Referensi Kurs BI (IDR)')
                            ->prefix('Rp')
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
                ColumnGroup::make('Informasi Material', [
                    TextColumn::make('material_code')
                        ->label('Kode SAP')
                        ->icon('heroicon-m-hashtag')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->fontFamily('mono')
                        ->searchable()
                        ->sortable()
                        ->copyable()
                        ->copyMessage('Kode SAP disalin!'),

                    TextColumn::make('name')
                        ->label('Nama Material')
                        ->weight(FontWeight::SemiBold)
                        ->searchable()
                        ->sortable()
                        ->limit(38)
                        ->tooltip(fn (PlanningMaterial $record): string => $record->name),

                    TextColumn::make('commodity_group')
                        ->label('Komoditas')
                        ->badge()
                        ->formatStateUsing(fn (mixed $state): string => $state instanceof PlanningCommodityGroup ? $state->shortLabel() : (string) $state)
                        ->color(fn (mixed $state): string => $state instanceof PlanningCommodityGroup ? $state->color() : 'gray'),
                ]),

                ColumnGroup::make('Stok & ROP', [
                    TextColumn::make('boh')
                        ->label('BOH')
                        ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                        ->suffix(fn (PlanningMaterial $record): string => ' '.$record->uom)
                        ->sortable(),

                    TextColumn::make('boo')
                        ->label('BOO')
                        ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                        ->sortable(),

                    TextColumn::make('qc_qty')
                        ->label('Qty QC')
                        ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                        ->toggleable(),

                    TextColumn::make('rop')
                        ->label('ROP')
                        ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                        ->sortable(),
                ]),

                ColumnGroup::make('Proyeksi & Status', [
                    TextColumn::make('depletion_boh')
                        ->label('Est. Habis (BOH)')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->state(fn (PlanningMaterial $record): string => $record->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '-')
                        ->description(fn (PlanningMaterial $record): string => 'BOOH: '.($record->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '-')),

                    TextColumn::make('stock_status')
                        ->label('Status ROP')
                        ->badge()
                        ->state(fn (PlanningMaterial $record): string => $record->stockLevelLabel())
                        ->color(fn (PlanningMaterial $record): string => match ($record->stockLevel()) {
                            'red' => 'danger',
                            'amber' => 'warning',
                            default => 'success',
                        }),
                ]),
            ])
            ->filters([
                SelectFilter::make('commodity_group')
                    ->label('Komoditas')
                    ->native(false)
                    ->options(PlanningCommodityGroup::options()),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ActionGroup::make([
                    Action::make('startDraftPr')
                        ->label('Mulai PR Baru')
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

                    EditAction::make()->color('info'),
                    DeleteAction::make()->requiresConfirmation(),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->emptyStateHeading('Belum ada Material Perencanaan')
            ->emptyStateDescription('Tambahkan master material 6 komoditas Non-SP untuk memantau stok terhadap ROP.')
            ->emptyStateIcon('heroicon-o-beaker');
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

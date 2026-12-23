<?php

namespace App\Filament\PlanningSparepart\Resources\InvestmentItems;

use App\Filament\PlanningSparepart\Resources\InvestmentItems\Pages\EditInvestmentItem;
use App\Filament\PlanningSparepart\Resources\InvestmentItems\Pages\ListInvestmentItems;
use App\Filament\PlanningSparepart\Resources\InvestmentItems\RelationManagers\InvestmentLinesRelationManager;
use App\Models\SpPlanInvestmentItem;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class InvestmentItemResource extends Resource
{
    protected static ?string $model = SpPlanInvestmentItem::class;

    protected static ?string $slug = 'investment-items';

    protected static string|UnitEnum|null $navigationGroup = 'Investasi Rutin';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Banknotes;

    protected static ?string $navigationLabel = 'Monitoring Investasi Rutin';

    protected static ?string $modelLabel = 'Item Investasi Rutin';

    protected static ?string $pluralModelLabel = 'Monitoring Investasi Rutin';

    protected static ?string $recordTitleAttribute = 'item_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Item Investasi')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('fiscal_year')->label('Tahun RKAP')->numeric()->required(),
                    TextInput::make('item_no')->label('No. Item')->numeric(),
                    TextInput::make('item_code')->label('Kode Item'),
                    Textarea::make('item_name')->label('Nama Item')->required()->rows(2)->columnSpanFull(),
                    TextInput::make('investment_type')->label('Jenis Investasi'),
                    Select::make('category_group')
                        ->label('Kategori')
                        ->options(['Pabrik' => 'Pabrik', 'Non-Pabrik' => 'Non-Pabrik'])
                        ->native(false),
                    Select::make('origin_type')
                        ->label('Asal')
                        ->options(['Carryover' => 'Carryover', 'Baru' => 'Baru'])
                        ->native(false),
                    TextInput::make('ukpa')->label('UKPA'),
                    TextInput::make('user_unit')->label('Unit User'),
                    TextInput::make('location')->label('Lokasi'),
                ]),

            Section::make('Nilai Anggaran & Status Pengadaan')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('eac_amount')->label('EAC (Rp)')->numeric(),
                    TextInput::make('rkap_amount')->label('Total RKAP (Rp)')->numeric(),
                    TextInput::make('total_po_value')->label('Total Nilai PO (Rp)')->numeric(),
                    TextInput::make('total_realization_year')->label('Realisasi Tahun Ini (Rp)')->numeric(),
                    TextInput::make('total_prognosa_year')->label('Prognosa s.d. Des (Rp)')->numeric(),
                    Select::make('procurement_channel')
                        ->label('Jalur Pengadaan')
                        ->options(['PKT' => 'PKT', 'PI' => 'PI'])
                        ->native(false),
                    Select::make('procurement_type')
                        ->label('Jenis Daan')
                        ->options(['Barang' => 'Barang', 'Jasa' => 'Jasa'])
                        ->native(false),
                    Select::make('status_ramon')
                        ->label('Status Ramon')
                        ->options(SpPlanInvestmentItem::STATUS_RAMON_OPTIONS)
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, callable $set): void {
                            $set('status_internal', SpPlanInvestmentItem::mapStatusInternal($state));
                            $set('status_external', SpPlanInvestmentItem::mapStatusExternal($state));
                        }),
                    TextInput::make('status_internal')->label('Status Internal')->readOnly(),
                    TextInput::make('status_external')->label('Status Eksternal')->readOnly(),
                    TextInput::make('eta_info')->label('ETA'),
                    TextInput::make('pic_names')->label('PIC'),
                    Textarea::make('recent_update')->label('Pembaruan Terakhir')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('item_no')
            ->columns([
                TextColumn::make('item_no')
                    ->label('No')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('item_name')
                    ->label('Nama Item & UKPA')
                    ->weight(FontWeight::SemiBold)
                    ->wrap()
                    ->formatStateUsing(fn (string $state): string => Str::limit($state, 70))
                    ->description(fn (SpPlanInvestmentItem $record): string => implode(' • ', array_filter([
                        $record->ukpa,
                        $record->investment_type,
                        $record->origin_type,
                    ])))
                    ->searchable(['item_name', 'ukpa', 'item_code']),

                TextColumn::make('category_group')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'Pabrik' ? 'info' : 'gray')
                    ->sortable(),

                TextColumn::make('procurement_channel')
                    ->label('Jalur / Jenis')
                    ->formatStateUsing(fn (SpPlanInvestmentItem $record): string => trim(($record->procurement_channel ?: '-').' • '.($record->procurement_type ?: '-')))
                    ->badge()
                    ->color(fn (SpPlanInvestmentItem $record): string => $record->procurement_channel === 'PI' ? 'warning' : 'success'),

                TextColumn::make('rkap_amount')
                    ->label('RKAP (Rp)')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state / 1_000_000_000, 2, ',', '.').' M')
                    ->description(fn (SpPlanInvestmentItem $record): string => 'PO: Rp '.number_format((float) $record->total_po_value / 1_000_000_000, 2, ',', '.').' M')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('total_realization_year')
                    ->label('Realisasi')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state / 1_000_000_000, 2, ',', '.').' M')
                    ->description(fn (SpPlanInvestmentItem $record): string => number_format($record->realizationPercentage(), 1, ',', '.').'% thd RKAP')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('total_prognosa_year')
                    ->label('Prognosa')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state / 1_000_000_000, 2, ',', '.').' M')
                    ->description(fn (SpPlanInvestmentItem $record): string => number_format($record->prognosaPercentage(), 1, ',', '.').'% thd RKAP')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('status_ramon')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        str_contains((string) $state, '9.') => 'success',
                        str_contains((string) $state, '7.'), str_contains((string) $state, '8.') => 'info',
                        str_contains((string) $state, '0.') => 'danger',
                        default => 'warning',
                    })
                    ->description(fn (SpPlanInvestmentItem $record): string => Str::limit((string) ($record->recent_update ?: ''), 38))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('origin_type')
                    ->label('Asal Item')
                    ->options(['Carryover' => 'Carry Over', 'Baru' => 'Baru 2026'])
                    ->native(false),

                SelectFilter::make('category_group')
                    ->label('Kategori')
                    ->options(['Pabrik' => 'Pabrik', 'Non-Pabrik' => 'Non-Pabrik'])
                    ->native(false),

                SelectFilter::make('ukpa')
                    ->label('UKPA')
                    ->options(fn (): array => SpPlanInvestmentItem::query()
                        ->whereNotNull('ukpa')
                        ->distinct()
                        ->orderBy('ukpa')
                        ->pluck('ukpa', 'ukpa')
                        ->all())
                    ->native(false),

                SelectFilter::make('procurement_channel')
                    ->label('Jalur Pengadaan')
                    ->options(['PI' => 'PI', 'PKT' => 'PKT'])
                    ->native(false),

                SelectFilter::make('status_internal')
                    ->label('Tahap Progress')
                    ->options(SpPlanInvestmentItem::STATUS_INTERNAL_OPTIONS)
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [
            InvestmentLinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvestmentItems::route('/'),
            'edit' => EditInvestmentItem::route('/{record}/edit'),
        ];
    }
}

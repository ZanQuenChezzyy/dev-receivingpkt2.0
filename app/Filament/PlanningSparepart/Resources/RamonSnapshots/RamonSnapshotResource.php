<?php

namespace App\Filament\PlanningSparepart\Resources\RamonSnapshots;

use App\Filament\PlanningSparepart\Resources\RamonSnapshots\Pages\ManageRamonSnapshots;
use App\Models\SpPlanRamonSnapshot;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RamonSnapshotResource extends Resource
{
    protected static ?string $model = SpPlanRamonSnapshot::class;

    protected static ?string $slug = 'ramon-snapshots';

    protected static string|UnitEnum|null $navigationGroup = 'Ramon D3';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::PresentationChartBar;

    protected static ?string $navigationLabel = 'Snapshot Bulanan Ramon D3';

    protected static ?string $modelLabel = 'Snapshot Ramon D3';

    protected static ?string $pluralModelLabel = 'Snapshot Bulanan Ramon D3';

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                TextInput::make('period_year')->label('Tahun')->numeric()->default(2026)->required(),
                TextInput::make('period_month')->label('Bulan (1–12)')->numeric()->minValue(1)->maxValue(12)->required(),
                DatePicker::make('as_of_date')->label('Posisi Data')->native(false),
                TextInput::make('label')->label('Judul Periode')->required()->maxLength(120)->columnSpan(2),
                Toggle::make('is_active')->label('Tampilkan di Dashboard')->default(true),
            ]),

            Tabs::make('RamonTabs')->columnSpanFull()->tabs([
                Tab::make('SLA & Pelayanan')->schema([
                    Grid::make(3)->schema([
                        TextInput::make('pr_lead_time_avg_days')->label('Rata-rata Lead Time PR (Hari)')->numeric(),
                        TextInput::make('pr_sla_target_days')->label('Target SLA PR (Hari)')->numeric()->default(7),
                        TextInput::make('pr_within_sla_pct')->label('% Sesuai SLA')->numeric(),
                        TextInput::make('pr_issued_monthly')->label('Jumlah PR Bulan Ini')->numeric(),
                        TextInput::make('pr_issued_ytd')->label('Jumlah PR Akumulasi YTD')->numeric(),
                        TextInput::make('material_service_monthly_pct')->label('Pelayanan Material Bulanan (%)')->numeric(),
                        TextInput::make('material_service_ytd_pct')->label('Pelayanan Material Akumulasi (%)')->numeric(),
                        TextInput::make('material_service_target_pct')->label('Target Pelayanan Material (%)')->numeric()->default(90),
                    ]),
                ]),

                Tab::make('Balansitas Sparepart')->schema([
                    Grid::make(3)->schema([
                        TextInput::make('balance_actual_billion')->label('Capaian Kumulatif (Rp M)')->numeric(),
                        TextInput::make('balance_target_billion')->label('Target Bulanan/Tahun (Rp M)')->numeric()->default(917),
                        TextInput::make('balance_d1_target_billion')->label('Target D1 (Rp M)')->numeric()->default(800),
                        TextInput::make('balance_realization_pct')->label('% Realisasi')->numeric(),
                        TextInput::make('balance_decrease_billion')->label('Akumulasi Penurunan (Rp M)')->numeric(),
                        TextInput::make('balance_increase_billion')->label('Akumulasi Penambahan (Rp M)')->numeric(),
                    ]),
                ]),

                Tab::make('SHP & Kataloging')->schema([
                    Grid::make(3)->schema([
                        TextInput::make('shp_evaluated_items')->label('SHP Terevaluasi (Item)')->numeric(),
                        TextInput::make('shp_total_items')->label('SHP Total (Item)')->numeric(),
                        TextInput::make('shp_v1_to_pd_count')->label('Perubahan V1 → PD (Item)')->numeric(),
                        TextInput::make('shp_v1_to_pd_saving_billion')->label('Potensi Penghematan V1 → PD (Rp M)')->numeric(),
                        TextInput::make('shp_pd_to_v1_count')->label('Perubahan PD → V1 (Item)')->numeric(),
                        TextInput::make('shp_pd_to_v1_value_billion')->label('Nilai Perubahan PD → V1 (Rp M)')->numeric(),
                        TextInput::make('shp_to_obsolete_count')->label('Ke Obsolete X (Item)')->numeric(),
                        TextInput::make('shp_to_obsolete_value_billion')->label('Nilai Ke Obsolete X (Rp M)')->numeric(),
                        TextInput::make('catalog_reviewed_items')->label('Kataloging Direview')->numeric(),
                        TextInput::make('catalog_total_items')->label('Kataloging Total')->numeric(),
                        TextInput::make('catalog_final_items')->label('Data Final PKT')->numeric(),
                        TextInput::make('catalog_diff_items')->label('Selisih Kataloging')->numeric(),
                        TextInput::make('duplication_reviewed_items')->label('Duplikasi Direview')->numeric(),
                        TextInput::make('duplication_total_items')->label('Duplikasi Total')->numeric(),
                    ]),
                ]),

                Tab::make('Item Concern Non-Stock/ND')->schema([
                    Grid::make(2)->schema([
                        TextInput::make('non_stock_decrease_billion')->label('Akumulasi Penurunan Non-Stock (Rp M)')->numeric(),
                        TextInput::make('nd_decrease_billion')->label('Akumulasi Penurunan ND (Rp M)')->numeric(),
                        Textarea::make('notes')->label('Catatan Tambahan')->rows(3)->columnSpanFull(),
                    ]),
                ]),

                Tab::make('BOD Instructions')->schema([
                    Repeater::make('bod_instructions')
                        ->label('Arahan Direksi (BOD)')
                        ->schema([
                            Grid::make(3)->schema([
                                TextInput::make('period')->label('Periode')->placeholder('Contoh: Desember 2026')->required(),
                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'In Progress' => 'In Progress',
                                        'Closed' => 'Closed',
                                    ])
                                    ->default('In Progress')
                                    ->required(),
                            ]),
                            Textarea::make('instruction')->label('Arahan Direksi')->rows(2)->required(),
                            Textarea::make('action_plan')->label('Tindak Lanjut (Action Plan)')->rows(2)->required(),
                        ])
                        ->addActionLabel('Tambah Arahan Direksi')
                        ->defaultItems(0)
                        ->columnSpanFull(),
                ]),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('period_year', 'desc')
            ->columns([
                TextColumn::make('label')->label('Periode Ramon D3')->weight(FontWeight::Bold)->searchable(),
                TextColumn::make('as_of_date')->label('Posisi Data')->date('d M Y'),
                TextColumn::make('balance_actual_billion')->label('Balansitas (Rp M)')->suffix(' M')->alignEnd(),
                TextColumn::make('pr_lead_time_avg_days')->label('Lead Time PR')->suffix(' hari')->alignEnd(),
                TextColumn::make('material_service_monthly_pct')->label('Pelayanan Material')->suffix('%')->alignEnd(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('4xl'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRamonSnapshots::route('/'),
        ];
    }
}

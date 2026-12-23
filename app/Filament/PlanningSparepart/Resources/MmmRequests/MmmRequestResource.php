<?php

namespace App\Filament\PlanningSparepart\Resources\MmmRequests;

use App\Filament\PlanningSparepart\Resources\MmmRequests\Pages\ManageMmmRequests;
use App\Models\SpPlanMmmRequest;
use App\Models\SpPlanRolPeriod;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class MmmRequestResource extends Resource
{
    protected static ?string $model = SpPlanMmmRequest::class;

    protected static ?string $slug = 'mmm-requests';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Mingguan';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Pengajuan MMM (WO)';

    protected static ?string $modelLabel = 'Pengajuan MMM';

    protected static ?string $pluralModelLabel = 'Pengajuan MMM (WO)';

    protected static ?string $recordTitleAttribute = 'wo_number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('period_id')
                    ->label('Periode Snapshot')
                    ->relationship('period', 'name')
                    ->required()
                    ->native(false),
                TextInput::make('material_code')->label('Kode Material')->required()->maxLength(40),
                TextInput::make('description')->label('Deskripsi')->columnSpanFull(),
                TextInput::make('wo_number')->label('Nomor WO')->maxLength(60),
                TextInput::make('plant_name')->label('Pabrik')->maxLength(60),
                TextInput::make('requirement_qty')->label('Qty Kebutuhan')->numeric(),
                TextInput::make('uom')->label('UoM')->maxLength(20),
                Select::make('validity_status')
                    ->label('Validitas')
                    ->options(['Valid' => 'Valid', 'Tidak Valid' => 'Tidak Valid'])
                    ->native(false),
                Select::make('priority')
                    ->label('Prioritas')
                    ->options(['URGENT' => 'URGENT', 'NORMAL' => 'NORMAL'])
                    ->native(false),
                TextInput::make('pr_po_number')->label('No. PR / PO')->maxLength(80),
                TextInput::make('pic_name')->label('PIC')->maxLength(80),
                Textarea::make('remarks')->label('Keterangan')->rows(2)->columnSpanFull(),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        $activePeriodId = SpPlanRolPeriod::query()->where('is_active', true)->value('id')
            ?? SpPlanRolPeriod::query()->latest('snapshot_date')->value('id');

        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('material_code')
                    ->label('Kode Material')
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->description(fn (SpPlanMmmRequest $record): string => Str::limit((string) ($record->description ?: '-'), 52))
                    ->searchable(['material_code', 'description'])
                    ->sortable(),

                TextColumn::make('wo_number')
                    ->label('No. WO')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('plant_name')
                    ->label('Pabrik')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('requirement_qty')
                    ->label('Qty')
                    ->formatStateUsing(fn (SpPlanMmmRequest $record): string => number_format((float) $record->requirement_qty, 0, ',', '.').' '.$record->uom)
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'URGENT' ? 'danger' : 'gray')
                    ->sortable(),

                TextColumn::make('validity_status')
                    ->label('Validitas')
                    ->badge()
                    ->placeholder('Belum Dicek')
                    ->color(fn (?string $state): string => match ($state) {
                        'Valid' => 'success',
                        'Tidak Valid' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('pr_po_number')
                    ->label('No. PR / PO')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('pic_name')
                    ->label('PIC')
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('period_id')
                    ->label('Periode Snapshot')
                    ->relationship('period', 'name')
                    ->default($activePeriodId)
                    ->native(false),

                SelectFilter::make('plant_name')
                    ->label('Pabrik')
                    ->options(fn (): array => SpPlanMmmRequest::query()
                        ->whereNotNull('plant_name')
                        ->distinct()
                        ->orderBy('plant_name')
                        ->pluck('plant_name', 'plant_name')
                        ->all())
                    ->native(false),

                SelectFilter::make('priority')
                    ->label('Prioritas')
                    ->options(['URGENT' => 'URGENT', 'NORMAL' => 'NORMAL'])
                    ->native(false),

                SelectFilter::make('validity_status')
                    ->label('Validitas')
                    ->options(['Valid' => 'Valid', 'Tidak Valid' => 'Tidak Valid'])
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('2xl'),
            ])
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMmmRequests::route('/'),
        ];
    }
}

<?php

namespace App\Filament\PlanningSparepart\Resources\AssetNumbers;

use App\Filament\PlanningSparepart\Resources\AssetNumbers\Pages\ManageAssetNumbers;
use App\Models\SpPlanAssetNumber;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class AssetNumberResource extends Resource
{
    protected static ?string $model = SpPlanAssetNumber::class;

    protected static ?string $slug = 'asset-numbers';

    protected static string|UnitEnum|null $navigationGroup = 'Kontrol & Cross-Check';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Identification;

    protected static ?string $navigationLabel = 'Nomor Asset & Fund (ABC-D)';

    protected static ?string $modelLabel = 'Nomor Asset ABC-D';

    protected static ?string $pluralModelLabel = 'Nomor Asset & Fund (ABC-D)';

    protected static ?string $recordTitleAttribute = 'asset_number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('material_code')->label('Kode Material')->required()->maxLength(40),
                TextInput::make('dof_letter_number')->label('Nomor Surat DOF')->maxLength(120),
                TextInput::make('description')->label('Deskripsi')->columnSpanFull(),
                TextInput::make('asset_number')->label('No. Asset Tersedia')->maxLength(60),
                TextInput::make('used_asset_number')->label('No. Asset Sudah Dipakai')->maxLength(60),
                TextInput::make('created_pr_number')->label('Create PR')->maxLength(60),
                TextInput::make('pic_name')->label('PIC')->maxLength(80),
                TextInput::make('status_note')->label('Status')->maxLength(160)->columnSpanFull(),
                Toggle::make('is_used')->label('Sudah Dipakai'),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('is_used')
            ->columns([
                TextColumn::make('material_code')
                    ->label('Material & Deskripsi')
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->description(fn (SpPlanAssetNumber $record): string => Str::limit((string) $record->description, 52))
                    ->searchable(['material_code', 'description'])
                    ->sortable(),

                TextColumn::make('asset_number')
                    ->label('No. Asset Tersedia')
                    ->fontFamily('mono')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('used_asset_number')
                    ->label('No. Asset Terpakai')
                    ->fontFamily('mono')
                    ->placeholder('-')
                    ->searchable(),

                IconColumn::make('is_used')
                    ->label('Terpakai')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_pr_number')
                    ->label('Create PR / PIC')
                    ->placeholder('-')
                    ->description(fn (SpPlanAssetNumber $record): ?string => $record->pic_name ? 'PIC: '.$record->pic_name : null)
                    ->searchable(['created_pr_number', 'pic_name']),

                TextColumn::make('dof_letter_number')
                    ->label('Surat DOF')
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('status_note')
                    ->label('Status')
                    ->badge()
                    ->color(fn (SpPlanAssetNumber $record): string => $record->is_used ? 'gray' : 'success')
                    ->placeholder('-'),
            ])
            ->filters([
                TernaryFilter::make('is_used')
                    ->label('Status Pemakaian')
                    ->trueLabel('Sudah Dipakai')
                    ->falseLabel('Belum Dipakai'),
                SelectFilter::make('abc_indicator')
                    ->label('Indikator ABC')
                    ->options(['D' => 'D', 'C' => 'C', 'B' => 'B', 'A' => 'A'])
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('2xl'),
                DeleteAction::make(),
            ])
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAssetNumbers::route('/'),
        ];
    }
}

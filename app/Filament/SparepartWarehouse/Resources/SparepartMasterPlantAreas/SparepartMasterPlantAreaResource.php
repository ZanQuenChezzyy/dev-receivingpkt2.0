<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartMasterPlantAreas;

use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlantAreas\Pages\CreateSparepartMasterPlantArea;
use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlantAreas\Pages\EditSparepartMasterPlantArea;
use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlantAreas\Pages\ListSparepartMasterPlantAreas;
use App\Models\SparepartMasterPlantArea;
use BackedEnum;
use Filament\Actions\EditAction;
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

class SparepartMasterPlantAreaResource extends Resource
{
    protected static ?string $model = SparepartMasterPlantArea::class;

    protected static ?string $slug = 'sparepart-master-plant-areas';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 40;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Master Pabrik & Area';

    protected static ?string $modelLabel = 'Master Pabrik & Area';

    protected static ?string $pluralModelLabel = 'Master Pabrik & Area';

    protected static ?string $recordTitleAttribute = 'area';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Referensi Pabrik & Area')
                    ->icon('heroicon-o-map-pin')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('pabrik')
                            ->label('Pabrik')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('area')
                            ->label('Area')
                            ->required()
                            ->maxLength(180),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->defaultSort('pabrik')
            ->columns([
                TextColumn::make('pabrik')->label('Pabrik')->badge()->color('info')->searchable()->sortable(),
                TextColumn::make('area')->label('Area')->weight('bold')->searchable()->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartMasterPlantArea $record): bool => static::canEdit($record)),
            ])
            ->emptyStateHeading('Belum ada master pabrik & area')
            ->emptyStateDescription('Tambahkan referensi pabrik dan area untuk pencatatan lokasi pemakaian MIR.')
            ->emptyStateIcon('heroicon-o-map-pin');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartMasterPlantAreas::route('/'),
            'create' => CreateSparepartMasterPlantArea::route('/create'),
            'edit' => EditSparepartMasterPlantArea::route('/{record}/edit'),
        ];
    }
}

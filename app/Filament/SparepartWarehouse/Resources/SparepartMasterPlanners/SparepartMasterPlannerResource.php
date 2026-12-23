<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartMasterPlanners;

use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlanners\Pages\CreateSparepartMasterPlanner;
use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlanners\Pages\EditSparepartMasterPlanner;
use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlanners\Pages\ListSparepartMasterPlanners;
use App\Models\SparepartMasterPlanner;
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

class SparepartMasterPlannerResource extends Resource
{
    protected static ?string $model = SparepartMasterPlanner::class;

    protected static ?string $slug = 'sparepart-master-planners';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $navigationLabel = 'Master Planner';

    protected static ?string $modelLabel = 'Master Planner';

    protected static ?string $pluralModelLabel = 'Master Planner';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Referensi Planner')
                    ->icon('heroicon-o-user-circle')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Planner')
                            ->required()
                            ->maxLength(180)
                            ->unique(ignoreRecord: true),
                        TextInput::make('unit_kerja')
                            ->label('Unit Kerja')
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
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama Planner')->weight('bold')->searchable()->sortable(),
                TextColumn::make('unit_kerja')->label('Unit Kerja')->searchable()->placeholder('-'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartMasterPlanner $record): bool => static::canEdit($record)),
            ])
            ->emptyStateHeading('Belum ada master planner')
            ->emptyStateDescription('Tambahkan daftar planner untuk digunakan pada formulir pengambilan material (MIR).')
            ->emptyStateIcon('heroicon-o-user-circle');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartMasterPlanners::route('/'),
            'create' => CreateSparepartMasterPlanner::route('/create'),
            'edit' => EditSparepartMasterPlanner::route('/{record}/edit'),
        ];
    }
}

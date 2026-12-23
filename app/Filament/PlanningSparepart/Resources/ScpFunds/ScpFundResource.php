<?php

namespace App\Filament\PlanningSparepart\Resources\ScpFunds;

use App\Filament\PlanningSparepart\Resources\ScpFunds\Pages\ManageScpFunds;
use App\Models\SpPlanScpFund;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ScpFundResource extends Resource
{
    protected static ?string $model = SpPlanScpFund::class;

    protected static ?string $slug = 'scp-funds';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Key;

    protected static ?string $navigationLabel = 'Master Fund SCP';

    protected static ?string $modelLabel = 'Fund SCP';

    protected static ?string $pluralModelLabel = 'Master Fund SCP';

    protected static ?string $recordTitleAttribute = 'plant_label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('plant_label')->label('Nama Pabrik / Area')->required()->maxLength(80),
            TextInput::make('fund_number')->label('Nomor Fund')->required()->maxLength(40),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('plant_label')->label('Pabrik / Area')->weight(FontWeight::Bold)->searchable(),
                TextColumn::make('fund_number')->label('Nomor Fund')->fontFamily('mono')->badge()->color('info')->searchable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('md'),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageScpFunds::route('/'),
        ];
    }
}

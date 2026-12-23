<?php

namespace App\Filament\PlanningSparepart\Resources\RolPeriods;

use App\Filament\PlanningSparepart\Resources\RolPeriods\Pages\ManageRolPeriods;
use App\Models\SpPlanRolPeriod;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RolPeriodResource extends Resource
{
    protected static ?string $model = SpPlanRolPeriod::class;

    protected static ?string $slug = 'rol-periods';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Clock;

    protected static ?string $navigationLabel = 'Periode Snapshot ROL';

    protected static ?string $modelLabel = 'Periode ROL';

    protected static ?string $pluralModelLabel = 'Periode Snapshot ROL';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('name')->label('Nama Periode')->required()->maxLength(120),
                DatePicker::make('snapshot_date')->label('Tanggal Snapshot')->native(false),
                TextInput::make('target_rutin_per_pic')->label('Target Rutin / PIC')->numeric()->default(25),
                TextInput::make('target_ta_p4_per_pic')->label('Target PR TA P4 / PIC')->numeric()->default(15),
                Toggle::make('is_active')->label('Periode Aktif'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('snapshot_date', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama Periode')->weight(FontWeight::Bold)->searchable()->sortable(),
                TextColumn::make('snapshot_date')->label('Tanggal Snapshot')->date('d M Y')->sortable(),
                TextColumn::make('total_rol_count')->label('Total Item ROL')->numeric()->alignEnd()->sortable(),
                TextColumn::make('target_rutin_per_pic')->label('Target Rutin')->alignCenter(),
                TextColumn::make('target_ta_p4_per_pic')->label('Target TA P4')->alignCenter(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Jadikan Aktif')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (SpPlanRolPeriod $record): bool => ! $record->is_active)
                    ->action(function (SpPlanRolPeriod $record): void {
                        SpPlanRolPeriod::query()->update(['is_active' => false]);
                        $record->forceFill(['is_active' => true])->save();
                        Notification::make()->title('Periode aktif diubah')->success()->send();
                    }),
                EditAction::make()->modalWidth('xl'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRolPeriods::route('/'),
        ];
    }
}

<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues;

use App\Filament\SparepartWarehouse\Resources\SparepartIssues\SparepartIssueSchema;
use App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\Pages\CreateSparepartRoutineIssue;
use App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\Pages\EditSparepartRoutineIssue;
use App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\Pages\ListSparepartRoutineIssues;
use App\Models\SparepartIssue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SparepartRoutineIssueResource extends Resource
{
    protected static ?string $model = SparepartIssue::class;

    protected static ?string $slug = 'sparepart-routine-issues';

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran (MIR)';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowRightStartOnRectangle;

    protected static ?string $navigationLabel = 'Pengambilan Rutin (Aktif)';

    protected static ?string $modelLabel = 'MIR Rutin';

    protected static ?string $pluralModelLabel = 'Pengambilan Rutin (Aktif)';

    protected static ?string $recordTitleAttribute = 'mir_number';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('issue_type', SparepartIssue::TYPE_RUTIN)
            ->where('status', '!=', SparepartIssue::STATUS_ISSUED);
    }

    public static function form(Schema $schema): Schema
    {
        return SparepartIssueSchema::form($schema, SparepartIssue::TYPE_RUTIN);
    }

    public static function table(Table $table): Table
    {
        return SparepartIssueSchema::table($table, isHistory: false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartRoutineIssues::route('/'),
            'create' => CreateSparepartRoutineIssue::route('/create'),
            'edit' => EditSparepartRoutineIssue::route('/{record}/edit'),
        ];
    }
}

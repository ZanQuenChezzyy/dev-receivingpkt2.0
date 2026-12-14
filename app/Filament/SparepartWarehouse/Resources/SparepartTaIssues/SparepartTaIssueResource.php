<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartTaIssues;

use App\Filament\SparepartWarehouse\Resources\SparepartIssues\SparepartIssueSchema;
use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\Pages\CreateSparepartTaIssue;
use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\Pages\EditSparepartTaIssue;
use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\Pages\ListSparepartTaIssues;
use App\Models\SparepartIssue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SparepartTaIssueResource extends Resource
{
    protected static ?string $model = SparepartIssue::class;

    protected static ?string $slug = 'sparepart-ta-issues';

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran (MIR)';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $navigationLabel = 'Pengambilan TA (Aktif)';

    protected static ?string $modelLabel = 'MIR Turn Around (TA)';

    protected static ?string $pluralModelLabel = 'Pengambilan TA (Aktif)';

    protected static ?string $recordTitleAttribute = 'mir_number';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('issue_type', SparepartIssue::TYPE_TA)
            ->where('status', '!=', SparepartIssue::STATUS_ISSUED);
    }

    public static function form(Schema $schema): Schema
    {
        return SparepartIssueSchema::form($schema, SparepartIssue::TYPE_TA);
    }

    public static function table(Table $table): Table
    {
        return SparepartIssueSchema::table($table, isHistory: false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartTaIssues::route('/'),
            'create' => CreateSparepartTaIssue::route('/create'),
            'edit' => EditSparepartTaIssue::route('/{record}/edit'),
        ];
    }
}

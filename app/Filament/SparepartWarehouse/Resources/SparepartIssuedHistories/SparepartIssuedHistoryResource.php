<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartIssuedHistories;

use App\Filament\SparepartWarehouse\Resources\SparepartIssuedHistories\Pages\ListSparepartIssuedHistories;
use App\Filament\SparepartWarehouse\Resources\SparepartIssues\SparepartIssueSchema;
use App\Models\SparepartIssue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SparepartIssuedHistoryResource extends Resource
{
    protected static ?string $model = SparepartIssue::class;

    protected static ?string $slug = 'sparepart-issued-histories';

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran (MIR)';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static ?string $navigationLabel = 'Riwayat Issued Rutin & TA';

    protected static ?string $modelLabel = 'Riwayat Issued';

    protected static ?string $pluralModelLabel = 'Riwayat Issued Rutin & TA';

    protected static ?string $recordTitleAttribute = 'mir_number';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', SparepartIssue::STATUS_ISSUED);
    }

    public static function table(Table $table): Table
    {
        return SparepartIssueSchema::table($table, isHistory: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartIssuedHistories::route('/'),
        ];
    }
}

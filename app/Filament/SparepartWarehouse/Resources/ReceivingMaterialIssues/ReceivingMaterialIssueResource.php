<?php

namespace App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues;

use App\Filament\Resources\MaterialIssues\Schemas\MaterialIssueInfolist;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\Pages\ListReceivingMaterialIssues;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\Tables\ReceivingMaterialIssuesTable;
use App\Models\MaterialIssue;
use App\Models\User;
use App\Services\PortalAccessService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class ReceivingMaterialIssueResource extends Resource
{
    protected static ?string $model = MaterialIssue::class;

    protected static ?string $slug = 'mir-receiving';

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran (MIR)';

    protected static ?int $navigationSort = 40;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'MIR Receiving';

    protected static ?string $modelLabel = 'MIR Receiving';

    protected static ?string $pluralModelLabel = 'Material Issue Request (Receiving)';

    protected static ?string $recordTitleAttribute = 'mir_number';

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && app(PortalAccessService::class)->canAccessPanel($user, PortalAccessService::PANEL_WAREHOUSE_SPAREPART);
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestore(Model $record): bool
    {
        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['purchaseOrderIssued', 'createdBy', 'materialIssueDetails.deliveryOrderReceiptDetail.locationReceiving']);

        if (DbSchema::hasColumn('material_issues', 'status')) {
            $query->where(function (Builder $sub): void {
                $sub->whereNull('status')
                    ->orWhere('status', '!=', MaterialIssue::STATUS_DRAFT);
            });
        }

        return $query;
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialIssueInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReceivingMaterialIssuesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReceivingMaterialIssues::route('/'),
        ];
    }
}

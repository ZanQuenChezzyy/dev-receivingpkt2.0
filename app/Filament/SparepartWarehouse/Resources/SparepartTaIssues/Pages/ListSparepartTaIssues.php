<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\SparepartTaIssueResource;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListSparepartTaIssues extends ListRecords
{
    protected static string $resource = SparepartTaIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat MIR TA'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        $user = Auth::user();

        return $user instanceof User
            ? (app(SparepartWarehouseAccessService::class)->defaultWarehouseGroup($user) ?? 'all')
            : 'all';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Gudang'),
            'GS1' => Tab::make('Gudang SP 1')->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('warehouse', fn (Builder $w): Builder => $w->where('group_code', 'GS1'))),
            'GS2' => Tab::make('Gudang SP 2')->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('warehouse', fn (Builder $w): Builder => $w->where('group_code', 'GS2'))),
            'GS3' => Tab::make('Gudang SP 3')->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('warehouse', fn (Builder $w): Builder => $w->where('group_code', 'GS3'))),
        ];
    }
}

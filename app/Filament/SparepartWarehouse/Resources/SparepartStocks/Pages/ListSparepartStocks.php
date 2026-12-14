<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartStocks\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartStocks\SparepartStockResource;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListSparepartStocks extends ListRecords
{
    protected static string $resource = SparepartStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Material Stok'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return 'all';
        }

        return app(SparepartWarehouseAccessService::class)->defaultWarehouseGroup($user) ?? 'all';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Gudang (6 SLoc)'),
            'GS1' => Tab::make('Gudang SP 1 (3B01, 3B02)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('warehouse', fn (Builder $q): Builder => $q->where('group_code', 'GS1'))),
            'GS2' => Tab::make('Gudang SP 2 (3C01, 3H01)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('warehouse', fn (Builder $q): Builder => $q->where('group_code', 'GS2'))),
            'GS3' => Tab::make('Gudang SP 3 (3B04, 3C02)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('warehouse', fn (Builder $q): Builder => $q->where('group_code', 'GS3'))),
        ];
    }
}

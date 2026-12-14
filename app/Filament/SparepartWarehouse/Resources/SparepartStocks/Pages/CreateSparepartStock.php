<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartStocks\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartStocks\SparepartStockResource;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateSparepartStock extends CreateRecord
{
    protected static string $resource = SparepartStockResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $warehouse = SparepartWarehouse::query()->find($data['sparepart_warehouse_id'] ?? null);

        if ($user instanceof User && $warehouse instanceof SparepartWarehouse) {
            app(SparepartWarehouseAccessService::class)->assertCanManageWarehouse($user, $warehouse);
            $data['sap_storage_label'] = "{$warehouse->storage_location} - {$warehouse->name}";
        }

        return $data;
    }
}

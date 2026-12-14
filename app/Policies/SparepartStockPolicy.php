<?php

namespace App\Policies;

use App\Models\SparepartStock;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;

class SparepartStockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Stock');
    }

    public function view(User $user, SparepartStock $stock): bool
    {
        return $user->can('View Sparepart Stock');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Sparepart Stock')
            && app(SparepartWarehouseAccessService::class)->assignedGroupCodes($user) !== [];
    }

    public function update(User $user, SparepartStock $stock): bool
    {
        if (! $user->can('Update Sparepart Stock')) {
            return false;
        }

        $warehouse = $stock->warehouse;
        if ($warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $warehouse);
    }

    public function delete(User $user, SparepartStock $stock): bool
    {
        if (! $user->can('Delete Sparepart Stock')) {
            return false;
        }

        $warehouse = $stock->warehouse;
        if ($warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $warehouse);
    }
}

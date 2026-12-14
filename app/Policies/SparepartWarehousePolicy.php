<?php

namespace App\Policies;

use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;

class SparepartWarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Warehouse');
    }

    public function view(User $user, SparepartWarehouse $warehouse): bool
    {
        return $user->can('View Sparepart Warehouse');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Sparepart Warehouse')
            && app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
    }

    public function update(User $user, SparepartWarehouse $warehouse): bool
    {
        return $user->can('Update Sparepart Warehouse')
            && app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
    }

    public function delete(User $user, SparepartWarehouse $warehouse): bool
    {
        return $user->can('Delete Sparepart Warehouse')
            && app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
    }
}

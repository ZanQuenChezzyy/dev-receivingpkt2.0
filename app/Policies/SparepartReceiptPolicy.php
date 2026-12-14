<?php

namespace App\Policies;

use App\Models\SparepartReceipt;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;

class SparepartReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Receipt');
    }

    public function view(User $user, SparepartReceipt $receipt): bool
    {
        return $user->can('View Sparepart Receipt');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Sparepart Receipt')
            && app(SparepartWarehouseAccessService::class)->assignedGroupCodes($user) !== [];
    }

    public function update(User $user, SparepartReceipt $receipt): bool
    {
        if (! $user->can('Update Sparepart Receipt')) {
            return false;
        }

        if ($receipt->warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $receipt->warehouse);
    }

    public function delete(User $user, SparepartReceipt $receipt): bool
    {
        if (! $user->can('Delete Sparepart Receipt')) {
            return false;
        }

        if ($receipt->warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $receipt->warehouse);
    }
}

<?php

namespace App\Policies;

use App\Models\SparepartLoanReceipt;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;

class SparepartLoanReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Loan Receipt');
    }

    public function view(User $user, SparepartLoanReceipt $loan): bool
    {
        return $user->can('View Sparepart Loan Receipt');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Sparepart Loan Receipt')
            && app(SparepartWarehouseAccessService::class)->assignedGroupCodes($user) !== [];
    }

    public function update(User $user, SparepartLoanReceipt $loan): bool
    {
        if (! $user->can('Update Sparepart Loan Receipt')) {
            return false;
        }

        if ($loan->warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $loan->warehouse);
    }

    public function delete(User $user, SparepartLoanReceipt $loan): bool
    {
        if (! $user->can('Delete Sparepart Loan Receipt')) {
            return false;
        }

        if ($loan->warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $loan->warehouse);
    }
}

<?php

namespace App\Policies;

use App\Models\SparepartIssue;
use App\Models\User;
use App\Services\SparepartWarehouseAccessService;

class SparepartIssuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Issue');
    }

    public function view(User $user, SparepartIssue $issue): bool
    {
        return $user->can('View Sparepart Issue');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Sparepart Issue')
            && app(SparepartWarehouseAccessService::class)->assignedGroupCodes($user) !== [];
    }

    public function update(User $user, SparepartIssue $issue): bool
    {
        if (! $user->can('Update Sparepart Issue')) {
            return false;
        }

        if ($issue->warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $issue->warehouse);
    }

    public function delete(User $user, SparepartIssue $issue): bool
    {
        if (! $user->can('Delete Sparepart Issue')) {
            return false;
        }

        if ($issue->warehouse === null) {
            return app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
        }

        return app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $issue->warehouse);
    }
}

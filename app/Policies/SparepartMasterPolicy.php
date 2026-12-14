<?php

namespace App\Policies;

use App\Models\User;
use App\Services\SparepartWarehouseAccessService;
use Illuminate\Database\Eloquent\Model;

class SparepartMasterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Master');
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can('View Sparepart Master');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Sparepart Master')
            && app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can('Update Sparepart Master')
            && app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can('Delete Sparepart Master')
            && app(SparepartWarehouseAccessService::class)->canManageAllWarehouses($user);
    }
}

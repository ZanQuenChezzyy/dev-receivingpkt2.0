<?php

namespace App\Policies;

use App\Models\PlanningMaterial;
use App\Models\User;

class PlanningMaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Planning Material');
    }

    public function view(User $user, PlanningMaterial $model): bool
    {
        return $user->can('View Planning Material');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Planning Material');
    }

    public function update(User $user, PlanningMaterial $model): bool
    {
        return $user->can('Update Planning Material');
    }

    public function delete(User $user, PlanningMaterial $model): bool
    {
        return $user->can('Delete Planning Material');
    }
}

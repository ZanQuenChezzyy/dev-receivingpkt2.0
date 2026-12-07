<?php

namespace App\Policies;

use App\Models\PlanningMrSrRequest;
use App\Models\User;

class PlanningMrSrRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Planning Mr Sr');
    }

    public function view(User $user, PlanningMrSrRequest $planningMrSrRequest): bool
    {
        return $user->can('View Planning Mr Sr');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Planning Mr Sr') || $user->can('Intake Planning Mr Sr');
    }

    public function update(User $user, PlanningMrSrRequest $planningMrSrRequest): bool
    {
        return $user->can('Update Planning Mr Sr') || $user->can('Intake Planning Mr Sr');
    }

    public function delete(User $user, PlanningMrSrRequest $planningMrSrRequest): bool
    {
        return $user->can('Delete Planning Mr Sr');
    }
}

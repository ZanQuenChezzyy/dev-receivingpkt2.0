<?php

namespace App\Policies;

use App\Models\PlanningClarification;
use App\Models\User;

class PlanningClarificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Planning Clarification');
    }

    public function view(User $user, PlanningClarification $planningClarification): bool
    {
        return $user->can('View Planning Clarification');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Planning Clarification') || $user->can('Manage Clarification Mail');
    }

    public function update(User $user, PlanningClarification $planningClarification): bool
    {
        return $user->can('Update Planning Clarification')
            || $user->can('Manage Clarification Mail')
            || $user->can('Sign Avp Clarification')
            || $user->can('Review Clarification')
            || $user->can('Process Sap Clarification');
    }

    public function delete(User $user, PlanningClarification $planningClarification): bool
    {
        return $user->can('Delete Planning Clarification');
    }
}

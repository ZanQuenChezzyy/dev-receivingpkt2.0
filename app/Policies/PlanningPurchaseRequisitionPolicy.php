<?php

namespace App\Policies;

use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use App\Services\PortalAccessService;

class PlanningPurchaseRequisitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Planning Pr');
    }

    public function view(User $user, PlanningPurchaseRequisition $planningPurchaseRequisition): bool
    {
        return $user->can('View Planning Pr');
    }

    public function create(User $user): bool
    {
        return $user->can('Create Planning Pr');
    }

    public function update(User $user, PlanningPurchaseRequisition $planningPurchaseRequisition): bool
    {
        if ($user->hasRole(PortalAccessService::ROLE_DEVELOPER)) {
            return true;
        }

        if (! $user->can('Update Planning Pr')) {
            return false;
        }

        return $planningPurchaseRequisition->isEditableByDrafter();
    }

    public function delete(User $user, PlanningPurchaseRequisition $planningPurchaseRequisition): bool
    {
        return $user->can('Delete Planning Pr') && $planningPurchaseRequisition->isEditableByDrafter();
    }
}

<?php

namespace App\Policies;

use App\Models\SparepartStockCard;
use App\Models\User;

class SparepartStockCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View Any Sparepart Stock Card');
    }

    public function view(User $user, SparepartStockCard $card): bool
    {
        return $user->can('View Sparepart Stock Card');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SparepartStockCard $card): bool
    {
        return false;
    }

    public function delete(User $user, SparepartStockCard $card): bool
    {
        return false;
    }
}

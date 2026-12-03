<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\User;

class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function view(User $user, Inventory $inventory): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Inventory $inventory): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager() && $inventory->branch_id === $user->branch_id;
    }

    public function create(User $user, int $branchId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager() && $user->branch_id === $branchId;
    }
}

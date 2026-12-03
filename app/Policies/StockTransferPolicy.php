<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function view(User $user, StockTransfer $transfer): bool
    {
        return $user->isAdmin()
            || ($user->isManager() && in_array(
                $user->branch_id,
                [$transfer->from_branch_id, $transfer->to_branch_id],
                true,
            ));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function complete(User $user, StockTransfer $transfer): bool
    {
        return $transfer->isPending()
            && ($user->isAdmin()
                || ($user->isManager() && $transfer->from_branch_id === $user->branch_id));
    }

    public function cancel(User $user, StockTransfer $transfer): bool
    {
        return $transfer->isPending()
            && ($user->isAdmin()
                || ($user->isManager() && $transfer->from_branch_id === $user->branch_id));
    }
}

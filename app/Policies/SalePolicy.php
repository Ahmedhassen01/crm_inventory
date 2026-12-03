<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager() || $user->isEmployee() || $user->isCustomer();
    }

    public function view(User $user, Sale $sale): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isManager()) {
            return $sale->branch_id === $user->branch_id;
        }

        if ($user->isEmployee()) {
            return $sale->user_id === $user->id;
        }

        if ($user->isCustomer()) {
            return $sale->customer?->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager() || $user->isEmployee();
    }

    public function update(User $user, Sale $sale): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Sale $sale): bool
    {
        return $user->isAdmin();
    }

    public function refund(User $user, Sale $sale): bool
    {
        return $user->isAdmin();
    }

    public function recordPayment(User $user, Sale $sale): bool
    {
        return ($user->isAdmin() || $user->isManager() || $user->isEmployee())
            && $this->view($user, $sale);
    }
}

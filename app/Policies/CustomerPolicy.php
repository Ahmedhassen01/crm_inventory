<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager() || $user->isEmployee();
    }

    public function view(User $user, Customer $customer): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isManager()) {
            if ($customer->assigned_user_id === null) {
                return true;
            }

            return $customer->assignedEmployee?->branch_id === $user->branch_id;
        }

        if ($user->isEmployee()) {
            return $customer->assigned_user_id === $user->id;
        }

        if ($user->isCustomer()) {
            return $customer->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->isAdmin() || ($user->isManager() && $this->view($user, $customer));
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->isAdmin();
    }

    public function assign(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }
}

<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager() || $user->isCustomer();
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCustomer()) {
            return $ticket->customer?->user_id === $user->id;
        }

        if ($user->isManager()) {
            if ($ticket->assigned_to === $user->id) {
                return true;
            }

            $customer = $ticket->customer;

            if (! $customer || $customer->assigned_user_id === null) {
                return true;
            }

            return $customer->assignedEmployee?->branch_id === $user->branch_id;
        }

        if ($user->isEmployee()) {
            return $ticket->assigned_to === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isCustomer();
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function update(User $user, SupportTicket $ticket): bool
    {
        return $this->view($user, $ticket) && ($user->isAdmin() || $user->isManager());
    }
}

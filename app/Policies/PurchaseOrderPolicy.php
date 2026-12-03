<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function view(User $user, PurchaseOrder $order): bool
    {
        return $user->isAdmin()
            || ($user->isManager() && $order->branch_id === $user->branch_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function update(User $user, PurchaseOrder $order): bool
    {
        return $order->isDraft() && $this->view($user, $order);
    }

    public function order(User $user, PurchaseOrder $order): bool
    {
        return $order->isDraft() && $this->view($user, $order);
    }

    public function receive(User $user, PurchaseOrder $order): bool
    {
        return $order->canBeReceived() && $this->view($user, $order);
    }

    public function cancel(User $user, PurchaseOrder $order): bool
    {
        return ! $order->isReceived()
            && ! $order->isCancelled()
            && $this->view($user, $order);
    }

    public function delete(User $user, PurchaseOrder $order): bool
    {
        return $user->isAdmin() && $order->isDraft();
    }
}

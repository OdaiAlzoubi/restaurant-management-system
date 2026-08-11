<?php

namespace App\Domains\Orders\Policies;

use App\Domains\Orders\Models\Order;
use App\Shared\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view-orders');
    }

    public function view(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $this->inScope($user, $order);
    }

    /**
     * Kitchen staff can accept (pending → accepted) but never mark served/completed.
     * Only viewer permission + branch scope is required; progressing states beyond
     * preparing is enforced by the state machine itself.
     */
    public function accept(User $user, Order $order): bool
    {
        return $user->hasPermissionTo('update-order-status') && $this->inScope($user, $order);
    }

    public function markPreparing(User $user, Order $order): bool
    {
        return $user->hasPermissionTo('update-order-status') && $this->inScope($user, $order);
    }

    public function markItemReady(User $user, Order $order): bool
    {
        return $user->hasPermissionTo('update-order-status') && $this->inScope($user, $order);
    }

    public function markServed(User $user, Order $order): bool
    {
        return $user->hasPermissionTo('update-order-status')
            && $user->hasPermissionTo('view-tables')
            && $this->inScope($user, $order);
    }

    public function markCompleted(User $user, Order $order): bool
    {
        return false;
    }

    public function placeStaffOrder(User $user): bool
    {
        return $user->hasPermissionTo('view-tables')
            && $user->hasPermissionTo('update-order-status');
    }

    private function inScope(User $user, Order $order): bool
    {
        if ($user->restaurant_id !== null && $user->restaurant_id !== $order->restaurant_id) {
            return false;
        }

        if ($user->branch_id !== null && $user->branch_id !== $order->branch_id) {
            return false;
        }

        return true;
    }
}

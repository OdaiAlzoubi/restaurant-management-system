<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Shared\Models\User;

class CancelOrderAction
{
    public function __construct(private TransitionOrderStatusAction $transitionAction)
    {
    }

    /**
     * Cancel from pending/accepted only. Gated by the state machine.
     */
    public function cancel(Order $order, ?User $actor = null): Order
    {
        return $this->transitionAction->cancel($order, $actor);
    }

    /**
     * Force-cancel from any state. Gated by a 'force-cancel-order' capability
     * (manager/super_admin only) at the call site — this action never checks it.
     */
    public function forceCancel(Order $order, ?User $actor = null): Order
    {
        return $this->transitionAction->transition($order, OrderStatus::Cancelled, $actor, force: true);
    }
}
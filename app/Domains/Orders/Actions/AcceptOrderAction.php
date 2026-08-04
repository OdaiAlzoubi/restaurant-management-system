<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Shared\Models\User;

class AcceptOrderAction
{
    public function __construct(
        private TransitionOrderStatusAction $transition,
    ) {
    }

    public function accept(Order $order, ?User $actor = null): Order
    {
        return $this->transition->transition($order, OrderStatus::Accepted, $actor);
    }
}
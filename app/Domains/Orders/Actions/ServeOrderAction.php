<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Shared\Models\User;

class ServeOrderAction
{
    public function __construct(
        private TransitionOrderStatusAction $transition,
    ) {
    }

    public function serve(Order $order, ?User $actor = null): Order
    {
        return $this->transition->transition($order, OrderStatus::Served, $actor);
    }
}
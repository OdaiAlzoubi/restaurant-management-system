<?php

namespace App\Domains\Orders\Events;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

class OrderPlaced
{
    use Dispatchable;

    public function __construct(
        public Order $order,
        public string $changedByType = 'customer',
    ) {
    }

    public function toStatus(): OrderStatus
    {
        return OrderStatus::Pending;
    }
}
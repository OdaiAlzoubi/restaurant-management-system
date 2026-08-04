<?php

namespace App\Domains\Orders\Events;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Shared\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class OrderStatusChanged
{
    use Dispatchable;

    public function __construct(
        public Order $order,
        public OrderStatus $from,
        public OrderStatus $to,
        public ?User $actor = null,
    ) {
    }
}
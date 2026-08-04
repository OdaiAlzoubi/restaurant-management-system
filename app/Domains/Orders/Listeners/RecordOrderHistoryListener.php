<?php

namespace App\Domains\Orders\Listeners;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Events\OrderStatusChanged;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;

class RecordOrderHistoryListener
{
    public function __construct(private OrderRepositoryInterface $orders)
    {
    }

    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $this->orders->createHistory(
            $event->order,
            null,
            OrderStatus::Pending,
            $event->changedByType,
        );
    }

    public function handleOrderStatusChanged(OrderStatusChanged $event): void
    {
        $this->orders->createHistory(
            $event->order,
            $event->from,
            $event->to,
            $event->actor !== null ? 'staff' : 'system',
            $event->actor?->getKey(),
        );
    }
}
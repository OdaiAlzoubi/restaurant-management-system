<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Orders\Enums\OrderItemStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class MarkItemReadyAction
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private TransitionOrderStatusAction $transition,
    ) {
    }

    public function markReady(OrderItem $item, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($item, $actor) {
            $item->refresh();

            if ($item->item_status === OrderItemStatus::Ready) {
                return $item->order()->with(['items'])->first()->refresh();
            }

            $item->update(['item_status' => OrderItemStatus::Ready->value]);

            $order = $item->order()->with(['items'])->firstOrFail();

            $allReady = $order->items->isNotEmpty()
                && $order->items->every(fn ($i) => $i->item_status === OrderItemStatus::Ready);

            if ($allReady && $order->status === OrderStatus::Preparing) {
                return $this->transition->transition($order, OrderStatus::Ready, $actor);
            }

            return $order;
        });
    }
}
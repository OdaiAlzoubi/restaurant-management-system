<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use Illuminate\Support\Collection;

class KitchenQueueService
{
    public function __construct(private OrderRepositoryInterface $orders)
    {
    }

    /**
     * Active kitchen orders for a restaurant, ordered by urgency:
     * ready < preparing < accepted < pending, then oldest first, then earliest preparation time.
     *
     * @return Collection<int, array{order: Order, priority: int, waiting_minutes: int, urgency: string, all_items_ready: bool}>
     */
    public function queueForRestaurant(int $restaurantId): Collection
    {
        $orders = $this->orders->findActiveForRestaurant($restaurantId)
            ->load(['items', 'table']);

        return $orders
            ->map(fn (Order $order) => $this->decorate($order))
            ->sortBy([
                ['priority', 'asc'],
                ['waiting_minutes', 'desc'],
            ])
            ->values();
    }

    /**
     * @return array{order: Order, priority: int, waiting_minutes: int, urgency: string, all_items_ready: bool}
     */
    private function decorate(Order $order): array
    {
        $statusRank = [
            OrderStatus::Ready->value => 0,
            OrderStatus::Preparing->value => 1,
            OrderStatus::Accepted->value => 2,
            OrderStatus::Pending->value => 3,
        ];

        $waiting = max(0, (int) $order->created_at->diffInMinutes(now()));

        return [
            'order' => $order,
            'priority' => $statusRank[$order->status->value] ?? 9,
            'waiting_minutes' => $waiting,
            'urgency' => $this->urgency($waiting),
            'all_items_ready' => $order->items->isNotEmpty()
                && $order->items->every(fn ($item) => $item->item_status->value === 'ready'),
        ];
    }

    private function urgency(int $waitingMinutes): string
    {
        return match (true) {
            $waitingMinutes >= 20 => 'critical',
            $waitingMinutes >= 10 => 'high',
            $waitingMinutes >= 5 => 'medium',
            default => 'normal',
        };
    }
}

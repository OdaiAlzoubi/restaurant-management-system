<?php

namespace App\Domains\Orders\Repositories;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Models\OrderStatusHistory;
use Illuminate\Support\Collection;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function find(int $id): ?Order
    {
        return Order::with(['items', 'table', 'qrSession'])->find($id);
    }

    public function findByNumber(string $orderNumber): ?Order
    {
        return Order::with(['items', 'table'])->where('order_number', $orderNumber)->first();
    }

    public function ordersForTable(int $tableId, ?OrderStatus $status = null): Collection
    {
        return Order::query()
            ->where('dining_table_id', $tableId)
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->get();
    }

    public function createOrder(array $attributes): Order
    {
        return Order::create($attributes);
    }

    public function createItems(Order $order, array $lines): void
    {
        foreach ($lines as $line) {
            OrderItem::create(array_merge($line, ['order_id' => $order->id]));
        }
    }

    public function addItems(Order $order, array $lines): void
    {
        $this->createItems($order, $lines);
    }

    public function updateTotals(Order $order, array $totals): Order
    {
        $order->fill([
            'subtotal' => $totals['subtotal'],
            'tax_amount' => $totals['tax_amount'],
            'service_charge_amount' => $totals['service_charge_amount'],
            'discount_amount' => $totals['discount_amount'],
            'total_amount' => $totals['total_amount'],
        ])->save();

        return $order->fresh();
    }

    public function updateStatus(Order $order, OrderStatus $status): Order
    {
        $order->fill(['status' => $status->value])->save();

        return $order->fresh();
    }

    public function createHistory(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        string $changedByType = 'system',
        ?int $userId = null,
        ?string $note = null,
    ): OrderStatusHistory {
        return OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by_user_id' => $userId,
            'changed_by_type' => $changedByType,
            'note' => $note,
        ]);
    }

    public function latestActiveForTable(int $tableId): ?Order
    {
        return Order::query()
            ->where('dining_table_id', $tableId)
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Accepted->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->latest('id')
            ->first();
    }

    public function findActiveForRestaurant(int $restaurantId): Collection
    {
        return Order::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Accepted->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->latest('id')
            ->get();
    }
}

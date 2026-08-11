<?php

namespace App\Domains\Orders\Repositories;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use Illuminate\Support\Collection;

interface OrderRepositoryInterface
{
    public function find(int $id): ?Order;

    public function findByNumber(string $orderNumber): ?Order;

    /**
     * @return Collection<int, Order>
     */
    public function ordersForTable(int $tableId, ?OrderStatus $status = null): Collection;

    public function createOrder(array $attributes): Order;

    /**
     * @param  array<int, array{
     *     menu_item_id: int,
     *     item_name_snapshot: array,
     *     unit_price: float,
     *     quantity: int,
     *     addons_snapshot: array|null,
     *     line_subtotal: float,
     *     notes: string|null,
     * }>  $lines
     */
    public function createItems(Order $order, array $lines): void;

    /**
     * Append lines to an existing order (used by the staff add-items path).
     *
     * @param  array<int, array{
     *     menu_item_id: int,
     *     item_name_snapshot: array,
     *     unit_price: float,
     *     quantity: int,
     *     addons_snapshot: array|null,
     *     line_subtotal: float,
     *     notes: string|null,
     * }>  $lines
     */
    public function addItems(Order $order, array $lines): void;

    /**
     * @param  array{
     *     subtotal: float,
     *     tax_amount: float,
     *     service_charge_amount: float,
     *     discount_amount: float,
     *     total_amount: float,
     * }  $totals
     */
    public function updateTotals(Order $order, array $totals): Order;

    public function updateStatus(Order $order, OrderStatus $status): Order;

    public function createHistory(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        string $changedByType = 'system',
        ?int $userId = null,
        ?string $note = null,
    ): OrderStatusHistory;

    public function latestActiveForTable(int $tableId): ?Order;

    /**
     * Orders still being cooked (pending → ready), newest first.
     *
     * @return Collection<int, Order>
     */
    public function findActiveForRestaurant(int $restaurantId): Collection;
}

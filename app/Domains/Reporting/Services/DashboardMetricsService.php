<?php

namespace App\Domains\Reporting\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Support\Carbon;

class DashboardMetricsService
{
    /**
     * @return array{
     *     date: string,
     *     order_count: int,
     *     completed_order_count: int,
     *     revenue: float,
     *     average_order_total: float,
     *     active_orders: int,
     *     occupied_tables: int,
     *     table_count: int,
     *     occupancy_rate: float,
     * }
     */
    public function forRestaurant(int $restaurantId, ?int $branchId = null): array
    {
        $today = Carbon::today();

        $orderBase = Order::query()->where('restaurant_id', $restaurantId);

        $todayOrders = (clone $orderBase)
            ->whereBetween('created_at', [$today->copy()->startOfDay(), $today->copy()->endOfDay()]);

        if ($branchId !== null) {
            $todayOrders->where('branch_id', $branchId);
        }

        $orderCount = (clone $todayOrders)->count();

        $completed = (clone $todayOrders)->where('status', OrderStatus::Completed->value);

        $completedCount = (clone $completed)->count();
        $revenue = (float) (clone $completed)->sum('total_amount');

        $activeOrders = (clone $todayOrders)
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Accepted->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->count();

        $tables = DiningTable::query()->where('restaurant_id', $restaurantId)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        $occupied = $tables->where('status', 'occupied')->count();
        $tableCount = $tables->count();

        return [
            'date' => $today->toDateString(),
            'order_count' => $orderCount,
            'completed_order_count' => $completedCount,
            'revenue' => round($revenue, 2),
            'average_order_total' => $completedCount > 0 ? round($revenue / $completedCount, 2) : 0.0,
            'active_orders' => $activeOrders,
            'occupied_tables' => $occupied,
            'table_count' => $tableCount,
            'occupancy_rate' => $tableCount > 0 ? round($occupied / $tableCount * 100, 1) : 0.0,
        ];
    }
}

<?php

namespace App\Domains\Reporting\Services;

use App\Domains\Orders\Enums\OrderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PopularItemsService
{
    /**
     * Top menu items by quantity sold within the range (completed orders only).
     *
     * @return Collection<int, array{item_id: int, name: string, quantity: int, revenue: float}>
     */
    public function topItems(int $restaurantId, ?int $branchId, Carbon $from, Carbon $to, int $limit = 10): Collection
    {
        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.restaurant_id', $restaurantId)
            ->where('orders.status', OrderStatus::Completed->value)
            ->whereBetween('orders.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($branchId !== null, fn ($q) => $q->where('orders.branch_id', $branchId))
            ->selectRaw(
                'order_items.menu_item_id as item_id,
                 MAX(JSON_UNQUOTE(JSON_EXTRACT(order_items.item_name_snapshot, "$.en"))) as name,
                 SUM(order_items.quantity) as quantity,
                 SUM(order_items.line_subtotal) as revenue'
            )
            ->groupBy('order_items.menu_item_id')
            ->orderByDesc('quantity')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($row) => [
            'item_id' => (int) $row->item_id,
            'name' => $row->name,
            'quantity' => (int) $row->quantity,
            'revenue' => round((float) $row->revenue, 2),
        ])->values();
    }
}

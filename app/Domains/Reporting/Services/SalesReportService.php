<?php

namespace App\Domains\Reporting\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SalesReportService
{
    /**
     * Daily sales rows for completed orders in the range.
     *
     * @return Collection<int, array{date: string, order_count: int, gross_revenue: float, tax: float, service: float, discount: float, net_revenue: float}>
     */
    public function salesBetween(int $restaurantId, ?int $branchId, Carbon $from, Carbon $to): Collection
    {
        $orders = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', OrderStatus::Completed->value)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get();

        return $orders
            ->groupBy(fn (Order $o) => $o->created_at?->toDateString())
            ->map(function ($group) {
                $revenue = (float) $group->sum('total_amount');

                return [
                    'date' => $group->first()->created_at->toDateString(),
                    'order_count' => $group->count(),
                    'gross_revenue' => round($revenue, 2),
                    'tax' => round((float) $group->sum('tax_amount'), 2),
                    'service' => round((float) $group->sum('service_charge_amount'), 2),
                    'discount' => round((float) $group->sum('discount_amount'), 2),
                    'net_revenue' => round($revenue, 2),
                ];
            })
            ->sortBy('date')
            ->values();
    }
}

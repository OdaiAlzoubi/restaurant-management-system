<?php

namespace App\Domains\Reporting\Jobs;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Reporting\Models\DailySalesSummary;
use App\Domains\Restaurant\Models\Branch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class GenerateDailySalesSummaryJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public ?Carbon $forDate = null)
    {
    }

    public function handle(): void
    {
        $date = ($this->forDate ?? Carbon::yesterday())->toDateString();

        $branches = Branch::query()->pluck('id', 'restaurant_id');

        foreach ($branches as $restaurantId => $branchId) {
            $this->generateForBranch($restaurantId, $branchId, $date);
        }
    }

    private function generateForBranch(int $restaurantId, int $branchId, string $date): void
    {
        $orders = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('status', OrderStatus::Completed->value)
            ->whereDate('created_at', $date)
            ->get();

        DailySalesSummary::updateOrCreate(
            [
                'restaurant_id' => $restaurantId,
                'branch_id' => $branchId,
                'summary_date' => $date,
            ],
            [
                'order_count' => $orders->count(),
                'completed_order_count' => $orders->count(),
                'gross_revenue' => (float) $orders->sum('total_amount'),
                'tax_collected' => (float) $orders->sum('tax_amount'),
                'service_charge_collected' => (float) $orders->sum('service_charge_amount'),
                'discount_given' => (float) $orders->sum('discount_amount'),
                'net_revenue' => round((float) $orders->sum('total_amount'), 2),
            ]
        );
    }
}
<?php

namespace App\Domains\Reporting\Http\Controllers;

use App\Domains\Reporting\Services\SalesReportService;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    public function __construct(private SalesReportService $sales)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('view-reports');

        $restaurant = $this->resolveRestaurant($request->user());
        $user = $request->user();

        $from = Carbon::parse($request->input('from', Carbon::today()->subDays(6)->toDateString()));
        $to = Carbon::parse($request->input('to', Carbon::today()->toDateString()));

        $branchId = $user->branch_id
            ?? ($request->filled('branch') ? (int) $request->input('branch') : null);

        $rows = $this->sales->salesBetween($restaurant->id, $branchId, $from, $to);

        return view('reporting.sales', [
            'rows' => $rows,
            'totals' => [
                'orders' => $rows->sum('order_count'),
                'gross' => round($rows->sum('gross_revenue'), 2),
                'tax' => round($rows->sum('tax'), 2),
                'service' => round($rows->sum('service'), 2),
                'discount' => round($rows->sum('discount'), 2),
            ],
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => Branch::query()
                ->where('restaurant_id', $restaurant->id)
                ->orderBy('id')
                ->get(['id', 'name']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('view-reports');

        $restaurant = $this->resolveRestaurant($request->user());
        $user = $request->user();

        $from = Carbon::parse($request->input('from', Carbon::today()->subDays(6)->toDateString()));
        $to = Carbon::parse($request->input('to', Carbon::today()->toDateString()));

        $branchId = $user->branch_id
            ?? ($request->filled('branch') ? (int) $request->input('branch') : null);

        $rows = $this->sales->salesBetween($restaurant->id, $branchId, $from, $to);

        $filename = 'sales-report-'.$from->toDateString().'-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Date', 'Orders', 'Gross revenue', 'Tax', 'Service charge', 'Discount', 'Net revenue']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['date'],
                    $row['order_count'],
                    number_format($row['gross_revenue'], 2),
                    number_format($row['tax'], 2),
                    number_format($row['service'], 2),
                    number_format($row['discount'], 2),
                    number_format($row['net_revenue'], 2),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function resolveRestaurant($user): Restaurant
    {
        $restaurantId = $user->restaurant_id;

        return Restaurant::query()
            ->when($restaurantId !== null, fn ($q) => $q->whereKey($restaurantId))
            ->orderBy('id')
            ->firstOrFail();
    }
}
<?php

namespace App\Domains\Reporting\Http\Controllers;

use App\Domains\Reporting\Services\DashboardMetricsService;
use App\Domains\Reporting\Services\PopularItemsService;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardMetricsService $metrics,
        private PopularItemsService $popular,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('view-reports');

        $restaurant = $this->resolveRestaurant($request->user());
        $branchId = $request->user()->branch_id;

        $metrics = $this->metrics->forRestaurant($restaurant->id, $branchId);

        $popular = $this->popular->topItems(
            $restaurant->id,
            $branchId,
            Carbon::today()->subDays(6)->startOfDay(),
            Carbon::today()->endOfDay(),
            limit: 5,
        );

        return view('reporting.dashboard', [
            'metrics' => $metrics,
            'popular' => $popular,
        ]);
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
<?php

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Actions\AddItemsToOrderAction;
use App\Domains\Orders\Actions\ServeOrderAction;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\Http\Requests\WaiterOrderRequest;
use App\Domains\Orders\Models\Order;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WaiterDashboardController extends Controller
{
    public function __construct(
        private AddItemsToOrderAction $addItems,
        private ServeOrderAction $serve,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Order::class);

        $restaurantId = $this->resolveRestaurant(Auth::user())->id;

        return view('waiter.dashboard', [
            'tables' => $this->tablesForUser(Auth::user()),
            'menuItems' => MenuItem::query()
                ->where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->where('is_available', true)
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->orderBy('name->en')
                ->get(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $tables = $this->tablesForUser($request->user())->map(function (DiningTable $table) {
            $active = $table->activeOrder();

            return [
                'id' => $table->id,
                'label' => $table->label,
                'table_number' => $table->table_number,
                'status' => $table->status,
                'seats_count' => $table->seats_count,
                'active_order' => $active ? [
                    'id' => $active->id,
                    'order_number' => $active->order_number,
                    'status' => $active->status->value,
                    'status_label' => $active->status->label(),
                    'total_amount' => $active->total_amount,
                    'items_count' => $active->items_count,
                ] : null,
            ];
        });

        return response()->json(['tables' => $tables->values()]);
    }

    public function placeOrder(WaiterOrderRequest $request, DiningTable $table)
    {
        $this->authorize('placeStaffOrder', Order::class);

        $user = $request->user();

        if (($user->restaurant_id !== null && $user->restaurant_id !== $table->restaurant_id)
            || ($user->branch_id !== null && $user->branch_id !== $table->branch_id)) {
            abort(403);
        }

        $items = array_map(fn (array $item) => OrderItemDTO::fromArray($item), $request->input('items'));

        $order = $this->addItems->place($table, $items, $request->user(), $request->string('notes')->toString() ?: null);

        return $request->expectsJson()
            ? response()->json(['order_number' => $order->order_number], 201)
            : back()->with('status', __('Order :number placed.', ['number' => $order->order_number]));
    }

    public function serve(Request $request, Order $order)
    {
        $this->authorize('markServed', $order);

        $this->serve->serve($order, $request->user());

        return $request->expectsJson()
            ? response()->json(['status' => $order->refresh()->status->value])
            : back()->with('status', 'Order served.');
    }

    private function tablesForUser($user)
    {
        $restaurant = $this->resolveRestaurant($user);

        $branchId = $user->branch_id ?? $restaurant->branches()->orderBy('id')->value('id');

        return DiningTable::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('branch_id', $branchId)
            ->orderBy('table_number')
            ->get();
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

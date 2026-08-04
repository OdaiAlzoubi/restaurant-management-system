<?php

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Orders\Actions\AcceptOrderAction;
use App\Domains\Orders\Actions\MarkItemReadyAction;
use App\Domains\Orders\Actions\MarkOrderPreparingAction;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Services\KitchenQueueService;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KitchenBoardController extends Controller
{
    public function __construct(
        private KitchenQueueService $queue,
        private AcceptOrderAction $accept,
        private MarkOrderPreparingAction $prepare,
        private MarkItemReadyAction $itemReady,
    ) {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Order::class);

        return view('kitchen.board', [
            'queue' => $this->queueForUser(Auth::user()),
            'restaurant' => $this->resolveRestaurant(Auth::user()),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        return response()->json([
            'queue' => $this->queueForUser($request->user())->map(fn (array $row) => [
                'id' => $row['order']->id,
                'order_number' => $row['order']->order_number,
                'table_label' => $row['order']->table?->label ?? '—',
                'status' => $row['order']->status->value,
                'waiting_minutes' => $row['waiting_minutes'],
                'urgency' => $row['urgency'],
                'priority' => $row['priority'],
                'all_items_ready' => $row['all_items_ready'],
                'placed_at' => $row['order']->created_at?->toIso8601String(),
                'items' => $row['order']->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->nameIn('en'),
                    'quantity' => $item->quantity,
                    'notes' => $item->notes,
                    'status' => $item->item_status->value,
                ])->values(),
            ])->values(),
        ]);
    }

    public function accept(Request $request, Order $order)
    {
        $this->authorize('accept', $order);

        $this->accept->accept($order, $request->user());

        return $this->respond($request, 'Order accepted.');
    }

    public function prepare(Request $request, Order $order)
    {
        $this->authorize('markPreparing', $order);

        $this->prepare->markPreparing($order, $request->user());

        return $this->respond($request, 'Order moved to preparing.');
    }

    public function markItemReady(Request $request, Order $order, OrderItem $item)
    {
        $this->authorize('markItemReady', $order);

        $updated = $this->itemReady->markReady($item, $request->user());

        return $this->respond($request, $updated->status === 'ready' ? 'Order ready.' : 'Item marked ready.');
    }

    private function queueForUser($user)
    {
        $restaurant = $this->resolveRestaurant($user);

        $queue = $this->queue->queueForRestaurant($restaurant->id);

        if ($user->branch_id !== null) {
            $queue = $queue->filter(fn (array $row) => $row['order']->branch_id === $user->branch_id)->values();
        }

        return $queue;
    }

    private function resolveRestaurant($user): Restaurant
    {
        $restaurantId = $user->restaurant_id;

        return Restaurant::query()
            ->when($restaurantId !== null, fn ($q) => $q->whereKey($restaurantId))
            ->orderBy('id')
            ->firstOrFail();
    }

    private function respond(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }
}

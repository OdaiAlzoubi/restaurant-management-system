<?php

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Orders\Actions\PlaceOrderAction;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\DTOs\PlaceOrderDTO;
use App\Domains\Orders\Enums\PlacedBy;
use App\Domains\Orders\Exceptions\CannotPlaceOrderException;
use App\Domains\Orders\Http\Requests\PlaceOrderRequest;
use App\Domains\Orders\Models\Order;
use App\Domains\QrSession\Actions\ValidateQrSessionAction;
use App\Domains\QrSession\Exceptions\InvalidQrSessionException;
use App\Domains\QrSession\Exceptions\QrSessionClosedException;
use App\Domains\QrSession\Exceptions\QrSessionExpiredException;
use App\Domains\QrSession\Models\QrSession;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Redirect;

class CustomerOrderController extends Controller
{
    public function __construct(
        private PlaceOrderAction $placeAction,
        private ValidateQrSessionAction $validateSession,
    ) {}

    public function store(PlaceOrderRequest $request)
    {
        $session = $this->sessionFromCookie($request);

        if ($session === null) {
            return $this->sessionExpired();
        }

        $items = array_map(
            fn (array $item) => OrderItemDTO::fromArray($item),
            $request->input('items'),
        );

        $dto = new PlaceOrderDTO(
            items: $items,
            qrSessionId: $session->id,
            placedBy: PlacedBy::Customer,
            notes: $request->string('notes')->toString() ?: null,
        );

        try {
            $order = $this->placeAction->place($session->table()->firstOrFail(), $dto);
        } catch (CannotPlaceOrderException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['order' => $e->getMessage()]);
        }

        $payload = [
            'order_number' => $order->order_number,
            'url' => route('orders.track', $order),
        ];

        return $request->expectsJson()
            ? response()->json($payload, 201)
            : Redirect::route('orders.track', $order)->with('status', __('Order :number placed.', ['number' => $order->order_number]));
    }

    public function track(Order $order)
    {
        $session = $this->sessionFromCookie(request());

        if ($session === null || $order->dining_table_id !== $session->dining_table_id) {
            abort(404);
        }

        return view('orders.track', ['order' => $order->load(['items'])]);
    }

    public function status(Order $order)
    {
        $session = $this->sessionFromCookie(request());

        if ($session === null || $order->dining_table_id !== $session->dining_table_id) {
            abort(404);
        }

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'placed_at' => $order->created_at?->toIso8601String(),
            'total_amount' => $order->total_amount,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->nameIn('en'),
                'quantity' => $item->quantity,
                'status' => $item->item_status->value,
            ]),
        ]);
    }

    private function sessionFromCookie($request): ?QrSession
    {
        $token = $request->cookie(QrSession::SESSION_COOKIE);

        if (! is_string($token)) {
            return null;
        }

        try {
            return $this->validateSession->execute($token);
        } catch (InvalidQrSessionException|QrSessionExpiredException|QrSessionClosedException) {
            return null;
        }
    }

    private function sessionExpired()
    {
        return Redirect::route('session.expired');
    }
}

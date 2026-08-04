<?php

namespace App\Domains\Payment\Http\Controllers;

use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Exceptions\CannotPayOrderException;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashierPaymentController extends Controller
{
    public function __construct(private RecordPaymentAction $record)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('record-payment');

        $user = $request->user();
        $restaurant = $this->resolveRestaurant($user);

        $orders = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->when($user->branch_id !== null, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->whereIn('status', ['served'])
            ->with(['table', 'items'])
            ->orderByDesc('updated_at')
            ->get();

        return view('payment.cashier', ['orders' => $orders]);
    }

    public function store(Request $request, Order $order)
    {
        $this->authorize('record-payment');

        $user = $request->user();

        if (($user->restaurant_id !== null && $user->restaurant_id !== $order->restaurant_id)
            || ($user->branch_id !== null && $user->branch_id !== $order->branch_id)) {
            abort(403);
        }

        $validated = $request->validate([
            'method' => ['required', 'string', Rule::in(PaymentMethod::cases())],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payment = $this->record->record(new PaymentDTO(
                order: $order,
                method: PaymentMethod::from($validated['method']),
                cashierId: $user->id,
                note: $validated['note'] ?? null,
            ));
        } catch (CannotPayOrderException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route('cashier.invoice.show', $payment->order_id)
            ->with('status', 'Payment recorded.');
    }

    public function resolveRestaurant($user): Restaurant
    {
        $restaurantId = $user->restaurant_id;

        return Restaurant::query()
            ->when($restaurantId !== null, fn ($q) => $q->whereKey($restaurantId))
            ->orderBy('id')
            ->firstOrFail();
    }
}
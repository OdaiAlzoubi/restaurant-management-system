<?php

namespace App\Domains\Payment\Http\Controllers;

use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Models\Payment;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function show(Order $order): View
    {
        $this->authorize('view-invoice');

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('status', 'completed')
            ->latest('id')
            ->first();

        if ($payment === null) {
            abort(404, 'No completed payment for this order.');
        }

        $order->load(['items', 'restaurant', 'branch', 'table']);

        return view('payment.invoice', [
            'order' => $order,
            'payment' => $payment,
        ]);
    }
}

<?php

namespace App\Domains\Payment\Events;

use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly Payment $payment,
        public readonly Order $order,
    ) {
    }
}
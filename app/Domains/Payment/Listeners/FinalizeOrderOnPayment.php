<?php

namespace App\Domains\Payment\Listeners;

use App\Domains\Orders\Actions\TransitionOrderStatusAction;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Payment\Events\PaymentCompleted;

class FinalizeOrderOnPayment
{
    public function __construct(private TransitionOrderStatusAction $transition)
    {
    }

    public function handle(PaymentCompleted $event): void
    {
        $order = $event->order;

        if (in_array($order->status, [OrderStatus::Served, OrderStatus::Ready, OrderStatus::Preparing], true)) {
            $this->transition->transition($order, OrderStatus::Completed, $event->payment->cashier, true);
        }
    }
}
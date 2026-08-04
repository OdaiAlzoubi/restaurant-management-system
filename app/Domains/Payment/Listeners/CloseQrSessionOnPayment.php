<?php

namespace App\Domains\Payment\Listeners;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use App\Domains\Payment\Events\PaymentCompleted;
use App\Domains\QrSession\Actions\CloseQrSessionAction;
use App\Domains\QrSession\Models\QrSession;

class CloseQrSessionOnPayment
{
    public function __construct(
        private CloseQrSessionAction $closeSession,
        private OrderRepositoryInterface $orders,
    ) {
    }

    public function handle(PaymentCompleted $event): void
    {
        $order = $event->order;

        $session = QrSession::query()
            ->where('dining_table_id', $order->dining_table_id)
            ->where('status', QrSession::STATUS_ACTIVE)
            ->latest('id')
            ->first();

        if ($session !== null) {
            $this->closeSession->close($session);
        }

        $stillActive = $this->orders->ordersForTable($order->dining_table_id)
            ->contains(fn (Order $o) => $o->id !== $order->id && in_array($o->status, [
                OrderStatus::Pending->value,
                OrderStatus::Accepted->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ], true));

        if (! $stillActive) {
            $order->table()->update(['status' => 'available']);
        }
    }
}
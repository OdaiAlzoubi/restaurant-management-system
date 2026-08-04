<?php

namespace App\Domains\Payment\Listeners;

use App\Domains\Payment\Events\PaymentCompleted;
use App\Shared\Services\AuditLogService;

class LogPaymentAuditListener
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    public function handle(PaymentCompleted $event): void
    {
        $this->auditLogService->record(
            'payment.completed',
            $event->payment,
            null,
            [
                'method' => $event->payment->method->value,
                'amount' => (string) $event->payment->amount,
                'order_id' => $event->order->id,
                'reference' => $event->payment->reference,
            ],
            $event->payment->cashier,
        );
    }
}
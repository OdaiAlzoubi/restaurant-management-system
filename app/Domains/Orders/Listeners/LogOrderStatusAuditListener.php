<?php

namespace App\Domains\Orders\Listeners;

use App\Domains\Orders\Events\OrderStatusChanged;
use App\Shared\Services\AuditLogService;

class LogOrderStatusAuditListener
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    public function handle(OrderStatusChanged $event): void
    {
        $this->auditLogService->record(
            'order.status_changed',
            $event->order,
            ['status' => $event->from->value],
            ['status' => $event->to->value],
            $event->actor,
        );
    }
}
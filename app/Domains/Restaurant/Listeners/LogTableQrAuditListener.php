<?php

namespace App\Domains\Restaurant\Listeners;

use App\Domains\Restaurant\Events\TableQrRegenerated;
use App\Shared\Services\AuditLogService;

class LogTableQrAuditListener
{
    public function __construct(private AuditLogService $auditLogService) {}

    public function handle(TableQrRegenerated $event): void
    {
        $this->auditLogService->record(
            'table.qr_regenerated',
            $event->table,
            null,
            [
                'branch_id' => $event->table->branch_id,
                'label' => $event->table->label,
                'previous_token_hash' => $event->previousTokenHash,
            ],
            $event->actor,
        );
    }
}

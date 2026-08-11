<?php

namespace App\Domains\Auth\Listeners;

use App\Domains\Auth\Events\StaffAccountCreated;
use App\Shared\Services\AuditLogService;

class LogStaffAuditListener
{
    public function __construct(private AuditLogService $auditLogService) {}

    public function handle(StaffAccountCreated $event): void
    {
        $this->auditLogService->record(
            'user.created',
            $event->user,
            null,
            ['name' => $event->user->name, 'email' => $event->user->email, 'role' => $event->user->getRoleNames()->first()],
            $event->actor,
        );
    }
}

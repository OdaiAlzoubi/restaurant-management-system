<?php

namespace App\Domains\Auth\Listeners;

use App\Domains\Auth\Events\UserStatusChanged;
use App\Shared\Services\AuditLogService;

class LogUserStatusAuditListener
{
    public function __construct(private AuditLogService $auditLogService) {}

    public function handle(UserStatusChanged $event): void
    {
        $this->auditLogService->record(
            $event->isActive ? 'user.activated' : 'user.deactivated',
            $event->user,
            ['is_active' => ! $event->isActive],
            ['is_active' => $event->isActive],
            $event->actor,
        );
    }
}

<?php

namespace App\Domains\Auth\Listeners;

use App\Domains\Auth\Events\UserRoleChanged;
use App\Shared\Services\AuditLogService;

class LogUserRoleAuditListener
{
    public function __construct(private AuditLogService $auditLogService) {}

    public function handle(UserRoleChanged $event): void
    {
        $action = $event->newRole ? 'user.role_assigned' : 'user.role_revoked';

        $this->auditLogService->record(
            $action,
            $event->user,
            $event->oldRole ? ['role' => $event->oldRole] : null,
            $event->newRole ? ['role' => $event->newRole] : null,
            $event->actor,
        );
    }
}

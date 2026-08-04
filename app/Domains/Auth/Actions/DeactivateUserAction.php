<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Repositories\UserRepositoryInterface;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use App\Shared\Services\AuditLogService;

class DeactivateUserAction
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuditLogService $auditLogService,
    ) {
    }

    public function deactivate(User $target, User $actor): void
    {
        if ($target->is($actor)) {
            throw new DomainException('You cannot deactivate your own account.');
        }

        if (RoleHierarchy::rank($target) > RoleHierarchy::rank($actor)) {
            throw new DomainException('You cannot deactivate a user with a higher role.');
        }

        $this->users->update($target, ['is_active' => false]);

        $this->auditLogService->record(
            'user.deactivated',
            $target,
            ['is_active' => true],
            ['is_active' => false],
            $actor,
        );
    }
}
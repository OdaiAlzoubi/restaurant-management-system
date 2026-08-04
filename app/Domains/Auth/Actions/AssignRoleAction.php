<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Events\UserRoleChanged;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use Spatie\Permission\Models\Role;

class AssignRoleAction
{
    public function assign(User $user, string $role, User $actor): void
    {
        if ($user->is($actor)) {
            throw new DomainException('You cannot manage your own role.');
        }

        if (! RoleHierarchy::canAssign($actor, $role)) {
            throw new DomainException('You cannot assign a role at or above your own level.');
        }

        if (! Role::where('name', $role)->exists()) {
            throw new DomainException("Role [{$role}] does not exist.");
        }

        $oldRole = $user->roles->first()?->name;

        $user->syncRoles($role);
        $user->refresh();

        UserRoleChanged::dispatch($user, $oldRole, $role);
    }

    public function revoke(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new DomainException('You cannot manage your own role.');
        }

        $oldRole = $user->roles->first()?->name;

        if ($oldRole) {
            $user->removeRole($oldRole);
        }

        $user->refresh();

        UserRoleChanged::dispatch($user, $oldRole, null);
    }
}
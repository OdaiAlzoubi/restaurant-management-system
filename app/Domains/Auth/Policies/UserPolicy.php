<?php

namespace App\Domains\Auth\Policies;

use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionTo('manage-users');
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->hasPermissionTo('manage-users');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermissionTo('manage-users');
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->hasPermissionTo('manage-users');
    }

    public function deactivate(User $actor, User $user): bool
    {
        if (! $actor->hasPermissionTo('manage-users')) {
            return false;
        }

        if ($actor->is($user)) {
            return false;
        }

        return RoleHierarchy::rank($user) <= RoleHierarchy::rank($actor);
    }

    public function assignRole(User $actor, User $user, string $role): bool
    {
        if (! $actor->hasPermissionTo('manage-users')) {
            return false;
        }

        if ($actor->is($user)) {
            return false;
        }

        return RoleHierarchy::canAssign($actor, $role);
    }
}
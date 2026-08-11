<?php

namespace App\Domains\Auth\Policies;

use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('view-users');
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->can('view-users') && $this->inSameRestaurant($actor, $user);
    }

    public function create(User $actor): bool
    {
        return $actor->can('manage-users');
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->can('manage-users')
            && $this->inSameRestaurant($actor, $user)
            && RoleHierarchy::rank($user) <= RoleHierarchy::rank($actor);
    }

    public function updateStatus(User $actor, User $user): bool
    {
        if ($actor->id === $user->id) {
            return false;
        }

        if (! $actor->can('manage-users')) {
            return false;
        }

        if (! $this->inSameRestaurant($actor, $user)) {
            return false;
        }

        if (RoleHierarchy::rank($user) > RoleHierarchy::rank($actor)) {
            return false;
        }

        if ($user->hasRole('super_admin') && ! $actor->hasRole('super_admin')) {
            return false;
        }

        return true;
    }

    public function assignRole(User $actor, User $user, string $role): bool
    {
        if ($actor->id === $user->id) {
            return false;
        }

        if (! $actor->can('assign-roles')) {
            return false;
        }

        if (! $this->inSameRestaurant($actor, $user)) {
            return false;
        }

        return RoleHierarchy::canAssign($actor, $role);
    }

    public function deactivate(User $actor, User $user): bool
    {
        return $this->updateStatus($actor, $user);
    }

    private function inSameRestaurant(User $actor, User $user): bool
    {
        if ($actor->hasRole('super_admin')) {
            return true;
        }

        return $actor->restaurant_id === $user->restaurant_id;
    }
}

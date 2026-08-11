<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Events\UserRoleChanged;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AssignRoleAction
{
    public function assign(User $target, string $role, User $actor): void
    {
        if ($target->is($actor)) {
            throw new DomainException('You cannot manage your own role.');
        }

        if (! RoleHierarchy::canAssign($actor, $role)) {
            throw new DomainException('You cannot assign a role at or above your own level.');
        }

        if (! Role::where('name', $role)->exists()) {
            throw new DomainException("Role [{$role}] does not exist.");
        }

        if (! $this->inSameRestaurant($actor, $target)) {
            throw new DomainException('You cannot manage users outside your restaurant.');
        }

        DB::transaction(function () use ($target, $role, $actor) {
            $oldRole = $target->roles->first()?->name;

            $target->syncRoles($role);
            $target->refresh();

            UserRoleChanged::dispatch($target, $oldRole, $role, $actor);
        });
    }

    public function revoke(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new DomainException('You cannot manage your own role.');
        }

        if (! $this->inSameRestaurant($actor, $user)) {
            throw new DomainException('You cannot manage users outside your restaurant.');
        }

        DB::transaction(function () use ($user, $actor) {
            $oldRole = $user->roles->first()?->name;

            if ($oldRole) {
                $user->removeRole($oldRole);
            }

            $user->refresh();

            UserRoleChanged::dispatch($user, $oldRole, null, $actor);
        });
    }

    private function inSameRestaurant(User $actor, User $target): bool
    {
        if ($actor->hasRole('super_admin')) {
            return true;
        }

        return $actor->restaurant_id === $target->restaurant_id;
    }
}

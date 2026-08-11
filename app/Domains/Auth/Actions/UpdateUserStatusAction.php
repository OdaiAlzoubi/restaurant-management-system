<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Events\UserStatusChanged;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateUserStatusAction
{
    public function update(User $target, bool $active, User $actor): void
    {
        if ($target->is($actor)) {
            throw new DomainException('You cannot change your own account status.');
        }

        if (! $this->inSameRestaurant($actor, $target)) {
            throw new DomainException('You cannot manage users outside your restaurant.');
        }

        if (RoleHierarchy::rank($target) > RoleHierarchy::rank($actor)) {
            throw new DomainException('You cannot change the status of a user with a higher role.');
        }

        if ($target->hasRole('super_admin') && ! $actor->hasRole('super_admin')) {
            throw new DomainException('Only a super admin can change another super admin status.');
        }

        DB::transaction(function () use ($target, $active, $actor) {
            $target->forceFill(['is_active' => $active])->save();

            if (! $active) {
                DB::table('sessions')->where('user_id', $target->getKey())->delete();
            }

            UserStatusChanged::dispatch($target, $active, $actor);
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

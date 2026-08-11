<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\DTOs\RegisterStaffDTO;
use App\Domains\Auth\Events\StaffAccountCreated;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterStaffAction
{
    public function create(RegisterStaffDTO $dto, User $actor): User
    {
        if (! RoleHierarchy::canAssign($actor, $dto->role)) {
            throw new DomainException('You cannot assign a role at or above your own level.');
        }

        return DB::transaction(function () use ($dto, $actor) {
            $user = User::make([
                'name' => $dto->name,
                'email' => $dto->email,
                'phone' => $dto->phone,
                'locale' => $dto->locale,
                'restaurant_id' => $dto->restaurantId ?? ($actor->hasRole('super_admin') ? null : $actor->restaurant_id),
                'branch_id' => $dto->branchId,
            ]);

            $user->forceFill([
                'is_active' => true,
                'password' => Hash::make($dto->password),
                'password_changed_at' => null,
            ])->save();

            $user->assignRole($dto->role);

            StaffAccountCreated::dispatch($user, $actor);

            return $user;
        });
    }
}

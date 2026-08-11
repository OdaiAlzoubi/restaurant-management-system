<?php

use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;
use Spatie\Permission\Models\Role;

function actorWithRoles(array $roles): User
{
    $user = new User(['name' => 'A', 'email' => 'a@b.c']);
    $user->setRelation('roles', collect($roles)->map(
        fn (string $role) => Role::make(['name' => $role, 'guard_name' => 'web'])
    ));

    return $user;
}

it('ranks roles from highest to lowest', function () {
    expect(RoleHierarchy::RANK['super_admin'])->toBe(6)
        ->and(RoleHierarchy::RANK['admin'])->toBe(5)
        ->and(RoleHierarchy::RANK['kitchen_staff'])->toBe(1);
});

it('allows assigning any role for super_admin', function () {
    $actor = actorWithRoles(['super_admin']);

    expect(RoleHierarchy::canAssign($actor, 'super_admin'))->toBeTrue()
        ->and(RoleHierarchy::canAssign($actor, 'admin'))->toBeTrue()
        ->and(RoleHierarchy::canAssign($actor, 'kitchen_staff'))->toBeTrue();
});

it('prevents admins from assigning roles at or above their own level', function () {
    $actor = actorWithRoles(['admin']);

    expect(RoleHierarchy::canAssign($actor, 'admin'))->toBeFalse()
        ->and(RoleHierarchy::canAssign($actor, 'super_admin'))->toBeFalse()
        ->and(RoleHierarchy::canAssign($actor, 'manager'))->toBeTrue()
        ->and(RoleHierarchy::canAssign($actor, 'kitchen_staff'))->toBeTrue();
});

it('prevents low-tier roles from assigning anything', function () {
    foreach (['manager', 'cashier', 'waiter', 'kitchen_staff'] as $ownRole) {
        expect(RoleHierarchy::canAssign(actorWithRoles([$ownRole]), 'waiter'))->toBeFalse();
    }
});

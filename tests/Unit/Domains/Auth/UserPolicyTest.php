<?php

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
});

function policyUser(string $role, ?int $restaurantId = null): User
{
    $user = User::factory()->create(['restaurant_id' => $restaurantId]);
    $user->assignRole($role);

    return $user;
}

it('lets roles with view-users list the user index', function (string $role, bool $expected) {
    $actor = policyUser($role);

    expect($actor->can('viewAny', User::class))->toBe($expected);
})->with([
    'super_admin' => ['super_admin', true],
    'admin' => ['admin', true],
    'manager' => ['manager', false],
    'cashier' => ['cashier', false],
    'waiter' => ['waiter', false],
    'kitchen_staff' => ['kitchen_staff', false],
]);

it('lets roles with manage-users create staff', function (string $role, bool $expected) {
    $actor = policyUser($role);

    expect($actor->can('create', User::class))->toBe($expected);
})->with([
    'super_admin' => ['super_admin', true],
    'admin' => ['admin', true],
    'manager' => ['manager', false],
    'cashier' => ['cashier', false],
    'waiter' => ['waiter', false],
    'kitchen_staff' => ['kitchen_staff', false],
]);

it('scopes viewing a user to the same restaurant', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $peer = policyUser('waiter', $this->restaurantA->id);
    $foreign = policyUser('waiter', $this->restaurantB->id);

    expect($admin->can('view', $peer))->toBeTrue()
        ->and($admin->can('view', $foreign))->toBeFalse();
});

it('lets a super admin view users in any restaurant', function () {
    $super = policyUser('super_admin');
    $foreign = policyUser('waiter', $this->restaurantB->id);

    expect($super->can('view', $foreign))->toBeTrue();
});

it('lets an admin edit peers and lower roles in their restaurant', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $waiter = policyUser('waiter', $this->restaurantA->id);
    $peerAdmin = policyUser('admin', $this->restaurantA->id);

    expect($admin->can('update', $waiter))->toBeTrue()
        ->and($admin->can('update', $peerAdmin))->toBeTrue();
});

it('rejects editing a user whose role outranks the actor', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $super = policyUser('super_admin', $this->restaurantA->id);

    expect($admin->can('update', $super))->toBeFalse();
});

it('rejects editing a user from another restaurant', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $foreign = policyUser('waiter', $this->restaurantB->id);

    expect($admin->can('update', $foreign))->toBeFalse();
});

it('lets a super admin edit any user in any restaurant', function () {
    $super = policyUser('super_admin');
    $foreign = policyUser('admin', $this->restaurantB->id);

    expect($super->can('update', $foreign))->toBeTrue();
});

it('lets an admin change the status of peers and lower roles', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $manager = policyUser('manager', $this->restaurantA->id);
    $peerAdmin = policyUser('admin', $this->restaurantA->id);

    expect($admin->can('updateStatus', $manager))->toBeTrue()
        ->and($admin->can('updateStatus', $peerAdmin))->toBeTrue();
});

it('rejects changing the status of a user whose role outranks the actor', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $super = policyUser('super_admin', $this->restaurantA->id);

    expect($admin->can('updateStatus', $super))->toBeFalse();
});

it('rejects self deactivation', function () {
    $admin = policyUser('admin', $this->restaurantA->id);

    expect($admin->can('updateStatus', $admin))->toBeFalse()
        ->and($admin->can('deactivate', $admin))->toBeFalse();
});

it('rejects changing the status of a user from another restaurant', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $foreign = policyUser('waiter', $this->restaurantB->id);

    expect($admin->can('updateStatus', $foreign))->toBeFalse();
});

it('lets only a super admin change the status of a super admin', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $super = policyUser('super_admin', $this->restaurantA->id);
    $otherSuper = policyUser('super_admin', $this->restaurantB->id);

    expect($admin->can('updateStatus', $super))->toBeFalse()
        ->and($super->can('updateStatus', $otherSuper))->toBeTrue();
});

it('rejects status changes by roles without manage-users', function () {
    $waiter = policyUser('waiter', $this->restaurantA->id);
    $target = policyUser('manager', $this->restaurantA->id);

    expect($waiter->can('updateStatus', $target))->toBeFalse();
});

it('lets an admin assign the lower roles in their restaurant', function (string $role) {
    $admin = policyUser('admin', $this->restaurantA->id);
    $target = policyUser('waiter', $this->restaurantA->id);

    expect($admin->can('assignRole', [$target, $role]))->toBeTrue();
})->with([
    'manager' => ['manager'],
    'cashier' => ['cashier'],
    'waiter' => ['waiter'],
    'kitchen_staff' => ['kitchen_staff'],
]);

it('rejects an admin assigning roles at or above their own level', function (string $role) {
    $admin = policyUser('admin', $this->restaurantA->id);
    $target = policyUser('waiter', $this->restaurantA->id);

    expect($admin->can('assignRole', [$target, $role]))->toBeFalse();
})->with([
    'admin' => ['admin'],
    'super_admin' => ['super_admin'],
]);

it('lets a super admin assign any role', function (string $role) {
    $super = policyUser('super_admin');
    $target = policyUser('waiter', $this->restaurantA->id);

    expect($super->can('assignRole', [$target, $role]))->toBeTrue();
})->with([
    'super_admin' => ['super_admin'],
    'admin' => ['admin'],
    'manager' => ['manager'],
    'cashier' => ['cashier'],
    'waiter' => ['waiter'],
    'kitchen_staff' => ['kitchen_staff'],
]);

it('rejects assigning a role to yourself', function () {
    $admin = policyUser('admin', $this->restaurantA->id);

    expect($admin->can('assignRole', [$admin, 'manager']))->toBeFalse();
});

it('rejects assigning a role to a user from another restaurant', function () {
    $admin = policyUser('admin', $this->restaurantA->id);
    $foreign = policyUser('waiter', $this->restaurantB->id);

    expect($admin->can('assignRole', [$foreign, 'manager']))->toBeFalse();
});

it('rejects role assignment by roles without assign-roles', function () {
    $manager = policyUser('manager', $this->restaurantA->id);
    $target = policyUser('waiter', $this->restaurantA->id);

    expect($manager->can('assignRole', [$target, 'waiter']))->toBeFalse();
});

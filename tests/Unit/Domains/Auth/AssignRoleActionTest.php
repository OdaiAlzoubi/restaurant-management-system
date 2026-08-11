<?php

use App\Domains\Auth\Actions\AssignRoleAction;
use App\Domains\Auth\Events\UserRoleChanged;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Event::fake([UserRoleChanged::class]);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
});

function assignRoleTarget(string $role, ?int $restaurantId = null): User
{
    $user = User::factory()->create(['restaurant_id' => $restaurantId]);
    $user->assignRole($role);

    return $user;
}

it('lets a super admin assign any role', function (string $role) {
    $super = assignRoleTarget('super_admin');
    $target = assignRoleTarget('waiter', $this->restaurantA->id);

    app(AssignRoleAction::class)->assign($target, $role, $super);

    expect($target->fresh()->hasRole($role))->toBeTrue()
        ->and($target->fresh()->roles()->count())->toBe(1);

    Event::assertDispatched(UserRoleChanged::class, function (UserRoleChanged $event) use ($target, $super, $role) {
        return $event->user->is($target)
            && $event->oldRole === 'waiter'
            && $event->newRole === $role
            && $event->actor?->is($super);
    });
})->with([
    'super_admin' => ['super_admin'],
    'admin' => ['admin'],
    'manager' => ['manager'],
    'cashier' => ['cashier'],
    'waiter' => ['waiter'],
    'kitchen_staff' => ['kitchen_staff'],
]);

it('lets an admin assign the lower roles', function (string $role) {
    $admin = assignRoleTarget('admin', $this->restaurantA->id);
    $target = assignRoleTarget('waiter', $this->restaurantA->id);

    app(AssignRoleAction::class)->assign($target, $role, $admin);

    expect($target->fresh()->hasRole($role))->toBeTrue();
})->with([
    'manager' => ['manager'],
    'cashier' => ['cashier'],
    'waiter' => ['waiter'],
    'kitchen_staff' => ['kitchen_staff'],
]);

it('rejects out-of-matrix role grants', function (string $actorRole, string $role) {
    $actor = assignRoleTarget($actorRole, $this->restaurantA->id);
    $target = assignRoleTarget('waiter', $this->restaurantA->id);

    expect(fn () => app(AssignRoleAction::class)->assign($target, $role, $actor))
        ->toThrow(DomainException::class);

    expect($target->fresh()->hasRole('waiter'))->toBeTrue();

    Event::assertNotDispatched(UserRoleChanged::class);
})->with([
    'admin to admin' => ['admin', 'admin'],
    'admin to super_admin' => ['admin', 'super_admin'],
    'manager to anything' => ['manager', 'waiter'],
    'cashier to anything' => ['cashier', 'manager'],
    'waiter to anything' => ['waiter', 'kitchen_staff'],
    'kitchen_staff to anything' => ['kitchen_staff', 'waiter'],
]);

it('rejects assigning a role to yourself', function () {
    $admin = assignRoleTarget('admin', $this->restaurantA->id);

    expect(fn () => app(AssignRoleAction::class)->assign($admin, 'manager', $admin))
        ->toThrow(DomainException::class);

    Event::assertNotDispatched(UserRoleChanged::class);
});

it('rejects assigning a role to a user from another restaurant', function () {
    $admin = assignRoleTarget('admin', $this->restaurantA->id);
    $foreign = assignRoleTarget('waiter', $this->restaurantB->id);

    expect(fn () => app(AssignRoleAction::class)->assign($foreign, 'manager', $admin))
        ->toThrow(DomainException::class);

    expect($foreign->fresh()->hasRole('waiter'))->toBeTrue();
});

it('rejects assigning an unknown role', function () {
    $super = assignRoleTarget('super_admin');
    $target = assignRoleTarget('waiter', $this->restaurantA->id);

    expect(fn () => app(AssignRoleAction::class)->assign($target, 'pope', $super))
        ->toThrow(DomainException::class);
});

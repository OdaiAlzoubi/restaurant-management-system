<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
    $this->branchA = Branch::factory()->forRestaurant($this->restaurantA)->create();
    $this->branchB = Branch::factory()->forRestaurant($this->restaurantB)->create();
});

function rmsBranchPolicyUser(string $role, ?int $restaurantId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => null,
    ]);
    $user->assignRole($role);

    return $user;
}

it('lets a restaurant-scoped admin manage branches of their own restaurant', function () {
    $admin = rmsBranchPolicyUser('admin', $this->restaurantA->id);

    expect($admin->can('viewAny', Branch::class))->toBeTrue()
        ->and($admin->can('view', $this->branchA))->toBeTrue()
        ->and($admin->can('update', $this->branchA))->toBeTrue()
        ->and($admin->can('updateStatus', $this->branchA))->toBeTrue()
        ->and($admin->can('create', Branch::class))->toBeTrue();
});

it('denies accessing branches of another restaurant', function () {
    $admin = rmsBranchPolicyUser('admin', $this->restaurantA->id);

    expect($admin->can('view', $this->branchB))->toBeFalse()
        ->and($admin->can('update', $this->branchB))->toBeFalse()
        ->and($admin->can('updateStatus', $this->branchB))->toBeFalse();
});

it('lets a super admin bypass branch scoping', function () {
    $super = rmsBranchPolicyUser('super_admin');

    expect($super->can('view', $this->branchB))->toBeTrue()
        ->and($super->can('update', $this->branchB))->toBeTrue();
});

it('denies branch management to roles without manage-branches', function (string $role) {
    $actor = rmsBranchPolicyUser($role, $this->restaurantA->id);

    expect($actor->can('viewAny', Branch::class))->toBeFalse()
        ->and($actor->can('view', $this->branchA))->toBeFalse()
        ->and($actor->can('create', Branch::class))->toBeFalse();
})->with(['manager', 'cashier', 'waiter', 'kitchen_staff']);

it('denies a null-restaurant user even with the admin role', function () {
    $admin = rmsBranchPolicyUser('admin');

    expect($admin->can('view', $this->branchA))->toBeFalse()
        ->and($admin->can('updateStatus', $this->branchA))->toBeFalse();
});

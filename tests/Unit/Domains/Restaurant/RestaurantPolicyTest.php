<?php

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
});

function rmsRestaurantPolicyUser(string $role, ?int $restaurantId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => null,
    ]);
    $user->assignRole($role);

    return $user;
}

it('lets a restaurant-scoped admin view and update their own restaurant', function () {
    $admin = rmsRestaurantPolicyUser('admin', $this->restaurantA->id);

    expect($admin->can('view', $this->restaurantA))->toBeTrue()
        ->and($admin->can('update', $this->restaurantA))->toBeTrue();
});

it('denies viewing or updating a restaurant from another scope', function () {
    $admin = rmsRestaurantPolicyUser('admin', $this->restaurantA->id);

    expect($admin->can('view', $this->restaurantB))->toBeFalse()
        ->and($admin->can('update', $this->restaurantB))->toBeFalse();
});

it('lets a super admin bypass the restaurant scope entirely', function () {
    $super = rmsRestaurantPolicyUser('super_admin');

    expect($super->can('view', $this->restaurantB))->toBeTrue()
        ->and($super->can('update', $this->restaurantB))->toBeTrue();
});

it('denies roles without the restaurant permissions even inside their scope', function (string $role) {
    $actor = rmsRestaurantPolicyUser($role, $this->restaurantA->id);

    expect($actor->can('view', $this->restaurantA))->toBeFalse()
        ->and($actor->can('update', $this->restaurantA))->toBeFalse();
})->with(['manager', 'cashier', 'waiter', 'kitchen_staff']);

it('denies a null-restaurant user even with the admin role', function () {
    $admin = rmsRestaurantPolicyUser('admin');

    expect($admin->can('view', $this->restaurantA))->toBeFalse()
        ->and($admin->can('update', $this->restaurantA))->toBeFalse();
});

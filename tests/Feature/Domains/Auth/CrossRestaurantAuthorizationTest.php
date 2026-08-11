<?php

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
});

function crossRestaurantUser(string $role, ?int $restaurantId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('only lists staff from the actor restaurant', function () {
    $admin = crossRestaurantUser('admin', $this->restaurantA->id);
    $local = crossRestaurantUser('waiter', $this->restaurantA->id);
    $foreign = crossRestaurantUser('waiter', $this->restaurantB->id);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($local->name)
        ->assertDontSee($foreign->name);
});

it('blocks viewing a user from another restaurant', function () {
    $admin = crossRestaurantUser('admin', $this->restaurantA->id);
    $foreign = crossRestaurantUser('waiter', $this->restaurantB->id);

    $this->actingAs($admin)
        ->get(route('admin.users.edit', $foreign))
        ->assertForbidden();
});

it('blocks updating a user from another restaurant', function () {
    $admin = crossRestaurantUser('admin', $this->restaurantA->id);
    $foreign = crossRestaurantUser('waiter', $this->restaurantB->id);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $foreign), [
            'name' => 'Impostor',
        ])
        ->assertForbidden();

    expect($foreign->refresh()->name)->not->toBe('Impostor');
});

it('blocks deactivating a user from another restaurant', function () {
    $admin = crossRestaurantUser('admin', $this->restaurantA->id);
    $foreign = crossRestaurantUser('waiter', $this->restaurantB->id);

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->actingAs($admin)
        ->post(route('admin.users.deactivate', $foreign))
        ->assertForbidden();

    expect($foreign->refresh()->is_active)->toBeTrue();
});

it('blocks assigning a role to a user from another restaurant', function () {
    $admin = crossRestaurantUser('admin', $this->restaurantA->id);
    $foreign = crossRestaurantUser('waiter', $this->restaurantB->id);

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->actingAs($admin)
        ->put(route('admin.users.role.update', $foreign), ['role' => 'manager'])
        ->assertForbidden();

    expect($foreign->refresh()->hasRole('waiter'))->toBeTrue();
});

it('allows an admin to manage staff in their own restaurant', function () {
    $admin = crossRestaurantUser('admin', $this->restaurantA->id);
    $local = crossRestaurantUser('waiter', $this->restaurantA->id);

    $this->actingAs($admin)
        ->get(route('admin.users.edit', $local))
        ->assertOk();
});

it('lets a super admin manage users in any restaurant', function () {
    $super = crossRestaurantUser('super_admin');
    $foreign = crossRestaurantUser('waiter', $this->restaurantB->id);

    $this->actingAs($super)
        ->get(route('admin.users.edit', $foreign))
        ->assertOk();

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->actingAs($super)
        ->put(route('admin.users.role.update', $foreign), ['role' => 'manager'])
        ->assertRedirect(route('admin.users.index'));

    expect($foreign->refresh()->hasRole('manager'))->toBeTrue();

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->actingAs($super)
        ->post(route('admin.users.deactivate', $foreign))
        ->assertRedirect(route('admin.users.index'));

    expect($foreign->refresh()->is_active)->toBeFalse();
});

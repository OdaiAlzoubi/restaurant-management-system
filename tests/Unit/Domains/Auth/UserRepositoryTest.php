<?php

use App\Domains\Auth\Repositories\UserRepositoryInterface;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
});

function repoUser(?int $restaurantId = null, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['restaurant_id' => $restaurantId], $attributes));
    $user->assignRole('waiter');

    return $user;
}

it('finds a user by email', function () {
    $user = repoUser($this->restaurantA->id);

    expect(app(UserRepositoryInterface::class)->findByEmail($user->email)->is($user))->toBeTrue()
        ->and(app(UserRepositoryInterface::class)->findByEmail('nobody@rms.test'))->toBeNull();
});

it('paginates staff scoped to a restaurant', function () {
    repoUser($this->restaurantA->id);
    repoUser($this->restaurantA->id);
    repoUser($this->restaurantB->id);

    $inRestaurant = app(UserRepositoryInterface::class)->paginateForRestaurant($this->restaurantA->id);

    expect($inRestaurant)->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($inRestaurant->total())->toBe(2)
        ->and($inRestaurant->every(fn (User $user) => $user->restaurant_id === $this->restaurantA->id))->toBeTrue();

    $all = app(UserRepositoryInterface::class)->paginateForRestaurant(null);

    expect($all->total())->toBe(6);
});

it('filters paginated staff by is_active', function () {
    repoUser($this->restaurantA->id);
    $inactive = repoUser($this->restaurantA->id);
    $inactive->forceFill(['is_active' => false])->save();

    $active = app(UserRepositoryInterface::class)->paginateForRestaurant($this->restaurantA->id, ['is_active' => true]);

    expect($active->total())->toBe(1)
        ->and($active->first()->is($inactive))->toBeFalse();

    $allInactive = app(UserRepositoryInterface::class)->paginateForRestaurant($this->restaurantA->id, ['is_active' => false]);

    expect($allInactive->total())->toBe(1)
        ->and($allInactive->first()->is($inactive))->toBeTrue();
});

it('searches paginated staff by name or email', function () {
    repoUser($this->restaurantA->id, ['name' => 'Alice Cooper', 'email' => 'alice@rms.test']);
    repoUser($this->restaurantA->id, ['name' => 'Bob Marley', 'email' => 'bob@rms.test']);

    $byName = app(UserRepositoryInterface::class)->paginateForRestaurant($this->restaurantA->id, ['search' => 'Alice']);

    expect($byName->total())->toBe(1)
        ->and($byName->first()->name)->toBe('Alice Cooper');

    $byEmail = app(UserRepositoryInterface::class)->paginateForRestaurant($this->restaurantA->id, ['search' => 'bob@']);

    expect($byEmail->total())->toBe(1)
        ->and($byEmail->first()->name)->toBe('Bob Marley');
});

it('returns active staff as a scoped collection', function () {
    repoUser($this->restaurantA->id);
    repoUser($this->restaurantA->id);
    $inactive = repoUser($this->restaurantB->id);
    $inactive->forceFill(['is_active' => false])->save();

    $active = app(UserRepositoryInterface::class)->activeStaff($this->restaurantA->id);

    expect($active)->toBeInstanceOf(Collection::class)
        ->and($active->count())->toBe(2)
        ->and($active->every(fn (User $user) => $user->is_active && $user->restaurant_id === $this->restaurantA->id))->toBeTrue();

    $allActive = app(UserRepositoryInterface::class)->activeStaff();

    expect($allActive->count())->toBe(5);
});

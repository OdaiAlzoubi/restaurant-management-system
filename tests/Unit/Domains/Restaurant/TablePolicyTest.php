<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
    $this->branchA1 = Branch::factory()->forRestaurant($this->restaurantA)->create();
    $this->branchA2 = Branch::factory()->forRestaurant($this->restaurantA)->create();
    $this->branchB1 = Branch::factory()->forRestaurant($this->restaurantB)->create();
    $this->tableA1 = rmsTableForBranch($this->branchA1);
    $this->tableA2 = rmsTableForBranch($this->branchA2);
    $this->tableB1 = rmsTableForBranch($this->branchB1);
});

function rmsTablePolicyUser(string $role, ?int $restaurantId = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsTableForBranch(Branch $branch): DiningTable
{
    $table = DiningTable::factory()->make(['table_number' => (string) random_int(100, 900)]);
    $table->forceFill([
        'restaurant_id' => $branch->restaurant_id,
        'branch_id' => $branch->id,
        'qr_token' => (new TableQrTokenGenerator)->generate(),
    ])->save();

    return $table;
}

it('lets a restaurant-scoped admin manage tables of any branch in their restaurant', function () {
    $admin = rmsTablePolicyUser('admin', $this->restaurantA->id);

    expect($admin->can('viewAny', DiningTable::class))->toBeTrue()
        ->and($admin->can('view', $this->tableA1))->toBeTrue()
        ->and($admin->can('update', $this->tableA1))->toBeTrue()
        ->and($admin->can('updateStatus', $this->tableA1))->toBeTrue()
        ->and($admin->can('delete', $this->tableA1))->toBeTrue()
        ->and($admin->can('update', $this->tableA2))->toBeTrue();
});

it('denies table access across restaurants', function () {
    $admin = rmsTablePolicyUser('admin', $this->restaurantA->id);

    expect($admin->can('view', $this->tableB1))->toBeFalse()
        ->and($admin->can('update', $this->tableB1))->toBeFalse()
        ->and($admin->can('updateStatus', $this->tableB1))->toBeFalse();
});

it('applies the two-tier branch scope to branch-scoped managers', function () {
    $branchManager = rmsTablePolicyUser('manager', $this->restaurantA->id, $this->branchA1->id);

    expect($branchManager->can('update', $this->tableA1))->toBeTrue()
        ->and($branchManager->can('update', $this->tableA2))->toBeFalse()
        ->and($branchManager->can('create', [DiningTable::class, $this->branchA2]))->toBeFalse()
        ->and($branchManager->can('create', [DiningTable::class, $this->branchA1]))->toBeTrue();
});

it('lets a restaurant-scoped manager act on every branch of their restaurant', function () {
    $manager = rmsTablePolicyUser('manager', $this->restaurantA->id);

    expect($manager->can('update', $this->tableA1))->toBeTrue()
        ->and($manager->can('update', $this->tableA2))->toBeTrue()
        ->and($manager->can('create', [DiningTable::class, $this->branchA2]))->toBeTrue();
});

it('enforces the regenerate matrix with the two-tier scope', function () {
    $manager = rmsTablePolicyUser('manager', $this->restaurantA->id);
    $admin = rmsTablePolicyUser('admin', $this->restaurantA->id);
    $foreignAdmin = rmsTablePolicyUser('admin', $this->restaurantB->id);
    $super = rmsTablePolicyUser('super_admin');

    expect($manager->can('regenerate', $this->tableA1))->toBeFalse()
        ->and($admin->can('regenerate', $this->tableA1))->toBeTrue()
        ->and($admin->can('regenerate', $this->tableA2))->toBeTrue()
        ->and($foreignAdmin->can('regenerate', $this->tableA1))->toBeFalse()
        ->and($super->can('regenerate', $this->tableB1))->toBeTrue();
});

it('denies table management to roles without manage-tables', function (string $role) {
    $actor = rmsTablePolicyUser($role, $this->restaurantA->id, $this->branchA1->id);

    expect($actor->can('viewAny', DiningTable::class))->toBeFalse()
        ->and($actor->can('update', $this->tableA1))->toBeFalse();
})->with(['cashier', 'kitchen_staff']);

it('lets a waiter view the table list but never manage tables', function () {
    $waiter = rmsTablePolicyUser('waiter', $this->restaurantA->id, $this->branchA1->id);

    expect($waiter->can('viewAny', DiningTable::class))->toBeTrue()
        ->and($waiter->can('view', $this->tableA1))->toBeTrue()
        ->and($waiter->can('update', $this->tableA1))->toBeFalse()
        ->and($waiter->can('regenerate', $this->tableA1))->toBeFalse();
});

it('denies a null-restaurant user even with the admin role', function () {
    $admin = rmsTablePolicyUser('admin');

    expect($admin->can('view', $this->tableA1))->toBeFalse()
        ->and($admin->can('update', $this->tableA1))->toBeFalse()
        ->and($admin->can('regenerate', $this->tableA1))->toBeFalse();
});

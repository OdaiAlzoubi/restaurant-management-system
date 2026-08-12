<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
});

function rmsScopedUser(string $role, ?int $restaurantId = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('denies access to a branch from another restaurant with a guessed id', function () {
    $other = Restaurant::factory()->create();
    $otherBranch = Branch::factory()->forRestaurant($other)->create();
    $admin = rmsScopedUser('admin', Restaurant::first()->id);

    $this->actingAs($admin)
        ->get(route('admin.branches.edit', $otherBranch->id))
        ->assertStatus(403);

    $this->actingAs($admin)
        ->get(route('admin.branches.edit', $otherBranch))
        ->assertForbidden();
});

it('denies cross-restaurant table edits with a guessed id', function () {
    $other = Restaurant::factory()->create();
    $otherBranch = Branch::factory()->forRestaurant($other)->create();
    $otherTable = DiningTable::factory()->forBranch($otherBranch)->make();
    $otherTable->forceFill(['qr_token' => (new App\Domains\Restaurant\Services\TableQrTokenGenerator)->generate()])->save();

    $admin = rmsScopedUser('admin', Restaurant::first()->id);

    $this->actingAs($admin)
        ->patch(route('admin.tables.update', $otherTable->id), [
            'table_number' => '1',
            'seats_count' => 4,
            'status' => 'available',
        ])
        ->assertForbidden();
});

it('keeps a branch-scoped manager out of another branch of the same restaurant', function () {
    $branchA = Branch::first();
    $branchB = Branch::factory()->forRestaurant(Restaurant::first())->create(['code' => 'BRN-202']);
    $tableB = DiningTable::factory()->forBranch($branchB)->make();
    $tableB->forceFill(['qr_token' => (new App\Domains\Restaurant\Services\TableQrTokenGenerator)->generate()])->save();

    $branchManager = rmsScopedUser('manager', Restaurant::first()->id, $branchA->id);

    $this->actingAs($branchManager)
        ->patch(route('admin.tables.update', $tableB), [
            'table_number' => $tableB->table_number,
            'seats_count' => 4,
            'status' => 'available',
        ])
        ->assertForbidden();
});

it('lets a restaurant-scoped manager manage tables in any branch of their restaurant', function () {
    $branchB = Branch::factory()->forRestaurant(Restaurant::first())->create(['code' => 'BRN-203']);
    $tableB = DiningTable::factory()->forBranch($branchB)->make(['table_number' => '77']);
    $tableB->forceFill(['qr_token' => (new App\Domains\Restaurant\Services\TableQrTokenGenerator)->generate()])->save();

    $restaurantManager = rmsScopedUser('manager', Restaurant::first()->id);

    $this->actingAs($restaurantManager)
        ->patch(route('admin.tables.update', $tableB), [
            'table_number' => $tableB->table_number,
            'seats_count' => 8,
            'status' => 'available',
        ])
        ->assertRedirect(route('admin.tables.index', $tableB->branch_id));

    expect($tableB->refresh()->seats_count)->toBe(8);
});

it('denies qr regeneration for a branch-scoped admin on another branch', function () {
    $branchA = Branch::first();
    $branchB = Branch::factory()->forRestaurant(Restaurant::first())->create(['code' => 'BRN-204']);
    $tableB = DiningTable::factory()->forBranch($branchB)->make();
    $tableB->forceFill(['qr_token' => (new App\Domains\Restaurant\Services\TableQrTokenGenerator)->generate()])->save();

    $branchAdmin = rmsScopedUser('admin', Restaurant::first()->id, $branchA->id);

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->actingAs($branchAdmin)
        ->post(route('admin.tables.qr.regenerate', $tableB))
        ->assertForbidden();

    expect($tableB->refresh()->qr_token)->toBe($tableB->qr_token);
});
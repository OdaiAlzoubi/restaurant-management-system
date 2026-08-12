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

function rmsTableLifecycleUser(string $role, ?int $restaurantId = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('round-trips table status and status_reason through the update endpoint', function () {
    $admin = rmsTableLifecycleUser('admin', Restaurant::first()->id);
    $table = DiningTable::first();

    $this->actingAs($admin)
        ->patch(route('admin.tables.update', $table), [
            'table_number' => $table->table_number,
            'seats_count' => $table->seats_count,
            'status' => 'reserved',
            'status_reason' => 'VIP walk-in later',
        ])
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('reserved')
        ->and($table->status_reason)->toBe('VIP walk-in later');

    $this->actingAs($admin)
        ->patch(route('admin.tables.update', $table), [
            'table_number' => $table->table_number,
            'seats_count' => $table->seats_count,
            'status' => 'available',
        ])
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('available')
        ->and($table->status_reason)->toBe('VIP walk-in later');
});

it('activates a table through the endpoint and sets status to available', function () {
    $admin = rmsTableLifecycleUser('admin', Restaurant::first()->id);
    $table = DiningTable::first();
    $table->forceFill(['status' => 'inactive', 'status_reason' => 'Closed'])->save();

    $this->actingAs($admin)
        ->post(route('admin.tables.activate', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('available')
        ->and($table->status_reason)->toBe('Closed');
});

it('soft deletes tables while keeping the row and token intact', function () {
    $table = DiningTable::first();
    $id = $table->id;

    $table->delete();

    expect(DiningTable::find($id))->toBeNull()
        ->and(DiningTable::withTrashed()->find($id))->not->toBeNull()
        ->and(DiningTable::withTrashed()->find($id)->deleted_at)->not->toBeNull()
        ->and(strlen(DiningTable::withTrashed()->find($id)->qr_token))->toBe(48)
        ->and(DiningTable::where('id', $id)->exists())->toBeFalse();
});

it('soft deletes branches while keeping the row', function () {
    $branch = Branch::first();
    $id = $branch->id;

    $branch->delete();

    expect(Branch::find($id))->toBeNull()
        ->and(Branch::withTrashed()->find($id))->not->toBeNull()
        ->and(Branch::withTrashed()->find($id)->deleted_at)->not->toBeNull()
        ->and(Branch::where('id', $id)->exists())->toBeFalse();
});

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

function rmsQrEndpointUser(string $role, ?int $restaurantId = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('serves the svg preview to roles holding view-tables', function (string $role) {
    $restaurant = Restaurant::first();
    $branch = Branch::first();
    $table = DiningTable::first();

    $user = rmsQrEndpointUser($role, $restaurant->id, $branch->id);

    $response = $this->actingAs($user)->get(route('admin.tables.qr.preview', $table));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    expect(str_starts_with($response->getContent(), '<svg'))->toBeTrue();
})->with(['admin', 'waiter']);

it('serves the png download to roles holding view-tables', function (string $role) {
    $restaurant = Restaurant::first();
    $branch = Branch::first();
    $table = DiningTable::first();

    $user = rmsQrEndpointUser($role, $restaurant->id, $branch->id);

    $response = $this->actingAs($user)->get(route('admin.tables.qr.download', $table));

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('image/png')
        ->and($response->headers->get('content-disposition'))->toContain('attachment')
        ->and($response->headers->get('content-disposition'))->toContain('table-'.$table->id.'.png');
})->with(['admin', 'waiter']);

it('denies the qr endpoints to roles without view-tables', function (string $role) {
    $restaurant = Restaurant::first();
    $branch = Branch::first();
    $table = DiningTable::first();

    $user = rmsQrEndpointUser($role, $restaurant->id, $branch->id);

    $this->actingAs($user)->get(route('admin.tables.qr.preview', $table))->assertForbidden();
    $this->actingAs($user)->get(route('admin.tables.qr.download', $table))->assertForbidden();
})->with(['cashier', 'kitchen_staff']);

it('denies the qr endpoints to a user scoped to a different restaurant', function () {
    $other = Restaurant::factory()->create();
    $otherBranch = Branch::factory()->forRestaurant($other)->create();

    $admin = rmsQrEndpointUser('admin', $other->id, $otherBranch->id);
    $table = DiningTable::first();

    $this->actingAs($admin)->get(route('admin.tables.qr.preview', $table))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.tables.qr.download', $table))->assertForbidden();
});

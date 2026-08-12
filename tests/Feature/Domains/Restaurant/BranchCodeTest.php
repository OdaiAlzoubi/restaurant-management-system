<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
});

function rmsBranchCodeUser(string $role, ?int $restaurantId = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('normalizes branch codes to uppercase on create', function () {
    $super = rmsBranchCodeUser('super_admin');

    $this->actingAs($super)->post(route('admin.branches.store'), [
        'name' => ['en' => 'Riverside', 'ar' => 'ريفرسايد'],
        'code' => 'brnriv7',
    ])->assertRedirect(route('admin.branches.index'));

    expect(Branch::where('name->en', 'Riverside')->first()->code)->toBe('BRNRIV7');
});

it('rejects a duplicate code within the same restaurant through the form request', function () {
    $super = rmsBranchCodeUser('super_admin', Restaurant::first()->id);
    $this->actingAs($super);

    $this->post(route('admin.branches.store'), [
        'name' => ['en' => 'First Office', 'ar' => 'المكتب الأول'],
        'code' => 'BRN8001',
    ])->assertRedirect(route('admin.branches.index'));

    $this->post(route('admin.branches.store'), [
        'name' => ['en' => 'Clone Office', 'ar' => 'نسخة'],
        'code' => 'brn8001',
    ])->assertSessionHasErrors('code');
});

it('enforces the code unique constraint at the database level', function () {
    $branch = Branch::first();

    expect(fn () => Branch::factory()->forRestaurant($branch->restaurant)->create(['code' => $branch->code]))
        ->toThrow(QueryException::class);
});

it('allows the same code in a different restaurant at the database level', function () {
    $branch = Branch::first();
    $other = Restaurant::factory()->create();

    $branchB = Branch::factory()->forRestaurant($other)->create(['code' => $branch->code]);

    expect($branchB->code)->toBe($branch->code);
});

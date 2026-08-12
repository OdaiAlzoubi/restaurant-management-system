<?php

use App\Domains\Reporting\Models\AuditLog;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
});

function rmsAdminPanelUser(string $role): User
{
    $restaurant = Restaurant::first();
    $branch = Branch::first();

    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurant->id,
        'branch_id' => $branch->id,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsAdminPanelRestaurantPayload(): array
{
    return [
        'name' => ['en' => 'Demo Restaurant', 'ar' => 'مطعم تجريبي'],
        'currency_code' => 'SAR',
        'timezone' => 'UTC',
        'is_active' => true,
        'tax_rate' => '12.50',
        'service_charge_rate' => '7.00',
        'default_locale' => 'ar',
        'supported_locales' => ['en', 'ar'],
    ];
}

it('shows the restaurant settings form to an admin', function () {
    $admin = rmsAdminPanelUser('admin');

    $this->actingAs($admin)
        ->get(route('admin.restaurant.show'))
        ->assertOk()
        ->assertSee('Tax rate')
        ->assertSee('Service charge rate');
});

it('lets an admin update restaurant settings and records an audit entry', function () {
    $admin = rmsAdminPanelUser('admin');

    $this->actingAs($admin)
        ->patch(route('admin.restaurant.update'), rmsAdminPanelRestaurantPayload())
        ->assertRedirect(route('admin.restaurant.show'));

    $restaurant = Restaurant::first()->refresh();

    expect((float) $restaurant->tax_rate)->toBe(12.5)
        ->and((float) $restaurant->service_charge_rate)->toBe(7.0)
        ->and($restaurant->default_locale)->toBe('ar')
        ->and($restaurant->currency_code)->toBe('SAR');

    $log = AuditLog::where('action', 'restaurant.updated')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->old_values)->toHaveKeys(['tax_rate', 'currency_code'])
        ->and($log->new_values['tax_rate'])->toBe('12.50');
});

it('shows audit entries to an admin', function () {
    $admin = rmsAdminPanelUser('admin');

    $this->actingAs($admin)
        ->patch(route('admin.restaurant.update'), rmsAdminPanelRestaurantPayload());

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertSee('restaurant.updated')
        ->assertSee($admin->email);
});

it('denies non-admin roles the restaurant and audit screens', function (string $role) {
    $user = rmsAdminPanelUser($role);

    $this->actingAs($user)->get(route('admin.restaurant.show'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.audit-logs.index'))->assertForbidden();
})->with(['manager', 'cashier', 'waiter', 'kitchen_staff']);

it('lets only super_admin and admin manage restaurant settings', function (string $role, int $expected) {
    $user = rmsAdminPanelUser($role);

    $this->actingAs($user)->get(route('admin.restaurant.show'))->assertStatus($expected);
})->with([
    'super_admin' => ['super_admin', 200],
    'admin' => ['admin', 200],
    'manager' => ['manager', 403],
]);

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

it('shows the settings form to an admin', function () {
    $admin = rmsAdminPanelUser('admin');

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('Tax rate')
        ->assertSee('Service charge rate');
});

it('lets an admin update restaurant settings and records an audit entry', function () {
    $admin = rmsAdminPanelUser('admin');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'tax_rate' => '12.50',
            'service_charge_rate' => '7.00',
            'default_locale' => 'ar',
            'supported_locales' => ['en', 'ar'],
            'currency_code' => 'SAR',
        ])
        ->assertRedirect(route('admin.settings.index'));

    $restaurant = Restaurant::first()->refresh();

    expect((float) $restaurant->tax_rate)->toBe(12.5)
        ->and((float) $restaurant->service_charge_rate)->toBe(7.0)
        ->and($restaurant->default_locale)->toBe('ar')
        ->and($restaurant->currency_code)->toBe('SAR');

    $log = AuditLog::where('action', 'settings.updated')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->old_values)->toHaveKeys(['tax_rate', 'currency_code'])
        ->and($log->new_values['tax_rate'])->toBe('12.50');
});

it('shows audit entries to an admin', function () {
    $admin = rmsAdminPanelUser('admin');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'tax_rate' => '10.00',
            'service_charge_rate' => '5.00',
            'default_locale' => 'en',
            'supported_locales' => ['en'],
            'currency_code' => 'USD',
        ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertSee('settings.updated')
        ->assertSee($admin->email);
});

it('denies non-admin roles the settings and audit screens', function (string $role) {
    $user = rmsAdminPanelUser($role);

    $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.audit-logs.index'))->assertForbidden();
})->with(['manager', 'cashier', 'waiter', 'kitchen_staff']);

it('lets only super_admin and admin manage settings', function (string $role, int $expected) {
    $user = rmsAdminPanelUser($role);

    $this->actingAs($user)->get(route('admin.settings.index'))->assertStatus($expected);
})->with([
    'super_admin' => ['super_admin', 200],
    'admin' => ['admin', 200],
    'manager' => ['manager', 403],
]);

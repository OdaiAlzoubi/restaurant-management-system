<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
});

function rmsMatrixUser(string $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => Restaurant::first()->id,
        'branch_id' => Branch::first()->id,
    ]);
    $user->assignRole($role);

    return $user;
}

it('enforces the role permission matrix on every protected area', function (string $routeName, array $expected) {
    foreach ($expected as $role => $status) {
        $user = rmsMatrixUser($role);

        $this->actingAs($user)->get(route($routeName))->assertStatus($status);
    }
})->with([
    'dashboard' => ['dashboard', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 200,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'reports_dashboard' => ['reports.dashboard', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 200,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'reports_sales' => ['reports.sales', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 200,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'kitchen_board' => ['kitchen.board', [
        'super_admin' => 200, 'admin' => 403, 'manager' => 200,
        'cashier' => 200, 'waiter' => 200, 'kitchen_staff' => 200,
    ]],
    'waiter_dashboard' => ['waiter.dashboard', [
        'super_admin' => 200, 'admin' => 403, 'manager' => 200,
        'cashier' => 200, 'waiter' => 200, 'kitchen_staff' => 200,
    ]],
    'cashier_payment' => ['cashier.payment.index', [
        'super_admin' => 200, 'admin' => 403, 'manager' => 403,
        'cashier' => 200, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'admin_users' => ['admin.users.index', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 403,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'admin_branches' => ['admin.branches.index', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 403,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'admin_restaurant' => ['admin.restaurant.show', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 403,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
    'admin_audit_logs' => ['admin.audit-logs.index', [
        'super_admin' => 200, 'admin' => 200, 'manager' => 403,
        'cashier' => 403, 'waiter' => 403, 'kitchen_staff' => 403,
    ]],
]);

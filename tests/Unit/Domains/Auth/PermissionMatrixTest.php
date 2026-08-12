<?php

use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function matrixPermissionUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

dataset('permission_matrix', function () {
    $matrix = [
        'view-users' => ['admin' => true],
        'manage-users' => ['admin' => true],
        'assign-roles' => ['admin' => true],
        'view-restaurant' => ['admin' => true],
        'manage-restaurant' => ['admin' => true],
        'manage-branches' => ['admin' => true],
        'view-tables' => ['admin' => true, 'manager' => true, 'waiter' => true],
        'manage-tables' => ['admin' => true, 'manager' => true],
        'regenerate-table-qr' => ['admin' => true],
        'view-menu' => ['admin' => true, 'manager' => true, 'waiter' => true, 'kitchen_staff' => true],
        'manage-menu' => ['admin' => true, 'manager' => true],
        'view-orders' => ['manager' => true, 'cashier' => true, 'waiter' => true, 'kitchen_staff' => true],
        'create-orders' => ['waiter' => true],
        'update-orders' => ['manager' => true, 'waiter' => true, 'kitchen_staff' => true],
        'cancel-orders' => ['manager' => true],
        'record-payment' => ['cashier' => true],
        'view-reports' => ['admin' => true, 'manager' => true],
        'manage-settings' => ['admin' => true],
        'update-order-status' => ['manager' => true, 'waiter' => true, 'kitchen_staff' => true],
        'view-invoice' => ['cashier' => true],
        'view-audit-logs' => ['admin' => true],
        'manage-roles' => [],
    ];

    $cases = [];

    foreach ($matrix as $permission => $grants) {
        foreach (RoleHierarchy::ROLES as $role) {
            $expected = $role === 'super_admin' || ($grants[$role] ?? false);
            $cases["{$role} | {$permission}"] = [$role, $permission, $expected];
        }
    }

    return $cases;
});

it('grants exactly the documented role-permission matrix', function (string $role, string $permission, bool $expected) {
    $user = matrixPermissionUser($role);

    expect($user->can($permission))->toBe($expected);
})->with('permission_matrix');

it('grants the operational orphan permissions exactly once each', function (string $permission, array $grants) {
    foreach (RoleHierarchy::ROLES as $role) {
        $user = matrixPermissionUser($role);

        expect($user->can($permission))->toBe($role === 'super_admin' || ($grants[$role] ?? false));
    }
})->with([
    'update-order-status' => ['update-order-status', ['manager' => true, 'waiter' => true, 'kitchen_staff' => true]],
    'view-invoice' => ['view-invoice', ['cashier' => true]],
    'view-audit-logs' => ['view-audit-logs', ['admin' => true]],
    'manage-roles' => ['manage-roles', []],
]);

it('seeds the full catalog without touching super_admin authority', function () {
    expect(Permission::count())->toBe(22);

    $super = matrixPermissionUser('super_admin');

    expect($super->getAllPermissions()->count())->toBe(0);
});

it('gives super_admin the bypass for every seeded permission', function (string $permission) {
    $super = matrixPermissionUser('super_admin');

    expect($super->can($permission))->toBeTrue();
})->with([
    'view-users' => ['view-users'],
    'manage-users' => ['manage-users'],
    'assign-roles' => ['assign-roles'],
    'view-restaurant' => ['view-restaurant'],
    'manage-restaurant' => ['manage-restaurant'],
    'manage-branches' => ['manage-branches'],
    'view-tables' => ['view-tables'],
    'manage-tables' => ['manage-tables'],
    'regenerate-table-qr' => ['regenerate-table-qr'],
    'view-menu' => ['view-menu'],
    'manage-menu' => ['manage-menu'],
    'view-orders' => ['view-orders'],
    'create-orders' => ['create-orders'],
    'update-orders' => ['update-orders'],
    'cancel-orders' => ['cancel-orders'],
    'record-payment' => ['record-payment'],
    'view-reports' => ['view-reports'],
    'manage-settings' => ['manage-settings'],
    'update-order-status' => ['update-order-status'],
    'view-invoice' => ['view-invoice'],
    'view-audit-logs' => ['view-audit-logs'],
    'manage-roles' => ['manage-roles'],
]);

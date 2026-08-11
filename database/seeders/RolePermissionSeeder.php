<?php

namespace Database\Seeders;

use App\Shared\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'view-users',
        'manage-users',
        'assign-roles',
        'view-restaurant',
        'manage-restaurant',
        'manage-branches',
        'view-tables',
        'manage-tables',
        'regenerate-table-qr',
        'view-menu',
        'manage-menu',
        'view-orders',
        'create-orders',
        'update-orders',
        'cancel-orders',
        'record-payment',
        'view-reports',
        'manage-settings',
    ];

    private const ORPHAN_PERMISSIONS = [
        'update-order-status',
        'view-invoice',
        'view-audit-logs',
        'manage-roles',
    ];

    private const ROLE_PERMISSIONS = [
        'admin' => ['view-users', 'manage-users', 'assign-roles', 'view-restaurant', 'manage-restaurant', 'manage-branches', 'view-tables', 'manage-tables', 'regenerate-table-qr', 'view-menu', 'manage-menu', 'view-reports', 'manage-settings', 'view-audit-logs'],
        'manager' => ['view-tables', 'manage-tables', 'view-menu', 'manage-menu', 'view-orders', 'update-orders', 'cancel-orders', 'view-reports', 'update-order-status'],
        'cashier' => ['view-orders', 'record-payment', 'view-invoice'],
        'waiter' => ['view-tables', 'view-menu', 'view-orders', 'create-orders', 'update-orders', 'update-order-status'],
        'kitchen_staff' => ['view-menu', 'view-orders', 'update-orders', 'update-order-status'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(array_merge(self::PERMISSIONS, self::ORPHAN_PERMISSIONS))
            ->map(fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissionNames) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($permissions->whereIn('name', $permissionNames));
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions([]);

        $this->createDemoUser(
            email: 'superadmin@rms.test',
            name: 'Super Admin',
            role: 'super_admin',
        );

        $this->createDemoUser(
            email: 'waiter@rms.test',
            name: 'Demo Waiter',
            role: 'waiter',
        );

        $this->createDemoUser(
            email: 'kitchen@rms.test',
            name: 'Demo Kitchen Staff',
            role: 'kitchen_staff',
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createDemoUser(string $email, string $name, string $role): void
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->name = $name;
            $user->locale = 'en';
        }

        $user->forceFill([
            'password' => Hash::make('Password1234!'),
            'is_active' => true,
        ])->save();

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}

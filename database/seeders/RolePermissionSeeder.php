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
        'manage-users',
        'manage-roles',
        'manage-restaurant',
        'manage-branches',
        'manage-tables',
        'manage-menu',
        'view-reports',
        'manage-settings',
        'view-audit-logs',
        'view-orders',
        'update-order-status',
        'record-payment',
        'view-invoice',
        'view-tables',
    ];

    private const ROLE_PERMISSIONS = [
        'super_admin' => self::PERMISSIONS,
        'admin' => ['manage-users', 'manage-roles', 'manage-restaurant', 'manage-branches', 'manage-tables', 'manage-menu', 'view-reports', 'manage-settings', 'view-audit-logs'],
        'manager' => ['manage-menu', 'view-reports', 'manage-tables', 'view-orders'],
        'cashier' => ['view-orders', 'record-payment', 'view-invoice'],
        'waiter' => ['view-orders', 'update-order-status', 'view-tables'],
        'kitchen_staff' => ['view-orders', 'update-order-status'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(self::PERMISSIONS)->map(
            fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
        );

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissionNames) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($permissions->whereIn('name', $permissionNames));
        }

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
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('Password1234!'),
                'locale' => 'en',
                'is_active' => true,
            ]
        );

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}
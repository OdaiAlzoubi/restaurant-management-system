<?php

namespace App\Domains\Auth\Support;

use App\Shared\Models\User;

class HomeRouteResolver
{
    public const ROLE_HOMES = [
        'super_admin' => '/dashboard',
        'admin' => '/dashboard',
        'manager' => '/dashboard',
        'cashier' => '/cashier/payments',
        'waiter' => '/waiter',
        'kitchen_staff' => '/kitchen',
    ];

    public const FALLBACK_HOME = '/dashboard';

    public static function resolve(?User $user): string
    {
        if ($user === null) {
            return '/login';
        }

        $role = RoleHierarchy::highestRole($user);

        return $role === null
            ? self::FALLBACK_HOME
            : (self::ROLE_HOMES[$role] ?? self::FALLBACK_HOME);
    }
}
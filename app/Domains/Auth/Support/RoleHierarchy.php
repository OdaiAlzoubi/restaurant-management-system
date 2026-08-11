<?php

namespace App\Domains\Auth\Support;

use App\Shared\Models\User;
use Illuminate\Support\Str;

class RoleHierarchy
{
    public const ROLES = [
        'super_admin',
        'admin',
        'manager',
        'cashier',
        'waiter',
        'kitchen_staff',
    ];

    public const RANK = [
        'super_admin' => 6,
        'admin' => 5,
        'manager' => 4,
        'cashier' => 3,
        'waiter' => 2,
        'kitchen_staff' => 1,
    ];

    public static function rank(User $user): int
    {
        $max = 0;

        foreach ($user->roles as $role) {
            $max = max($max, self::RANK[$role->name] ?? 0);
        }

        return $max;
    }

    public static function highestRole(User $user): ?string
    {
        $best = null;
        $bestRank = -1;

        foreach ($user->roles as $role) {
            $rank = self::RANK[$role->name] ?? -1;

            if ($rank > $bestRank) {
                $bestRank = $rank;
                $best = $role->name;
            }
        }

        return $best;
    }

    public static function labels(): array
    {
        return array_combine(self::ROLES, array_map(fn (string $role) => Str::headline($role), self::ROLES));
    }

    public static function canAssign(User $actor, string $role): bool
    {
        if (! in_array($role, self::ROLES, true)) {
            return false;
        }

        $actorRank = self::rank($actor);

        if ($actorRank >= self::RANK['super_admin']) {
            return true;
        }

        if ($actorRank == self::RANK['admin']) {
            return self::RANK[$role] < self::RANK['admin'];
        }

        return false;
    }
}

<?php

namespace App\Domains\Auth\Support;

use App\Shared\Models\User;

class HomeRouteResolver
{
    public const ROLE_HOMES = [
        'super_admin' => 'dashboard',
        'admin' => 'dashboard',
        'manager' => 'dashboard',
        'cashier' => 'cashier.payment.index',
        'waiter' => 'waiter.dashboard',
        'kitchen_staff' => 'kitchen.board',
    ];

    public const FALLBACK_HOME = 'dashboard';

    public static function resolve(?User $user): string
    {
        if ($user === null) {
            return route('login');
        }

        $role = RoleHierarchy::highestRole($user);

        return route($role === null
            ? self::FALLBACK_HOME
            : (self::ROLE_HOMES[$role] ?? self::FALLBACK_HOME));
    }

    /**
     * Resolve the role home URL for the user's effective locale, so post-login
     * redirects land on the session/user language even when the login route
     * itself carries no locale prefix.
     */
    public static function resolveLocalized(?User $user): string
    {
        $localization = app('laravellocalization');
        $locale = session('locale');

        if (! is_string($locale) || ! $localization->checkLocaleInSupportedLocales($locale)) {
            $locale = $localization->getCurrentLocale();
        }

        return $localization->getLocalizedURL($locale, self::resolve($user));
    }
}

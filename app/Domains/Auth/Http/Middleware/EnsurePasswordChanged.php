<?php

namespace App\Domains\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    private const EXEMPT_ROUTES = [
        'password.change',
        'user-password.update',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'password.email',
        'password.request',
        'password.reset',
        'password.store',
        'password.update',
        'logout',
        'login',
        'login.store',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->password_changed_at === null && ! in_array($request->route()?->getName(), self::EXEMPT_ROUTES, true)) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}

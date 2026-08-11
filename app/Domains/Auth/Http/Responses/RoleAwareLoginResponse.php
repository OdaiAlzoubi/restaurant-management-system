<?php

namespace App\Domains\Auth\Http\Responses;

use App\Domains\Auth\Support\HomeRouteResolver;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class RoleAwareLoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? response()->json(['two_factor' => false])
            : redirect(HomeRouteResolver::resolveLocalized($request->user()));
    }
}

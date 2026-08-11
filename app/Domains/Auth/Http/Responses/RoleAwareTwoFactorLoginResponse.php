<?php

namespace App\Domains\Auth\Http\Responses;

use App\Domains\Auth\Support\HomeRouteResolver;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

class RoleAwareTwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect(HomeRouteResolver::resolveLocalized($request->user()));
    }
}

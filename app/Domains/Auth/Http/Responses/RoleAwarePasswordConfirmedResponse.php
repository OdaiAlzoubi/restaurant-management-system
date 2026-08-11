<?php

namespace App\Domains\Auth\Http\Responses;

use App\Domains\Auth\Support\HomeRouteResolver;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;

class RoleAwarePasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse('', 201)
            : redirect()->intended(HomeRouteResolver::resolve($request->user()));
    }
}

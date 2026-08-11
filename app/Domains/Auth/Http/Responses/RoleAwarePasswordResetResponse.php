<?php

namespace App\Domains\Auth\Http\Responses;

use App\Domains\Auth\Support\HomeRouteResolver;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;

class RoleAwarePasswordResetResponse implements PasswordResetResponseContract
{
    protected string $status;

    public function __construct(string $status)
    {
        $this->status = $status;
    }

    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse(['message' => trans($this->status)], 200)
            : redirect(HomeRouteResolver::resolve($request->user()))->with('status', trans($this->status));
    }
}

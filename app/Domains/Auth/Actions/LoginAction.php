<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Repositories\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;

class LoginAction
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function login(string $email, string $password, bool $remember = false): bool
    {
        if (! Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            return false;
        }

        $this->users->update(Auth::user(), ['last_login_at' => now()]);

        return true;
    }
}
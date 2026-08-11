<?php

namespace App\Domains\Auth\Support;

use Illuminate\Validation\Rules\Password;

class PasswordStrengthRules
{
    public static function rule(): array
    {
        return ['required', 'string', Password::min(10)->mixedCase()->numbers()->uncompromised()];
    }
}

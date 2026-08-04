<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Support\PasswordStrengthRules;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class ResetPasswordAction implements ResetsUserPasswords, UpdatesUserPasswords
{
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => [...PasswordStrengthRules::rule(), 'confirmed'],
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();
    }

    public function update(User $user, array $input): void
    {
        $this->reset($user, $input);
    }
}
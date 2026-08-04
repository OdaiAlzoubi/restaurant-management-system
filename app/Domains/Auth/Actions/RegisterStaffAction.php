<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Events\StaffAccountCreated;
use App\Domains\Auth\Repositories\UserRepositoryInterface;
use App\Domains\Auth\Support\PasswordStrengthRules;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class RegisterStaffAction implements CreatesNewUsers
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'locale' => ['nullable', 'string', 'max:5'],
            'password' => [...PasswordStrengthRules::rule(), 'confirmed'],
            'role' => ['nullable', 'string', Rule::in(RoleHierarchy::ROLES)],
        ])->validate();

        $role = $input['role'] ?? 'waiter';

        $user = $this->users->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'] ?? null,
            'locale' => $input['locale'] ?? 'en',
            'is_active' => true,
            'password' => Hash::make($input['password']),
        ]);

        $user->assignRole($role);

        StaffAccountCreated::dispatch($user);

        return $user;
    }
}
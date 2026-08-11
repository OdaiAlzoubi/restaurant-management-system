<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Auth\Support\PasswordStrengthRules;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->input('role', 'waiter');

        return $this->user()->can('create', User::class) && RoleHierarchy::canAssign($this->user(), $role);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [...PasswordStrengthRules::rule(), 'confirmed'],
            'password_confirmation' => ['required', 'string', 'same:password'],
            'role' => ['required', 'string', Rule::in(RoleHierarchy::ROLES)],
            'restaurant_id' => ['nullable', 'exists:restaurants,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ];
    }
}

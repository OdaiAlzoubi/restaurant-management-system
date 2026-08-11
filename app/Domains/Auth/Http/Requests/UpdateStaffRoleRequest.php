<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Auth\Support\RoleHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        if ($target->is($this->user())) {
            return false;
        }

        return $this->user()->can('assignRole', [$target, $this->input('role')]);
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(RoleHierarchy::ROLES)],
        ];
    }
}

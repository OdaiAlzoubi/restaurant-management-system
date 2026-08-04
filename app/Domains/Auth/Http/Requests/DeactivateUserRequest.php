<?php

namespace App\Domains\Auth\Http\Requests;

use App\Shared\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class DeactivateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        if ($target->is($this->user())) {
            return false;
        }

        return $this->user()->can('deactivate', $target);
    }

    public function rules(): array
    {
        return [];
    }
}
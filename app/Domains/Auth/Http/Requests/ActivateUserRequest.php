<?php

namespace App\Domains\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActivateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        if ($target->is($this->user())) {
            return false;
        }

        return $this->user()->can('updateStatus', $target);
    }

    public function rules(): array
    {
        return [];
    }
}

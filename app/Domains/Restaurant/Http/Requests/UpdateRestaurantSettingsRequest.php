<?php

namespace App\Domains\Restaurant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRestaurantSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    public function rules(): array
    {
        return [
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_locale' => ['required', 'in:en,ar'],
            'supported_locales' => ['required', 'array', 'min:1'],
            'supported_locales.*' => ['in:en,ar'],
            'currency_code' => ['required', 'string', 'size:3'],
        ];
    }
}

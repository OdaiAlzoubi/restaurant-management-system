<?php

namespace App\Domains\Restaurant\Http\Requests;

use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->routeRestaurant());
    }

    public function rules(): array
    {
        $restaurant = $this->routeRestaurant();

        return [
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('restaurants', 'slug')->ignore($restaurant->id),
            ],
            'currency_code' => ['required', 'string', 'size:3'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_locale' => ['required', 'in:en,ar'],
            'supported_locales' => ['required', 'array', 'min:1'],
            'supported_locales.*' => ['in:en,ar'],
            'logo_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function routeRestaurant(): Restaurant
    {
        $restaurantId = $this->user()?->restaurant_id;

        return Restaurant::query()
            ->when($restaurantId !== null, fn ($q) => $q->whereKey($restaurantId))
            ->orderBy('id')
            ->firstOrFail();
    }
}

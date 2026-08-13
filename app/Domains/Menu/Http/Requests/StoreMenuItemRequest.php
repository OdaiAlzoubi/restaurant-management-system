<?php

namespace App\Domains\Menu\Http\Requests;

use App\Domains\Menu\Models\MenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MenuItem::class);
    }

    public function rules(): array
    {
        return [
            'menu_category_id' => ['required', 'integer', $this->restaurantScopedExists('menu_categories')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:150'],
            'name.ar' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string', 'max:1000'],
            'description.ar' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'is_active' => ['sometimes', 'boolean'],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'branch_overrides' => ['nullable', 'array'],
            'branch_overrides.*.branch_id' => ['required', 'integer', $this->restaurantScopedExists('branches')],
            'branch_overrides.*.price_override' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'branch_overrides.*.is_available_override' => ['nullable', 'boolean'],
        ];
    }

    private function restaurantScopedExists(string $table): Exists
    {
        $restaurantId = $this->user()->restaurant_id;

        return $restaurantId !== null
            ? Rule::exists($table, 'id')->where('restaurant_id', $restaurantId)
            : Rule::exists($table, 'id');
    }
}

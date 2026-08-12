<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\Restaurant;

class UpdateRestaurantAction
{
    public function update(array $data, Restaurant $restaurant): Restaurant
    {
        $allowed = [
            'name',
            'slug',
            'currency_code',
            'timezone',
            'is_active',
            'tax_rate',
            'service_charge_rate',
            'default_locale',
            'supported_locales',
            'logo_path',
        ];

        $restaurant->fill(array_intersect_key($data, array_flip($allowed)))->save();

        return $restaurant->fresh();
    }
}

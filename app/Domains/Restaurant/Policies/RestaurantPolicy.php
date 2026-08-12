<?php

namespace App\Domains\Restaurant\Policies;

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;

class RestaurantPolicy
{
    public function view(User $actor, Restaurant $restaurant): bool
    {
        return $actor->can('view-restaurant') && $actor->restaurant_id === $restaurant->id;
    }

    public function update(User $actor, Restaurant $restaurant): bool
    {
        return $actor->can('manage-restaurant') && $actor->restaurant_id === $restaurant->id;
    }
}

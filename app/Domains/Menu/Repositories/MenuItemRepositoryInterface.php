<?php

namespace App\Domains\Menu\Repositories;

use App\Domains\Menu\Models\MenuItem;
use Illuminate\Support\Collection;

interface MenuItemRepositoryInterface
{
    public function find(int $id): ?MenuItem;

    public function findForRestaurant(int $id, int $restaurantId): ?MenuItem;

    public function activeForRestaurant(int $restaurantId): Collection;

    public function itemsForCategory(int $categoryId): Collection;

    public function create(array $attributes): MenuItem;

    public function update(MenuItem $item, array $attributes): MenuItem;

    public function delete(MenuItem $item): void;

    public function toggleAvailability(MenuItem $item, bool $available): MenuItem;
}

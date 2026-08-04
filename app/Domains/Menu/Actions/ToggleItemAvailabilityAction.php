<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Events\MenuItemAvailabilityChanged;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Repositories\MenuItemRepositoryInterface;

class ToggleItemAvailabilityAction
{
    public function __construct(private MenuItemRepositoryInterface $items)
    {
    }

    public function toggle(MenuItem $item): MenuItem
    {
        $item = $this->items->toggleAvailability($item, ! $item->is_available);

        MenuItemAvailabilityChanged::dispatch($item);

        return $item;
    }
}
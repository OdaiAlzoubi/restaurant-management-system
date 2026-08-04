<?php

namespace App\Domains\Menu\Events;

use App\Domains\Menu\Models\MenuItem;
use Illuminate\Foundation\Events\Dispatchable;

class MenuItemAvailabilityChanged
{
    use Dispatchable;

    public function __construct(public MenuItem $item)
    {
    }
}
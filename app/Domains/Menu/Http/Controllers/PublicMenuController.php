<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Services\MenuAvailabilityService;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;

class PublicMenuController extends Controller
{
    public function __construct(private MenuAvailabilityService $menu)
    {
    }

    public function index()
    {
        $restaurant = Restaurant::query()->orderBy('id')->first();

        if ($restaurant === null) {
            abort(404);
        }

        $items = $this->menu->availableItemsForRestaurant($restaurant->id);
        $categories = $items->groupBy('menu_category_id');

        return view('public.menu.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'items' => $items,
        ]);
    }
}
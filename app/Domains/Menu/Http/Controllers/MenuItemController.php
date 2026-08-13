<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\CreateMenuItemAction;
use App\Domains\Menu\Actions\DeleteMenuItemAction;
use App\Domains\Menu\Actions\MoveMenuItemAction;
use App\Domains\Menu\Actions\ToggleMenuItemActiveAction;
use App\Domains\Menu\Actions\ToggleMenuItemAvailabilityAction;
use App\Domains\Menu\Actions\UpdateMenuItemAction;
use App\Domains\Menu\DTOs\MenuItemDTO;
use App\Domains\Menu\Http\Requests\StoreMenuItemRequest;
use App\Domains\Menu\Http\Requests\UpdateMenuItemRequest;
use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Services\MenuItemImageService;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use App\Shared\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', MenuItem::class);

        $restaurantId = $this->restaurantId(Auth::user());
        $categoryFilter = (int) ($request->input('category') ?? 0);

        $categories = MenuCategory::query()
            ->where('restaurant_id', $restaurantId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $items = MenuItem::query()
            ->where('restaurant_id', $restaurantId)
            ->when($categoryFilter > 0, fn ($query) => $query->where('menu_category_id', $categoryFilter))
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.menu.items.index', [
            'categories' => $categories,
            'items' => $items,
            'categoryFilter' => $categoryFilter,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', MenuItem::class);

        return view('admin.menu.items.create', [
            'categories' => $this->categories(Auth::user()),
            'branches' => $this->branches(Auth::user()),
        ]);
    }

    public function store(StoreMenuItemRequest $request, CreateMenuItemAction $create): RedirectResponse
    {
        $item = $create->create(
            $request->user(),
            MenuItemDTO::fromArray([
                ...$request->validated(),
                'restaurant_id' => $this->restaurantId($request->user()),
            ]),
            $request->file('image'),
        );

        return redirect()
            ->route('menu.items.index')
            ->with('status', __('Item :name created.', ['name' => $item->getTranslation('name', config('rms.locales.default'))]));
    }

    public function edit(MenuItem $item): View
    {
        $this->authorize('update', $item);

        return view('admin.menu.items.edit', [
            'item' => $item,
            'categories' => $this->categories(Auth::user()),
            'branches' => $this->branches(Auth::user()),
        ]);
    }

    public function update(UpdateMenuItemRequest $request, MenuItem $item, UpdateMenuItemAction $update): RedirectResponse
    {
        $update->update(
            $request->user(),
            $item,
            MenuItemDTO::fromArray([
                ...$request->validated(),
                'restaurant_id' => $this->restaurantId($request->user()),
            ]),
            $request->file('image'),
            (bool) $request->boolean('remove_image'),
        );

        return redirect()
            ->route('menu.items.index')
            ->with('status', __('Item updated.'));
    }

    public function destroy(MenuItem $item, DeleteMenuItemAction $delete): RedirectResponse
    {
        $delete->delete(Auth::user(), $item);

        return redirect()
            ->route('menu.items.index')
            ->with('status', __('Item deleted.'));
    }

    public function activate(MenuItem $item, ToggleMenuItemActiveAction $toggle): RedirectResponse
    {
        $toggle->toggle(Auth::user(), $item, true);

        return redirect()->route('menu.items.index');
    }

    public function deactivate(MenuItem $item, ToggleMenuItemActiveAction $toggle): RedirectResponse
    {
        $toggle->toggle(Auth::user(), $item, false);

        return redirect()->route('menu.items.index');
    }

    public function available(MenuItem $item, ToggleMenuItemAvailabilityAction $toggle): RedirectResponse
    {
        $toggle->toggle(Auth::user(), $item, true);

        return redirect()->route('menu.items.index');
    }

    public function unavailable(MenuItem $item, ToggleMenuItemAvailabilityAction $toggle): RedirectResponse
    {
        $toggle->toggle(Auth::user(), $item, false);

        return redirect()->route('menu.items.index');
    }

    public function moveUp(MenuItem $item, MoveMenuItemAction $move): RedirectResponse
    {
        $move->moveUp(Auth::user(), $item);

        return redirect()->route('menu.items.index');
    }

    public function moveDown(MenuItem $item, MoveMenuItemAction $move): RedirectResponse
    {
        $move->moveDown(Auth::user(), $item);

        return redirect()->route('menu.items.index');
    }

    public function destroyImage(MenuItem $item, MenuItemImageService $images): RedirectResponse
    {
        $this->authorize('update', $item);

        $images->remove($item);

        return redirect()
            ->route('menu.items.index')
            ->with('status', __('Item image removed.'));
    }

    private function categories(User $user)
    {
        return MenuCategory::query()
            ->where('restaurant_id', $this->restaurantId($user))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function branches(User $user)
    {
        return Branch::query()
            ->where('restaurant_id', $this->restaurantId($user))
            ->orderBy('id')
            ->get();
    }

    private function restaurantId(User $user): int
    {
        return (int) ($user->restaurant_id ?? Restaurant::query()->orderBy('id')->value('id'));
    }
}

<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\CreateMenuCategoryAction;
use App\Domains\Menu\Actions\CreateMenuItemAction;
use App\Domains\Menu\Actions\ReorderCategoriesAction;
use App\Domains\Menu\Actions\ToggleItemAvailabilityAction;
use App\Domains\Menu\Actions\UpdateMenuCategoryAction;
use App\Domains\Menu\Actions\UpdateMenuItemAction;
use App\Domains\Menu\Http\Requests\StoreCategoryRequest;
use App\Domains\Menu\Http\Requests\StoreItemRequest;
use App\Domains\Menu\Http\Requests\UpdateCategoryRequest;
use App\Domains\Menu\Http\Requests\UpdateItemRequest;
use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Repositories\MenuCategoryRepositoryInterface;
use App\Domains\Menu\Repositories\MenuItemRepositoryInterface;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;

class MenuManagementController extends Controller
{
    public function __construct(
        private MenuCategoryRepositoryInterface $categories,
        private MenuItemRepositoryInterface $items,
        private CreateMenuCategoryAction $createCategory,
        private UpdateMenuCategoryAction $updateCategory,
        private CreateMenuItemAction $createItem,
        private UpdateMenuItemAction $updateItem,
        private ToggleItemAvailabilityAction $toggleItem,
        private ReorderCategoriesAction $reorderCategories,
    ) {
    }

    public function index()
    {
        $this->authorize('viewAny', MenuCategory::class);

        return view('admin.menu.index', [
            'categories' => $this->categories->categoriesForRestaurant($this->operativeRestaurantId()),
            'items' => $this->items->activeForRestaurant($this->operativeRestaurantId()),
        ]);
    }

    public function createCategory()
    {
        $this->authorize('create', MenuCategory::class);

        return view('admin.menu.categories.create');
    }

    public function editCategory(MenuCategory $category)
    {
        $this->authorize('update', $category);

        return view('admin.menu.categories.edit', ['category' => $category]);
    }

    public function storeCategory(StoreCategoryRequest $request)
    {
        $category = $this->createCategory->create($request->validated(), $this->operativeRestaurantId());

        return redirect()
            ->route('admin.menu.index')
            ->with('status', __('Category :name created.', ['name' => $category->name]));
    }

    public function updateCategory(UpdateCategoryRequest $request, MenuCategory $category)
    {
        $this->updateCategory->update($category, $request->validated());

        return redirect()
            ->route('admin.menu.index')
            ->with('status', __('Category updated.'));
    }

    public function reorder()
    {
        $this->authorize('create', MenuCategory::class);

        $this->reorderCategories->reorder($this->operativeRestaurantId(), request()->input('order', []));

        return back()->with('status', __('Menu order updated.'));
    }

    public function createItem()
    {
        $this->authorize('create', MenuItem::class);

        return view('admin.menu.items.create', [
            'categories' => $this->categories->categoriesForRestaurant($this->operativeRestaurantId()),
        ]);
    }

    public function editItem(MenuItem $item)
    {
        $this->authorize('update', $item);

        return view('admin.menu.items.edit', [
            'item' => $item,
            'categories' => $this->categories->categoriesForRestaurant($this->operativeRestaurantId()),
        ]);
    }

    public function storeItem(StoreItemRequest $request)
    {
        $item = $this->createItem->create(
            $request->validated(),
            $this->operativeRestaurantId(),
            $request->file('image'),
        );

        return redirect()
            ->route('admin.menu.index')
            ->with('status', __('Item :name created.', ['name' => $item->name]));
    }

    public function updateItem(UpdateItemRequest $request, MenuItem $item)
    {
        $this->updateItem->update(
            $item,
            $request->validated(),
            $request->file('image'),
        );

        return redirect()
            ->route('admin.menu.index')
            ->with('status', __('Item updated.'));
    }

    public function destroyItem(MenuItem $item)
    {
        $this->authorize('delete', $item);

        $this->items->delete($item);

        return redirect()
            ->route('admin.menu.index')
            ->with('status', __('Item deleted.'));
    }

    public function toggle(MenuItem $item)
    {
        $this->authorize('toggle', $item);

        $this->toggleItem->toggle($item);

        return redirect()
            ->route('admin.menu.index')
            ->with('status', __('Item availability updated.'));
    }

    private function operativeRestaurantId(): int
    {
        return (int) Restaurant::query()->orderBy('id')->value('id');
    }
}
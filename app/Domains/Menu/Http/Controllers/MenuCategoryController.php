<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\CreateMenuCategoryAction;
use App\Domains\Menu\Actions\DeleteMenuCategoryAction;
use App\Domains\Menu\Actions\MoveMenuCategoryAction;
use App\Domains\Menu\Actions\UpdateMenuCategoryAction;
use App\Domains\Menu\DTOs\MenuCategoryDTO;
use App\Domains\Menu\Http\Requests\StoreMenuCategoryRequest;
use App\Domains\Menu\Http\Requests\UpdateMenuCategoryRequest;
use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use App\Shared\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MenuCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', MenuCategory::class);

        $categories = MenuCategory::query()
            ->where('restaurant_id', $this->restaurantId(Auth::user()))
            ->withCount('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.menu.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        $this->authorize('create', MenuCategory::class);

        return view('admin.menu.categories.create');
    }

    public function store(StoreMenuCategoryRequest $request, CreateMenuCategoryAction $create): RedirectResponse
    {
        $category = $create->create(
            $request->user(),
            MenuCategoryDTO::fromArray([
                ...$request->validated(),
                'restaurant_id' => $this->restaurantId($request->user()),
            ]),
        );

        return redirect()
            ->route('menu.categories.index')
            ->with('status', __('Category :name created.', ['name' => $category->getTranslation('name', config('rms.locales.default'))]));
    }

    public function edit(MenuCategory $category): View
    {
        $this->authorize('update', $category);

        return view('admin.menu.categories.edit', ['category' => $category]);
    }

    public function update(UpdateMenuCategoryRequest $request, MenuCategory $category, UpdateMenuCategoryAction $update): RedirectResponse
    {
        $update->update(
            $request->user(),
            $category,
            MenuCategoryDTO::fromArray([
                ...$request->validated(),
                'restaurant_id' => $this->restaurantId($request->user()),
            ]),
        );

        return redirect()
            ->route('menu.categories.index')
            ->with('status', __('Category updated.'));
    }

    public function destroy(MenuCategory $category, DeleteMenuCategoryAction $delete): RedirectResponse
    {
        $delete->delete(Auth::user(), $category);

        return redirect()
            ->route('menu.categories.index')
            ->with('status', __('Category deleted.'));
    }

    public function activate(MenuCategory $category, UpdateMenuCategoryAction $update): RedirectResponse
    {
        $this->flip($category, $update, true);

        return redirect()
            ->route('menu.categories.index')
            ->with('status', __('Category activated.'));
    }

    public function deactivate(MenuCategory $category, UpdateMenuCategoryAction $update): RedirectResponse
    {
        $this->flip($category, $update, false);

        return redirect()
            ->route('menu.categories.index')
            ->with('status', __('Category deactivated.'));
    }

    public function moveUp(MenuCategory $category, MoveMenuCategoryAction $move): RedirectResponse
    {
        $move->moveUp(Auth::user(), $category);

        return redirect()->route('menu.categories.index');
    }

    public function moveDown(MenuCategory $category, MoveMenuCategoryAction $move): RedirectResponse
    {
        $move->moveDown(Auth::user(), $category);

        return redirect()->route('menu.categories.index');
    }

    private function flip(MenuCategory $category, UpdateMenuCategoryAction $update, bool $active): void
    {
        $update->update(Auth::user(), $category, new MenuCategoryDTO(
            restaurantId: $category->restaurant_id,
            name: $category->getTranslations('name'),
            description: $category->getTranslations('description'),
            isActive: $active,
        ));
    }

    private function restaurantId(User $user): int
    {
        return (int) ($user->restaurant_id ?? Restaurant::query()->orderBy('id')->value('id'));
    }
}

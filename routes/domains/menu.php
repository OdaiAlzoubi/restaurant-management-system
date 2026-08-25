<?php

use App\Domains\Menu\Http\Controllers\MenuCategoryController;
use App\Domains\Menu\Http\Controllers\MenuItemController;
use App\Domains\Menu\Http\Controllers\PublicMenuController;
use App\Domains\QrSession\Http\Controllers\CustomerMenuController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Menu domain routes
|--------------------------------------------------------------------------
*/

Route::middleware('web')->group(function () {
    // Public menu — intentionally unauthenticated, branch-scoped (plan §18.2).
    Route::get('/menu/{branch}', [PublicMenuController::class, 'show'])->name('menu.public');

    Route::get('/customer/menu', CustomerMenuController::class)->name('customer.menu')->middleware('qr.session');

    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])
            ->prefix('admin/menu')
            ->name('menu.')
            ->group(function () {
                Route::middleware('permission:view-menu')->group(function () {
                    Route::get('/categories', [MenuCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [MenuItemController::class, 'index'])->name('items.index');
                });

                Route::middleware('permission:manage-menu')->group(function () {
                    Route::get('/categories/create', [MenuCategoryController::class, 'create'])->name('categories.create');
                    Route::post('/categories', [MenuCategoryController::class, 'store'])->name('categories.store');
                    Route::get('/categories/{category}/edit', [MenuCategoryController::class, 'edit'])->name('categories.edit');
                    Route::patch('/categories/{category}', [MenuCategoryController::class, 'update'])->name('categories.update');
                    Route::delete('/categories/{category}', [MenuCategoryController::class, 'destroy'])->name('categories.destroy');
                    Route::post('/categories/{category}/activate', [MenuCategoryController::class, 'activate'])->name('categories.activate');
                    Route::post('/categories/{category}/deactivate', [MenuCategoryController::class, 'deactivate'])->name('categories.deactivate');
                    Route::post('/categories/{category}/move-up', [MenuCategoryController::class, 'moveUp'])->name('categories.move-up');
                    Route::post('/categories/{category}/move-down', [MenuCategoryController::class, 'moveDown'])->name('categories.move-down');

                    Route::get('/items/create', [MenuItemController::class, 'create'])->name('items.create');
                    Route::post('/items', [MenuItemController::class, 'store'])->name('items.store');
                    Route::get('/items/{item}/edit', [MenuItemController::class, 'edit'])->name('items.edit');
                    Route::patch('/items/{item}', [MenuItemController::class, 'update'])->name('items.update');
                    Route::delete('/items/{item}', [MenuItemController::class, 'destroy'])->name('items.destroy');
                    Route::post('/items/{item}/activate', [MenuItemController::class, 'activate'])->name('items.activate');
                    Route::post('/items/{item}/deactivate', [MenuItemController::class, 'deactivate'])->name('items.deactivate');
                    Route::post('/items/{item}/available', [MenuItemController::class, 'available'])->name('items.available');
                    Route::post('/items/{item}/unavailable', [MenuItemController::class, 'unavailable'])->name('items.unavailable');
                    Route::post('/items/{item}/move-up', [MenuItemController::class, 'moveUp'])->name('items.move-up');
                    Route::post('/items/{item}/move-down', [MenuItemController::class, 'moveDown'])->name('items.move-down');
                    Route::delete('/items/{item}/image', [MenuItemController::class, 'destroyImage'])->name('items.image.destroy');
                });
            });
    });
});

<?php

use App\Domains\Menu\Http\Controllers\MenuManagementController;
use App\Domains\Menu\Http\Controllers\PublicMenuController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Menu domain routes
|--------------------------------------------------------------------------
*/

Route::middleware('web')->group(function () {
    Route::get('/menu', [PublicMenuController::class, 'index'])->name('public.menu')->middleware('qr.session');

    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->prefix('admin/menu')->name('admin.menu.')->group(function () {
            Route::get('/', [MenuManagementController::class, 'index'])->name('index');

            Route::get('/categories/create', [MenuManagementController::class, 'createCategory'])->name('categories.create');
            Route::get('/categories/{category}/edit', [MenuManagementController::class, 'editCategory'])->name('categories.edit');
            Route::post('/categories', [MenuManagementController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [MenuManagementController::class, 'updateCategory'])->name('categories.update');
            Route::post('/categories/reorder', [MenuManagementController::class, 'reorder'])->name('categories.reorder');

            Route::get('/items/create', [MenuManagementController::class, 'createItem'])->name('items.create');
            Route::get('/items/{item}/edit', [MenuManagementController::class, 'editItem'])->name('items.edit');
            Route::post('/items', [MenuManagementController::class, 'storeItem'])->name('items.store');
            Route::put('/items/{item}', [MenuManagementController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{item}', [MenuManagementController::class, 'destroyItem'])->name('items.destroy');
            Route::post('/items/{item}/toggle', [MenuManagementController::class, 'toggle'])->name('items.toggle');
        });
    });
});

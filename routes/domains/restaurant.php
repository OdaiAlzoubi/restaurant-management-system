<?php

use App\Domains\Restaurant\Http\Controllers\BranchController;
use App\Domains\Restaurant\Http\Controllers\RestaurantSettingsController;
use App\Domains\Restaurant\Http\Controllers\TableController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Restaurant domain routes
|--------------------------------------------------------------------------
| Phase 2 (Restaurant/Branch/Table) — admin branch & table management.
*/

Route::middleware('web')->group(function () {
    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
            Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
            Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
            Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
            Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');

            Route::get('/branches/{branch}/tables', [TableController::class, 'index'])->name('tables.index');
            Route::get('/branches/{branch}/tables/create', [TableController::class, 'create'])->name('tables.create');
            Route::post('/branches/{branch}/tables', [TableController::class, 'store'])->name('tables.store');

            Route::post('/tables/{table}/regenerate-qr', [TableController::class, 'regenerateQr'])->name('tables.regenerate-qr');
            Route::post('/tables/{table}/deactivate', [TableController::class, 'deactivate'])->name('tables.deactivate');
            Route::get('/tables/{table}/qr', [TableController::class, 'qr'])->name('tables.qr');

            Route::get('/settings', [RestaurantSettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings', [RestaurantSettingsController::class, 'update'])->name('settings.update');
        });
    });
});

<?php

use App\Domains\Restaurant\Http\Controllers\BranchController;
use App\Domains\Restaurant\Http\Controllers\RestaurantController;
use App\Domains\Restaurant\Http\Controllers\TableController;
use App\Domains\Restaurant\Http\Controllers\TableQrController;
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
            Route::get('/restaurant', [RestaurantController::class, 'show'])->name('restaurant.show')->middleware('permission:view-restaurant');
            Route::patch('/restaurant', [RestaurantController::class, 'update'])->name('restaurant.update')->middleware('permission:manage-restaurant');

            Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
            Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
            Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
            Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
            Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
            Route::post('/branches/{branch}/activate', [BranchController::class, 'activate'])->name('branches.activate')->middleware('permission:manage-branches');
            Route::post('/branches/{branch}/deactivate', [BranchController::class, 'deactivate'])->name('branches.deactivate')->middleware('permission:manage-branches');

            Route::get('/branches/{branch}/tables', [TableController::class, 'index'])->name('tables.index');
            Route::get('/branches/{branch}/tables/create', [TableController::class, 'create'])->name('tables.create');
            Route::post('/branches/{branch}/tables', [TableController::class, 'store'])->name('tables.store');

            Route::get('/tables/{table}/edit', [TableController::class, 'edit'])->name('tables.edit')->middleware('permission:manage-tables');
            Route::patch('/tables/{table}', [TableController::class, 'update'])->name('tables.update')->middleware('permission:manage-tables');
            Route::post('/tables/{table}/activate', [TableController::class, 'activate'])->name('tables.activate')->middleware('permission:manage-tables');
            Route::post('/tables/{table}/deactivate', [TableController::class, 'deactivate'])->name('tables.deactivate');

            Route::get('/tables/{table}/qr/preview', [TableQrController::class, 'preview'])->name('tables.qr.preview')->middleware('permission:view-tables');
            Route::get('/tables/{table}/qr/download', [TableQrController::class, 'download'])->name('tables.qr.download')->middleware('permission:view-tables');
            Route::post('/tables/{table}/qr/regenerate', [TableQrController::class, 'regenerate'])->name('tables.qr.regenerate')->middleware(['permission:regenerate-table-qr', 'password.confirm']);
        });
    });
});

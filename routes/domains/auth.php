<?php

use App\Domains\Auth\Http\Controllers\StaffUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth domain routes
|--------------------------------------------------------------------------
*/

Route::middleware('web')->group(function () {
    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'localizationRedirect', 'localeSessionRedirect'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/users', [StaffUserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [StaffUserController::class, 'create'])->name('users.create');
            Route::post('/users', [StaffUserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [StaffUserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}/role', [StaffUserController::class, 'updateRole'])->name('users.role.update');
            Route::post('/users/{user}/deactivate', [StaffUserController::class, 'deactivate'])->name('users.deactivate');
        });
    });
});

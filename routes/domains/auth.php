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
        Route::middleware(['auth', 'ensure.user.is.active'])->get('/password/change', fn () => view('auth.passwords.change'))->name('password.change');

        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/users', [StaffUserController::class, 'index'])->name('users.index')->middleware('permission:view-users');
            Route::get('/users/create', [StaffUserController::class, 'create'])->name('users.create')->middleware('permission:manage-users');
            Route::post('/users', [StaffUserController::class, 'store'])->name('users.store')->middleware('permission:manage-users');
            Route::get('/users/{user}/edit', [StaffUserController::class, 'edit'])->name('users.edit')->middleware('permission:manage-users');
            Route::patch('/users/{user}', [StaffUserController::class, 'update'])->name('users.update')->middleware('permission:manage-users');
            Route::post('/users/{user}/activate', [StaffUserController::class, 'activate'])->name('users.activate')->middleware(['permission:manage-users', 'password.confirm']);
            Route::post('/users/{user}/deactivate', [StaffUserController::class, 'deactivate'])->name('users.deactivate')->middleware(['permission:manage-users', 'password.confirm']);
            Route::put('/users/{user}/role', [StaffUserController::class, 'updateRole'])->name('users.role.update')->middleware(['permission:assign-roles', 'password.confirm']);
        });
    });
});

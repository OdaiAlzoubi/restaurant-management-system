<?php

use App\Domains\Orders\Http\Controllers\WaiterDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->prefix('waiter')->name('waiter.')->group(function () {
            Route::get('/', [WaiterDashboardController::class, 'index'])->name('dashboard');
            Route::get('/tables', [WaiterDashboardController::class, 'data'])
                ->name('tables.data')
                ->middleware('throttle:api-polling');

            Route::post('/tables/{table}/orders', [WaiterDashboardController::class, 'placeOrder'])->name('tables.orders.store');
            Route::post('/orders/{order}/serve', [WaiterDashboardController::class, 'serve'])->name('orders.serve');
        });
    });
});

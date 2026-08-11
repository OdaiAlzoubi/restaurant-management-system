<?php

use App\Domains\Orders\Http\Controllers\CustomerOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'qr.session'])->group(function () {
    Route::post('/orders', [CustomerOrderController::class, 'store'])
        ->name('orders.store')
        ->middleware('throttle:place-order');

    Route::get('/orders/{order}', [CustomerOrderController::class, 'track'])->name('orders.track');
    Route::get('/orders/{order}/status', [CustomerOrderController::class, 'status'])
        ->name('orders.status')
        ->middleware('throttle:api-polling');
});

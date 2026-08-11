<?php

use App\Domains\Orders\Http\Controllers\KitchenBoardController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->prefix('kitchen')->name('kitchen.')->group(function () {
            Route::get('/', [KitchenBoardController::class, 'index'])->name('board');
            Route::get('/orders', [KitchenBoardController::class, 'data'])
                ->name('board.data')
                ->middleware('throttle:api-polling');

            Route::post('/orders/{order}/accept', [KitchenBoardController::class, 'accept'])->name('orders.accept');
            Route::post('/orders/{order}/prepare', [KitchenBoardController::class, 'prepare'])->name('orders.prepare');
            Route::post('/orders/{order}/items/{item}/ready', [KitchenBoardController::class, 'markItemReady'])->name('items.ready');
        });
    });
});

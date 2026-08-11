<?php

use App\Domains\Payment\Http\Controllers\CashierPaymentController;
use App\Domains\Payment\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Payment domain routes
|--------------------------------------------------------------------------
*/

Route::middleware('web')->group(function () {
    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->group(function () {
            Route::prefix('cashier')->name('cashier.')->group(function () {
                Route::get('/payments', [CashierPaymentController::class, 'index'])->name('payment.index');
                Route::post('/orders/{order}/pay', [CashierPaymentController::class, 'store'])->name('orders.pay');
            });

            Route::get('/orders/{order}/invoice', [InvoiceController::class, 'show'])->name('cashier.invoice.show');
        });
    });
});

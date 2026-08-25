<?php

use App\Domains\QrSession\Http\Controllers\QrScanController;
use App\Domains\QrSession\Http\Controllers\StaffQrSessionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| QR Session domain routes
|--------------------------------------------------------------------------
| GET /qr/{qr_token} turns a permanent table QR scan into a temporary
| customer session. Every subsequent customer request is gated by the
| "qr.session" middleware alias (registered in bootstrap/app.php).
*/

Route::middleware('web')->group(function () {
    Route::get('/qr/{qr_token}', [QrScanController::class, 'scan'])
        ->name('qr.scan')
        ->middleware('throttle:qr-scan');

    Route::get('/session-expired', [QrScanController::class, 'expired'])
        ->name('session.expired');
});

Route::group([
    'prefix' => localized_prefix(),
], function () {
    Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/tables/{table}/session', [StaffQrSessionController::class, 'show'])
            ->name('tables.session.show')
            ->middleware('permission:view-tables');

        Route::post('/tables/{table}/session/close', [StaffQrSessionController::class, 'close'])
            ->name('tables.session.close')
            ->middleware('permission:manage-tables');
    });
});

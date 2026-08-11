<?php

use App\Domains\QrSession\Http\Controllers\QrScanController;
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

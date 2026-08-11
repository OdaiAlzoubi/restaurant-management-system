<?php

use App\Domains\Reporting\Http\Controllers\AuditLogController;
use App\Domains\Reporting\Http\Controllers\DashboardController;
use App\Domains\Reporting\Http\Controllers\SalesReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reporting domain routes
|--------------------------------------------------------------------------
*/

Route::middleware('web')->group(function () {
    Route::group([
        'prefix' => localized_prefix(),
    ], function () {
        Route::middleware(['auth', 'ensure.user.is.active', 'ensure.password.changed', 'localizationRedirect', 'localeSessionRedirect'])->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

            Route::prefix('admin')->name('admin.')->group(function () {
                Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
            });

            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [SalesReportController::class, 'index'])->name('dashboard');
                Route::get('/sales', [SalesReportController::class, 'index'])->name('sales');
                Route::get('/sales/export', [SalesReportController::class, 'export'])->name('sales.export');
            });
        });
    });
});

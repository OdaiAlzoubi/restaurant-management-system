<?php

use App\Domains\Auth\Support\HomeRouteResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => localized_prefix(),
    'middleware' => ['localeSessionRedirect', 'localizationRedirect'],
], function () {
    Route::get('/', function () {
        return Auth::check() ? redirect(HomeRouteResolver::resolve(Auth::user())) : redirect(route('login'));
    })->name('root');
});

require __DIR__.'/domains/auth.php';
require __DIR__.'/domains/restaurant.php';
require __DIR__.'/domains/menu.php';
require __DIR__.'/domains/qr.php';
require __DIR__.'/domains/orders.php';
require __DIR__.'/domains/kitchen.php';
require __DIR__.'/domains/waiter.php';
require __DIR__.'/domains/payment.php';
require __DIR__.'/domains/reporting.php';

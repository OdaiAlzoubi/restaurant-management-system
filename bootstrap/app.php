<?php

use App\Domains\Auth\Http\Middleware\EnsurePasswordChanged;
use App\Domains\Auth\Http\Middleware\EnsureUserIsActive;
use App\Domains\QrSession\Http\Middleware\EnsureValidQrSession;
use App\Http\Kernel;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'qr.session' => EnsureValidQrSession::class,
            'ensure.user.is.active' => EnsureUserIsActive::class,
            'ensure.password.changed' => EnsurePasswordChanged::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'localize' => LaravelLocalizationRoutes::class,
            'localizationRedirect' => LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => LocaleSessionRedirect::class,
            'localeViewPath' => LaravelLocalizationViewPath::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        $middleware->web(prepend: [
            SetLocale::class,
        ]);

        // Run locale negotiation before authentication so unprefixed staff URLs
        // are redirected to their localized counterpart even for guests.
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            LocaleSessionRedirect::class,
        );
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            LaravelLocalizationRedirectFilter::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    Kernel::class,
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class,
);

return $app;

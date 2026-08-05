<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use ReflectionProperty;

class Kernel extends HttpKernel
{
    /**
     * Route groups use the request's first URL segment as their locale prefix
     * (see app/Support/localization.php). During application bootstrap the
     * framework registers routes before a real request is available (notably
     * in the testing environment), which freezes the prefix to the wrong
     * value.
     *
     * Re-run the web route registration against the live request on every
     * dispatch so the locale-prefixed variants always match the URL actually
     * being served. The bootstrap registration is left in place so routes
     * contributed by other providers (e.g. Fortify) are never lost; freshly
     * registered routes take precedence for both matching and name lookups.
     */
    protected function dispatchToRouter()
    {
        return function ($request) {
            $this->app->instance('request', $request);

            if (! $this->app->routesAreCached()) {
                $routesUsing = (new ReflectionProperty(
                    RouteServiceProvider::class,
                    'alwaysLoadRoutesUsing',
                ))->getValue();

                if ($routesUsing instanceof \Closure) {
                    $this->app->call($routesUsing);

                    $routes = $this->router->getRoutes();
                    $routes->refreshNameLookups();
                    $routes->refreshActionLookups();
                }
            }

            return $this->router->dispatch($request);
        };
    }
}

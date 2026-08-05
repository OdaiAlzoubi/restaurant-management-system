<?php

namespace App\Bootstrap;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

class SetRequestForConsole
{
    /**
     * Seed a locale-prefixed request into the container so that routes using
     * the dynamic locale prefix (localized_prefix()) are registered against
     * the default locale during console bootstrapping. This makes URL
     * generation (route()) deterministic in tests and console tooling, while
     * the HTTP kernel replaces the request with the real one on every web
     * request.
     */
    public function bootstrap(Application $app): void
    {
        $uri = rtrim((string) $app->make('config')->get('app.url', 'http://localhost'), '/');
        $locale = (string) $app->make('config')->get('laravellocalization.default', 'en');

        $app->instance('request', Request::create($uri.'/'.$locale, 'GET'));
    }
}

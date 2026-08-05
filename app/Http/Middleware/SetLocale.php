<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Locales handled by the URL prefix (mcamara/laravel-localization).
     */
    private const PREFIXED_LOCALES = ['en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        // The package keeps its own request reference which may be stale in the
        // testing environment. Point it at the live request so that URL
        // generation (getLocalizedURL, etc.) behaves consistently everywhere.
        $localization = app('laravellocalization');
        $property = new \ReflectionProperty($localization, 'request');
        $property->setValue($localization, $request);

        $segments = $request->segments();

        // When the first URL segment is already a prefixed locale, the package
        // manages the locale for this request. Do not override it.
        if (isset($segments[0]) && in_array($segments[0], self::PREFIXED_LOCALES, true)) {
            return $next($request);
        }

        $supported = array_keys(app('laravellocalization')->getSupportedLocales());
        $requested = $request->query('lang');

        if (is_string($requested) && in_array($requested, $supported, true)) {
            session(['locale' => $requested]);
        }

        app()->setLocale(session('locale', config('app.locale')));

        return $next($request);
    }
}

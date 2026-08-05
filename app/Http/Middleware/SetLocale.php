<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // The package keeps its own request reference which may be stale in the
        // testing environment. Point it at the live request so that URL
        // generation (getLocalizedURL, etc.) behaves consistently everywhere.
        $localization = app(LaravelLocalization::class);
        $property = new \ReflectionProperty($localization, 'request');
        $property->setValue($localization, $request);

        $supported = array_keys($localization->getSupportedLocales());
        $segments = $request->segments();
        $prefixLocale = $segments[0] ?? null;

        // Locale-prefixed URLs (/en/..., /ar/...) take precedence.
        if (is_string($prefixLocale) && in_array($prefixLocale, $supported, true)) {
            $this->applyLocale($localization, $prefixLocale);

            if (session('locale') !== $prefixLocale) {
                session(['locale' => $prefixLocale]);
            }

            $this->persistUserLocale($request, $prefixLocale);

            return $next($request);
        }

        // Unprefixed URLs (public customer pages, Fortify pages): resolve the
        // locale from the request query, the session, the user's saved
        // preference, or the application default, in that order.
        $locale = $this->resolveLocale($request, $supported);
        $explicit = false;

        if ($this->queryLocale($request, $supported) !== null) {
            $explicit = true;
        } elseif (($userLocale = $request->user()?->locale) !== null) {
            $explicit = ! session()->has('locale');
        }

        $this->applyLocale($localization, $locale);

        if ($explicit && session('locale') !== $locale) {
            session(['locale' => $locale]);
        }

        return $next($request);
    }

    private function applyLocale(LaravelLocalization $localization, string $locale): void
    {
        $localization->setLocale($locale);
    }

    private function queryLocale(Request $request, array $supported): ?string
    {
        $requested = $request->query('lang');

        return is_string($requested) && in_array($requested, $supported, true)
            ? $requested
            : null;
    }

    private function resolveLocale(Request $request, array $supported): string
    {
        if (($queryLocale = $this->queryLocale($request, $supported)) !== null) {
            return $queryLocale;
        }

        $sessionLocale = session('locale');

        if (is_string($sessionLocale) && in_array($sessionLocale, $supported, true)) {
            return $sessionLocale;
        }

        $userLocale = $request->user()?->locale;

        if (is_string($userLocale) && in_array($userLocale, $supported, true)) {
            return $userLocale;
        }

        return (string) config('app.locale');
    }

    private function persistUserLocale(Request $request, string $locale): void
    {
        $user = $request->user();

        if ($user === null || $user->locale === $locale) {
            return;
        }

        $user->forceFill(['locale' => $locale])->saveQuietly();
    }
}

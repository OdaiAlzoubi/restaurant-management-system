<?php

use Illuminate\Support\Facades\App;

if (! function_exists('localized_prefix')) {
    /**
     * Resolve the locale prefix for the staff route group.
     *
     * Reads the first URL segment live from the dispatched request instead of
     * relying on the package's cached request, so it behaves identically both
     * in HTTP requests and in the testing environment. Mirrors the package's
     * own setLocale(): a non-locale first segment (e.g. an unprefixed staff
     * URL) yields no prefix so the group registers unprefixed routes that the
     * locale redirect middleware can then normalize.
     */
    function localized_prefix(): ?string
    {
        $segment = request()->segment(1);
        $locales = App::make('laravellocalization')->getSupportedLocales();

        if (is_string($segment) && array_key_exists($segment, $locales)) {
            return $segment;
        }

        return null;
    }
}

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fallback Locale
    |--------------------------------------------------------------------------
    |
    | The fallback locale determines the locale to use when the current one
    | is not available. The menu domain guarantees bilingual EN/AR names at
    | save time, so this fallback serves admin-side convenience only; the
    | public menu deliberately bypasses it (§16.4 of the Phase 3 plan).
    |
    */

    'fallback_locale' => config('rms.locales.default', 'en'),

];

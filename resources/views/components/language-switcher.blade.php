@props([
    'class' => null,
])

@php
    $localization = app('laravellocalization');
    $supported = $localization->getSupportedLocales();
    $current = $localization->getCurrentLocale();
    $target = $current === 'ar' ? 'en' : 'ar';

    if (! isset($supported[$target])) {
        $target = array_key_first($supported);
    }

    $query = request()->query();
    unset($query['lang']);

    $currentUrl = url()->current();
    $isLocalized = in_array(request()->segment(1), array_keys($supported), true);

    if ($isLocalized) {
        $targetUrl = $localization->getLocalizedURL($target, $currentUrl, [], true);
        if ($query) {
            $targetUrl .= (str_contains($targetUrl, '?') ? '&' : '?') . http_build_query($query);
        }
    } else {
        $query['lang'] = $target;
        $targetUrl = $currentUrl . '?' . http_build_query($query);
    }
@endphp

<a href="{{ $targetUrl }}" class="btn btn-outline-secondary btn-sm {{ $class }}" rel="alternate" hreflang="{{ $target }}">
    <i class="bi bi-translate me-1"></i>{{ strtoupper($target) }}
</a>

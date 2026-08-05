@props([
    'locales' => ['en' => 'English', 'ar' => 'العربية'],
    'class' => null,
])

@php
    $current = app()->getLocale();
    $target = $current === 'ar' ? 'en' : 'ar';
    $targetLabel = $locales[$target] ?? ucfirst($target);

    $query = request()->query();
    unset($query['lang']);

    $currentUrl = url()->current();
    $isLocalized = in_array(request()->segment(1), array_keys(config('laravellocalization.supportedLocales')), true);

    if ($isLocalized) {
        $targetUrl = \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getLocalizedURL($target, $currentUrl, [], true);
        if ($query) {
            $targetUrl .= (str_contains($targetUrl, '?') ? '&' : '?') . http_build_query($query);
        }
    } else {
        $query['lang'] = $target;
        $targetUrl = $currentUrl . '?' . http_build_query($query);
    }
@endphp

<a href="{{ $targetUrl }}" class="btn btn-outline-secondary btn-sm {{ $class }}" rel="alternate" hreflang="{{ $target }}">
    <i class="bi bi-translate me-1"></i>{{ $targetLabel }}
</a>

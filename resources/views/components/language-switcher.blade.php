@props([
    'locales' => ['en' => 'English', 'ar' => 'العربية'],
    'class' => null,
])

@php
    $current = app()->getLocale();
    $target = $current === 'en' ? 'ar' : 'en';
    $targetLabel = $locales[$target] ?? ucfirst($target);
@endphp

<a href="{{ url()->current() }}?lang={{ $target }}" class="btn btn-outline-secondary btn-sm {{ $class }}">
    <i class="bi bi-translate me-1"></i>{{ $targetLabel }}
</a>

<!DOCTYPE html>
@php($locale = app('laravellocalization'))
<html lang="{{ $locale->getCurrentLocale() }}" dir="{{ $locale->getCurrentLocaleDirection() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap{{ $locale->getCurrentLocaleDirection() === 'rtl' ? '.rtl' : '' }}.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Tajawal', 'Segoe UI', system-ui, sans-serif; }
    </style>
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container text-center">
        <div class="card shadow-sm mx-auto" style="max-width: 480px;">
            <div class="card-body p-5">
                <h1 class="display-6 fw-bold mb-3">{{ config('app.name') }}</h1>
                <p class="text-muted mb-4">{{ __('welcome.subtitle') }}</p>
                <span class="badge text-bg-primary px-3 py-2 mb-4">{{ __('welcome.coming_soon') }}</span>
                <p class="small text-muted mb-0">
                    {{ __('welcome.phase_note') }}
                </p>
                <x-language-switcher class="mt-4" />
            </div>
        </div>
    </div>
</body>
</html>

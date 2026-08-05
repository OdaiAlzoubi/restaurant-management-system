<!DOCTYPE html>
@php($locale = app('laravellocalization'))
<html lang="{{ $locale->getCurrentLocale() }}" dir="{{ $locale->getCurrentLocaleDirection() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    @vite($locale->getCurrentLocaleDirection() === 'rtl' ? ['resources/js/app-rtl.js'] : ['resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="text-center mb-4">
                    <a href="{{ route('root') }}" class="text-decoration-none text-dark">
                        <h1 class="h3 fw-bold">
                            <i class="bi bi-shop me-1"></i>{{ config('app.name') }}
                        </h1>
                    </a>
                    <x-language-switcher class="mt-2" />
                </div>
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        @if (session('status'))
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                {{ session('status') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('common.close') }}"></button>
                            </div>
                        @endif
                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
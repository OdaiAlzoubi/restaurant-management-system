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
<body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('root') }}">
                <i class="bi bi-shop me-1"></i>{{ config('app.name') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="{{ __('nav.toggle_navigation') }}">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link active" href="{{ \App\Domains\Auth\Support\HomeRouteResolver::resolve(Auth::user()) }}">{{ __('nav.dashboard') }}</a>
                        </li>
                    @endauth
                    @can('view-menu')
                        @if (Route::has('menu.categories.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('menu.categories.index') }}">{{ __('nav.menu') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('update-order-status')
                        @if (Route::has('kitchen.board'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('kitchen.board') }}">{{ __('nav.kitchen') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('record-payment')
                        @if (Route::has('cashier.payment.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('cashier.payment.index') }}">{{ __('nav.payments') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('view-reports')
                        @if (Route::has('reports.dashboard'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('reports.dashboard') }}">{{ __('nav.reports') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-branches')
                        @if (Route::has('admin.branches.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.branches.index') }}">{{ __('nav.branches') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-tables')
                        @if (isset($navFirstBranchId) && Route::has('admin.tables.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.tables.index', ['branch' => $navFirstBranchId]) }}">{{ __('nav.tables') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-users')
                        @if (Route::has('admin.users.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.users.index') }}">{{ __('nav.admin') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('view-restaurant')
                        @if (Route::has('admin.restaurant.show'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.restaurant.show') }}">{{ __('nav.restaurant') }}</a>
                            </li>
                        @endif
                    @endcan
                    @can('view-audit-logs')
                        @if (Route::has('admin.audit-logs.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.audit-logs.index') }}">{{ __('nav.audit_logs') }}</a>
                            </li>
                        @endif
                    @endcan
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item d-flex align-items-center">
                        <x-language-switcher class="me-2" />
                    </li>
                    @auth
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1"></i>{{ Auth::user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">
                                            <i class="bi bi-box-arrow-right me-1"></i>{{ __('nav.logout') }}
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">
                                <i class="bi bi-box-arrow-in-right me-1"></i>{{ __('nav.sign_in') }}
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        @if (session('status'))
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('common.close') }}"></button>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="text-center text-muted small py-3 border-top bg-white">
        &copy; {{ date('Y') }} {{ config('app.name') }} — {{ __('nav.footer') }}
    </footer>

    @stack('scripts')
</body>
</html>
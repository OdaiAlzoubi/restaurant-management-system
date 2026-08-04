<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('root') }}">
                <i class="bi bi-shop me-1"></i>{{ config('app.name') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link active" href="{{ \App\Domains\Auth\Support\HomeRouteResolver::resolve(Auth::user()) }}">Dashboard</a>
                        </li>
                    @endauth
                    @can('manage-menu')
                        @if (Route::has('admin.menu.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.menu.index') }}">Menu</a>
                            </li>
                        @endif
                    @endcan
                    @can('update-order-status')
                        @if (Route::has('kitchen.board'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('kitchen.board') }}">Kitchen</a>
                            </li>
                        @endif
                    @endcan
                    @can('record-payment')
                        @if (Route::has('cashier.payment.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('cashier.payment.index') }}">Payments</a>
                            </li>
                        @endif
                    @endcan
                    @can('view-reports')
                        @if (Route::has('reports.dashboard'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('reports.dashboard') }}">Reports</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-branches')
                        @if (Route::has('admin.branches.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.branches.index') }}">Branches</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-tables')
                        @if (isset($navFirstBranchId) && Route::has('admin.tables.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.tables.index', ['branch' => $navFirstBranchId]) }}">Tables</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-users')
                        @if (Route::has('admin.users.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.users.index') }}">Admin</a>
                            </li>
                        @endif
                    @endcan
                    @can('manage-settings')
                        @if (Route::has('admin.settings.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.settings.index') }}">Settings</a>
                            </li>
                        @endif
                    @endcan
                    @can('view-audit-logs')
                        @if (Route::has('admin.audit-logs.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.audit-logs.index') }}">Audit Logs</a>
                            </li>
                        @endif
                    @endcan
                </ul>
                <ul class="navbar-nav">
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
                                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Sign in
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
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="text-center text-muted small py-3 border-top bg-white">
        &copy; {{ date('Y') }} {{ config('app.name') }} — Restaurant Management System
    </footer>

    @stack('scripts')
</body>
</html>
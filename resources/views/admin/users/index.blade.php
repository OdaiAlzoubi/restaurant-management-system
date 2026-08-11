@extends('layouts.app')

@section('title', __('users.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('users.title') }}</h1>
        @can('create', \App\Shared\Models\User::class)
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i>{{ __('users.new') }}
            </a>
        @endcan
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>{{ __('common.name') }}</th>
                        <th>{{ __('common.email') }}</th>
                        <th>{{ __('common.phone') }}</th>
                        <th>{{ __('users.role') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td>
                                @foreach ($user->roles as $role)
                                    <span class="badge bg-info text-dark">{{ $role->name }}</span>
                                @endforeach
                                @if ($user->roles->isEmpty())
                                    <span class="badge bg-secondary">{{ __('users.no_role') }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $user->is_active ? 'bg-success' : 'bg-danger' }}">
                                    {{ $user->is_active ? __('common.active') : __('common.inactive') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end align-items-center gap-2">
                                    @php
                                        $assignableRoles = array_filter(
                                            \App\Domains\Auth\Support\RoleHierarchy::labels(),
                                            fn (string $role) => \App\Domains\Auth\Support\RoleHierarchy::canAssign(auth()->user(), $role),
                                            ARRAY_FILTER_USE_KEY,
                                        );
                                    @endphp
                                    @if ($user->id !== auth()->id() && $assignableRoles !== [] && Route::has('admin.users.role.update'))
                                        <form method="POST" action="{{ route('admin.users.role.update', $user) }}" class="d-inline-flex align-items-center gap-1">
                                            @csrf
                                            @method('PUT')
                                            <select name="role" class="form-select form-select-sm w-auto" aria-label="{{ __('users.role') }}">
                                                @foreach ($assignableRoles as $value => $label)
                                                    <option value="{{ $value }}" @selected($user->hasRole($value))>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ __('users.assign_role') }}">
                                                <i class="bi bi-person-gear"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @if (! $user->is_active && auth()->user()->can('updateStatus', $user) && Route::has('admin.users.activate'))
                                        <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('users.activate') }}">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @if ($user->is_active && auth()->user()->can('deactivate', $user) && Route::has('admin.users.deactivate'))
                                        <form method="POST" action="{{ route('admin.users.deactivate', $user) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('users.deactivate') }}">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @can('update', $user)
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">{{ __('users.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $users->links() }}
    </div>
@endsection
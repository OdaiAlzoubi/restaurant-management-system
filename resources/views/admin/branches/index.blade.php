@extends('layouts.app')

@section('title', __('branches.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('branches.title') }}</h1>
        @can('create', \App\Domains\Restaurant\Models\Branch::class)
            <a href="{{ route('admin.branches.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('branches.new') }}
            </a>
        @endcan
    </div>

    @if ($restaurant)
        <p class="text-muted mb-4">
            {{ __('branches.restaurant') }} <strong>{{ $restaurant->getTranslation('name', app()->getLocale()) }}</strong>
        </p>
    @endif

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>{{ __('common.name') }}</th>
                        <th>{{ __('branches.code') }}</th>
                        <th>{{ __('common.address') }}</th>
                        <th>{{ __('common.phone') }}</th>
                        <th>{{ __('branches.timezone') }}</th>
                        <th>{{ __('branches.tables') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                        <tr>
                            <td>{{ $branch->id }}</td>
                            <td>
                                <a href="{{ route('admin.tables.index', $branch) }}">{{ $branch->getTranslation('name', app()->getLocale()) }}</a>
                            </td>
                            <td><span class="text-uppercase">{{ $branch->code ?? '—' }}</span></td>
                            <td>{{ $branch->address ?? '—' }}</td>
                            <td>{{ $branch->phone ?? '—' }}</td>
                            <td>{{ $branch->timezone }}</td>
                            <td>{{ $branch->tables_count }}</td>
                            <td>
                                <x-status-badge :status="$branch->is_active ? 'active' : 'inactive'"
                                    :label="$branch->is_active ? __('status.active') : __('status.inactive')" />
                            </td>
                            <td class="text-end">
                                @can('updateStatus', $branch)
                                    @if ($branch->is_active)
                                        <form method="POST" action="{{ route('admin.branches.deactivate', $branch) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('branches.deactivate') }}"
                                                    onclick="return confirm(@js(__('branches.confirm_deactivate')));">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.branches.activate', $branch) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('branches.activate') }}">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endcan
                                @can('update', $branch)
                                    <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                                @can('viewAny', \App\Domains\Restaurant\Models\DiningTable::class)
                                    <a href="{{ route('admin.tables.index', $branch) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-grid"></i>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">{{ __('branches.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $branches->links() }}
    </div>
@endsection
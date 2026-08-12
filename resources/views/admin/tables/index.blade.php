@extends('layouts.app')

@section('title', __('tables.title', ['branch' => $branch->getTranslation('name', app()->getLocale())]))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ __('tables.title', ['branch' => $branch->getTranslation('name', app()->getLocale())]) }}</h1>
            <p class="text-muted mb-0">{{ $branch->address ?? '' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.branches.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>{{ __('tables.back_to_branches') }}
            </a>
            @can('create', \App\Domains\Restaurant\Models\DiningTable::class)
                <a href="{{ route('admin.tables.create', $branch) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('tables.new') }}
                </a>
            @endcan
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>{{ __('tables.table_no') }}</th>
                        <th>{{ __('tables.seats') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('tables.qr_code') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tables as $table)
                        <tr>
                            <td>{{ $table->id }}</td>
                            <td>{{ $table->table_number }}</td>
                            <td>{{ $table->seats_count }}</td>
                            <td>
                                <x-status-badge :status="$table->status" />
                                @if ($table->status_reason)
                                    <div class="text-muted small mt-1">{{ $table->status_reason }}</div>
                                @endif
                            </td>
                            <td>
                                @can('update', $table)
                                    <a href="{{ route('admin.tables.edit', $table) }}" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-qr-code me-1"></i>{{ __('tables.qr_manage') }}
                                    </a>
                                @endcan
                            </td>
                            <td class="text-end">
                                @if ($table->status === 'inactive')
                                    @can('updateStatus', $table)
                                        <form method="POST" action="{{ route('admin.tables.activate', $table) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('tables.activate') }}">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    @can('delete', $table)
                                        <form method="POST" action="{{ route('admin.tables.deactivate', $table) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm(@js(__('tables.confirm_deactivate')));">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                                @can('update', $table)
                                    <a href="{{ route('admin.tables.edit', $table) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">{{ __('tables.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $tables->links() }}
    </div>
@endsection
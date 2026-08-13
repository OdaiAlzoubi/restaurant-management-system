@extends('layouts.app')

@section('title', __('menu.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('menu.title') }}</h1>
        <div class="d-flex gap-2">
            @can('view-menu')
                <a href="{{ route('menu.items.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-list-ul me-1"></i>{{ __('menu.items') }}
                </a>
            @endcan
            @can('create', \App\Domains\Menu\Models\MenuCategory::class)
                <a href="{{ route('menu.categories.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('menu.new_category') }}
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
                        <th>{{ __('common.name') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('menu.items') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>{{ $category->sort_order }}</td>
                            <td>
                                <strong>{{ $category->getTranslation('name', app()->getLocale()) }}</strong>
                            </td>
                            <td>
                                <x-status-badge :status="$category->is_active ? 'active' : 'inactive'"
                                    :label="$category->is_active ? __('status.active') : __('status.inactive')" />
                            </td>
                            <td>{{ __('menu.items_count', ['count' => $category->items_count]) }}</td>
                            <td class="text-end">
                                @can('manage-menu')
                                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('menu.reorder') }}">
                                        <form method="POST" action="{{ route('menu.categories.move-up', $category) }}" class="d-inline js-move-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $category->id }}">
                                            <button type="submit" class="btn btn-outline-secondary" title="{{ __('menu.move_up') }}">
                                                <i class="bi bi-arrow-up"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('menu.categories.move-down', $category) }}" class="d-inline js-move-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $category->id }}">
                                            <button type="submit" class="btn btn-outline-secondary" title="{{ __('menu.move_down') }}">
                                                <i class="bi bi-arrow-down"></i>
                                            </button>
                                        </form>
                                    </div>
                                    @if ($category->is_active)
                                        <form method="POST" action="{{ route('menu.categories.deactivate', $category) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="{{ __('menu.deactivate') }}"
                                                    onclick="return confirm(@js(__('menu.confirm_deactivate')));">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('menu.categories.activate', $category) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('menu.activate') }}">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('menu.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('menu.edit') }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('menu.categories.destroy', $category) }}" class="d-inline"
                                          onsubmit="return confirm(@js(__('menu.confirm_delete_category')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('common.delete') }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">{{ __('menu.empty_categories') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/menu.js')
@endpush
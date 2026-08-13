@extends('layouts.app')

@section('title', __('menu.items_title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('menu.items_title') }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('menu.categories.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-folder me-1"></i>{{ __('menu.categories') }}
            </a>
            @can('create', \App\Domains\Menu\Models\MenuItem::class)
                <a href="{{ route('menu.items.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('menu.new_item') }}
                </a>
            @endcan
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('menu.items.index') }}" class="row g-2 align-items-end">
                <div class="col-auto">
                    <label for="category" class="form-label mb-0">{{ __('menu.filter_category') }}</label>
                </div>
                <div class="col-auto">
                    <select id="category" name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('menu.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($categoryFilter === $category->id)>
                                {{ $category->getTranslation('name', app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('menu.filter') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>{{ __('menu.image') }}</th>
                        <th>{{ __('common.name') }}</th>
                        <th>{{ __('menu.category') }}</th>
                        <th>{{ __('menu.price') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->sort_order }}</td>
                            <td>
                                @if ($item->image_path)
                                    <img src="{{ Storage::url($item->image_path) }}"
                                         alt="{{ $item->getTranslation('name', app()->getLocale()) }}"
                                         class="rounded border" style="width: 48px; height: 48px; object-fit: cover">
                                @else
                                    <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted"
                                         style="width: 48px; height: 48px">
                                        <i class="bi bi-egg-fried"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $item->getTranslation('name', app()->getLocale()) }}</strong>
                                @if ($item->getTranslation('description', app()->getLocale()))
                                    <div class="text-muted small">{{ \Illuminate\Support\Str::limit($item->getTranslation('description', app()->getLocale()), 60) }}</div>
                                @endif
                            </td>
                            <td>{{ $item->category?->getTranslation('name', app()->getLocale()) ?? '—' }}</td>
                            <td>{{ \App\Shared\Helpers\MoneyHelper::formatMoney((float) $item->price, $item->restaurant?->currency_code ?? 'USD') }}</td>
                            <td>
                                <x-status-badge :status="$item->is_active ? 'active' : 'inactive'"
                                    :label="$item->is_active ? __('status.active') : __('status.inactive')" />
                                <br>
                                <x-status-badge :status="$item->is_available ? 'available' : 'unavailable'"
                                    :label="$item->is_available ? __('status.available') : __('status.unavailable')" />
                            </td>
                            <td class="text-end">
                                @can('manage-menu')
                                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('menu.reorder') }}">
                                        <form method="POST" action="{{ route('menu.items.move-up', $item) }}" class="d-inline js-move-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <button type="submit" class="btn btn-outline-secondary" title="{{ __('menu.move_up') }}">
                                                <i class="bi bi-arrow-up"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('menu.items.move-down', $item) }}" class="d-inline js-move-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <button type="submit" class="btn btn-outline-secondary" title="{{ __('menu.move_down') }}">
                                                <i class="bi bi-arrow-down"></i>
                                            </button>
                                        </form>
                                    </div>

                                    @if ($item->is_active)
                                        <form method="POST" action="{{ route('menu.items.deactivate', $item) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="{{ __('menu.deactivate') }}"
                                                    onclick="return confirm(@js(__('menu.confirm_deactivate')));">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('menu.items.activate', $item) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('menu.activate') }}">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if ($item->is_available)
                                        <form method="POST" action="{{ route('menu.items.unavailable', $item) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('menu.make_unavailable') }}"
                                                    onclick="return confirm(@js(__('menu.confirm_unavailable')));">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('menu.items.available', $item) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('menu.make_available') }}">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('menu.items.edit', $item) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('menu.edit') }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('menu.items.destroy', $item) }}" class="d-inline"
                                          onsubmit="return confirm(@js(__('menu.confirm_delete_item')));">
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
                            <td colspan="7" class="text-center text-muted py-4">{{ __('menu.empty_items') }}</td>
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
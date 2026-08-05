@extends('layouts.app')

@section('title', __('menu.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('menu.title') }}</h1>
        <div>
            <a href="{{ route('admin.menu.items.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('menu.new_item') }}
            </a>
            <a href="{{ route('admin.menu.categories.create') }}" class="btn btn-outline-primary">
                <i class="bi bi-folder-plus me-1"></i>{{ __('menu.new_category') }}
            </a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.menu.categories.reorder') }}" method="POST">
                @csrf
                <div class="list-group">
                    @forelse ($categories as $category)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-secondary me-2">#{{ $category->sort_order }}</span>
                                <strong>{{ $category->getTranslation('name', app()->getLocale(), false) }}</strong>
                                @if (! $category->is_active)
                                    <span class="badge bg-warning text-dark ms-1">{{ __('menu.inactive') }}</span>
                                @endif
                                <span class="badge bg-info text-dark ms-1">{{ __('menu.items_count', ['count' => $category->items->count()]) }}</span>
                            </div>
                            <div>
                                <input type="hidden" name="order[]" value="{{ $category->id }}">
                                <a href="{{ route('admin.menu.categories.edit', $category) }}"
                                    class="btn btn-sm btn-outline-secondary">{{ __('menu.edit') }}</a>
                            </div>
                        </div>

                        @foreach ($category->items as $item)
                            <div class="list-group-item ps-5 py-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-light text-dark border me-2">{{ $item->getTranslation('name', app()->getLocale(), false) }}</span>
                                    <span class="text-muted small">({{ $item->getTranslation('name', 'ar', false) ?? '—' }})</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-secondary">${{ number_format((float) $item->price, 2) }}</span>
                                    <span class="badge {{ $item->is_available ? 'bg-success' : 'bg-danger' }}">
                                        {{ $item->is_available ? __('status.available') : __('status.unavailable') }}
                                    </span>
                                    <form action="{{ route('admin.menu.items.toggle', $item) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="{{ __('menu.toggle_availability') }}">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.menu.items.edit', $item) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.menu.items.destroy', $item) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm(@js(__('menu.confirm_delete')));">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    @empty
                        <div class="text-center text-muted py-4">{{ __('menu.empty') }}</div>
                    @endforelse
                </div>

                @if ($categories->isNotEmpty())
                    <button type="submit" class="btn btn-sm btn-secondary mt-3">
                        <i class="bi bi-arrow-down-up me-1"></i>{{ __('menu.save_order') }}
                    </button>
                @endif
            </form>
        </div>
    </div>
@endsection

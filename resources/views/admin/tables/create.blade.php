@extends('layouts.app')

@section('title', __('tables.new_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('tables.create_heading', ['branch' => $branch->getTranslation('name', app()->getLocale())]) }}</h1>

    <form method="POST" action="{{ route('admin.tables.store', $branch) }}">
        @csrf

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="table_number" class="form-label">{{ __('tables.table_number') }}</label>
                        <input id="table_number" type="text"
                               class="form-control @error('table_number') is-invalid @enderror"
                               name="table_number"
                               value="{{ old('table_number') }}" required>
                        @error('table_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="seats_count" class="form-label">{{ __('tables.seats') }}</label>
                        <input id="seats_count" type="number" min="1" max="50"
                               class="form-control @error('seats_count') is-invalid @enderror"
                               name="seats_count"
                               value="{{ old('seats_count', 4) }}" required>
                        @error('seats_count')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <p class="form-text text-muted mt-3">
                    {{ __('tables.qr_auto') }}
                </p>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.tables.index', $branch) }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-qr-code me-1"></i>{{ __('tables.create_table') }}
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection

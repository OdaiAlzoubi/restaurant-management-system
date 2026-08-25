@extends('layouts.app')

@section('title', __('tables.edit_title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ __('tables.edit_heading', ['branch' => $branch->getTranslation('name', app()->getLocale())]) }}</h1>
            <p class="text-muted mb-0">{{ $branch->address ?? '' }}</p>
        </div>
        <a href="{{ route('admin.branches.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>{{ __('tables.back_to_branches') }}
        </a>
    </div>

    <form method="POST" action="{{ route('admin.tables.update', $table) }}" class="card shadow-sm">
        @csrf
        @method('PATCH')

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="table_number" class="form-label">{{ __('tables.table_number') }} <span class="text-danger">*</span></label>
                    <input id="table_number" type="text"
                           class="form-control @error('table_number') is-invalid @enderror"
                           name="table_number"
                           value="{{ old('table_number', $table->table_number) }}" required>
                    @error('table_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="seats_count" class="form-label">{{ __('tables.seats') }} <span class="text-danger">*</span></label>
                    <input id="seats_count" type="number" min="1" max="50"
                           class="form-control @error('seats_count') is-invalid @enderror"
                           name="seats_count"
                           value="{{ old('seats_count', $table->seats_count) }}" required>
                    @error('seats_count')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="status" class="form-label">{{ __('common.status') }} <span class="text-danger">*</span></label>
                    <select id="status" name="status"
                            class="form-select @error('status') is-invalid @enderror" required>
                        <option value="available" @selected(old('status', $table->status) === 'available')>{{ __('status.available') }}</option>
                        <option value="occupied" @selected(old('status', $table->status) === 'occupied')>{{ __('status.occupied') }}</option>
                        <option value="reserved" @selected(old('status', $table->status) === 'reserved')>{{ __('status.reserved') }}</option>
                        <option value="inactive" @selected(old('status', $table->status) === 'inactive')>{{ __('status.inactive') }}</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="status_reason" class="form-label">{{ __('tables.status_reason') }}</label>
                    <textarea id="status_reason" rows="2" maxlength="255"
                              class="form-control @error('status_reason') is-invalid @enderror"
                              name="status_reason">{{ old('status_reason', $table->status_reason ?? '') }}</textarea>
                    <div class="form-text">{{ __('tables.status_reason_hint') }}</div>
                    @error('status_reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="{{ route('admin.tables.index', $branch) }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ __('common.save_changes') }}
                </button>
            </div>
        </div>
    </form>

    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <i class="bi bi-qr-code me-1"></i>{{ __('tables.qr_section') }}
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-4 text-center">
                    <img src="{{ route('admin.tables.qr.preview', $table) }}" alt="{{ __('tables.qr_preview') }}"
                         class="img-fluid border rounded bg-white" style="max-height: 220px">
                </div>
                <div class="col-md-8">
                    <p class="text-muted mb-3">{{ __('tables.qr_explainer') }}</p>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('admin.tables.qr.download', $table) }}" class="btn btn-outline-primary">
                            <i class="bi bi-download me-1"></i>{{ __('tables.qr_download') }}
                        </a>
                        @can('view', $table)
                            <a href="{{ route('admin.tables.session.show', $table) }}" class="btn btn-outline-secondary">
                                <i class="bi bi-devices me-1"></i>{{ __('tables.session_view') }}
                            </a>
                        @endcan
                        @can('regenerate', $table)
                            <form method="POST" action="{{ route('admin.tables.qr.regenerate', $table) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-warning"
                                        onclick="return confirm(@js(__('tables.qr_regenerate_confirm')));">
                                    <i class="bi bi-arrow-repeat me-1"></i>{{ __('tables.qr_regenerate') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', __('menu.item_new_title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('menu.item_new_title') }}</h1>
        <a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary">{{ __('common.back') }}</a>
    </div>

    <div class="card shadow-sm" style="max-width: 760px">
        <div class="card-body">
            <form action="{{ route('admin.menu.items.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.category') }} *</label>
                        <select name="menu_category_id" class="form-select" required>
                            <option value="">{{ __('menu.select_category') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('menu_category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->getTranslation('name', 'en', false) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.price') }} *</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control"
                            value="{{ old('price') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.name_en') }} *</label>
                        <input type="text" name="name[en]" class="form-control" value="{{ old('name.en') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.name_ar') }}</label>
                        <input type="text" name="name[ar]" dir="rtl" class="form-control" value="{{ old('name.ar') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.description_en') }}</label>
                        <textarea name="description[en]" rows="3" class="form-control">{{ old('description.en') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.description_ar') }}</label>
                        <textarea name="description[ar]" dir="rtl" rows="3" class="form-control">{{ old('description.ar') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.prep_time') }}</label>
                        <input type="number" min="1" name="preparation_time_minutes" class="form-control"
                            value="{{ old('preparation_time_minutes') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.image') }}</label>
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-4">
                            <input type="checkbox" class="form-check-input" name="is_available" id="is_available" value="1" checked>
                            <label class="form-check-label" for="is_available">{{ __('common.available') }}</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">{{ __('menu.create_item') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

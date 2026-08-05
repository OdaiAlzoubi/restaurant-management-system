@extends('layouts.app')

@section('title', __('menu.category_edit_title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ __('menu.category_edit_title') }}</h1>
        <a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary">{{ __('common.back') }}</a>
    </div>

    <div class="card shadow-sm" style="max-width: 720px">
        <div class="card-body">
            <form action="{{ route('admin.menu.categories.update', $category) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.name_en') }} *</label>
                        <input type="text" name="name[en]" class="form-control"
                            value="{{ old('name.en', $category->getTranslation('name', 'en', false)) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('menu.name_ar') }}</label>
                        <input type="text" name="name[ar]" dir="rtl" class="form-control"
                            value="{{ old('name.ar', $category->getTranslation('name', 'ar', false)) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('menu.description_en') }}</label>
                        <textarea name="description[en]" rows="3" class="form-control">{{ old('description.en', $category->getTranslation('description', 'en', false)) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('menu.description_ar') }}</label>
                        <textarea name="description[ar]" dir="rtl" rows="3" class="form-control">{{ old('description.ar', $category->getTranslation('description', 'ar', false)) }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-4">
                            <input type="checkbox" class="form-check-input" name="is_active" id="is_active" value="1"
                                {{ $category->is_active ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">{{ __('common.active') }}</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">{{ __('common.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

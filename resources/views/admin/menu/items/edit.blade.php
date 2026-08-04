@extends('layouts.app')

@section('title', 'Edit Menu Item')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Edit Menu Item</h1>
        <a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>

    <div class="card shadow-sm" style="max-width: 760px">
        <div class="card-body">
            <form action="{{ route('admin.menu.items.update', $item) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Category *</label>
                        <select name="menu_category_id" class="form-select" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ $item->menu_category_id == $category->id ? 'selected' : '' }}>
                                    {{ $category->getTranslation('name', 'en', false) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Price ($) *</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control"
                            value="{{ old('price', $item->price) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Name (EN) *</label>
                        <input type="text" name="name[en]" class="form-control"
                            value="{{ old('name.en', $item->getTranslation('name', 'en', false)) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Name (AR)</label>
                        <input type="text" name="name[ar]" dir="rtl" class="form-control"
                            value="{{ old('name.ar', $item->getTranslation('name', 'ar', false)) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Description (EN)</label>
                        <textarea name="description[en]" rows="3" class="form-control">{{ old('description.en', $item->getTranslation('description', 'en', false)) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Description (AR)</label>
                        <textarea name="description[ar]" dir="rtl" rows="3" class="form-control">{{ old('description.ar', $item->getTranslation('description', 'ar', false)) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preparation time (minutes)</label>
                        <input type="number" min="1" name="preparation_time_minutes" class="form-control"
                            value="{{ old('preparation_time_minutes', $item->preparation_time_minutes) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Image</label>
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                        @if ($item->image_path)
                            <div class="form-text">Current image: {{ basename($item->image_path) }} — upload a new file to replace it.</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-4">
                            <input type="checkbox" class="form-check-input" name="is_available" id="is_available" value="1"
                                {{ $item->is_available ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_available">Available</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection

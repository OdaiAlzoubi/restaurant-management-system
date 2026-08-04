@extends('layouts.app')

@section('title', 'New Category')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">New Category</h1>
        <a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>

    <div class="card shadow-sm" style="max-width: 720px">
        <div class="card-body">
            <form action="{{ route('admin.menu.categories.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Name (EN) *</label>
                        <input type="text" name="name[en]" class="form-control @error('name.en') is-invalid @enderror"
                            value="{{ old('name.en') }}" required>
                        @error('name.en')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Name (AR)</label>
                        <input type="text" name="name[ar]" dir="rtl" class="form-control @error('name.ar') is-invalid @enderror"
                            value="{{ old('name.ar') }}">
                        @error('name.ar')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description (EN)</label>
                        <textarea name="description[en]" rows="3" class="form-control">{{ old('description.en') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description (AR)</label>
                        <textarea name="description[ar]" dir="rtl" rows="3" class="form-control">{{ old('description.ar') }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-4">
                            <input type="checkbox" class="form-check-input" name="is_active" id="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
@endsection

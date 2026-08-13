@php
    $category ??= new \App\Domains\Menu\Models\MenuCategory();
    $descriptionEn = old('description.en', $category->getTranslation('description', 'en') ?? '');
    $descriptionAr = old('description.ar', $category->getTranslation('description', 'ar') ?? '');
@endphp

<div class="card shadow-sm" style="max-width: 760px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name_en" class="form-label">{{ __('menu.name_en') }} <span class="text-danger">*</span></label>
                <input id="name_en" type="text"
                       class="form-control @error('name.en') is-invalid @enderror"
                       name="name[en]"
                       value="{{ old('name.en', $category->getTranslation('name', 'en') ?? '') }}"
                       required>
                @error('name.en')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="name_ar" class="form-label">{{ __('menu.name_ar') }} <span class="text-danger">*</span></label>
                <input id="name_ar" type="text" dir="rtl"
                       class="form-control @error('name.ar') is-invalid @enderror"
                       name="name[ar]"
                       value="{{ old('name.ar', $category->getTranslation('name', 'ar') ?? '') }}"
                       required>
                @error('name.ar')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="description_en" class="form-label">{{ __('menu.description_en') }}</label>
                <textarea id="description_en" name="description[en]" rows="3"
                          class="form-control @error('description.en') is-invalid @enderror">{{ $descriptionEn }}</textarea>
                @error('description.en')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($descriptionEn === '' && ! $errors->has('description.en'))
                    <div class="form-text"><span class="badge text-bg-warning">{{ __('menu.empty_description') }}</span></div>
                @endif
            </div>

            <div class="col-md-6">
                <label for="description_ar" class="form-label">{{ __('menu.description_ar') }}</label>
                <textarea id="description_ar" name="description[ar]" dir="rtl" rows="3"
                          class="form-control @error('description.ar') is-invalid @enderror">{{ $descriptionAr }}</textarea>
                @error('description.ar')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($descriptionAr === '' && ! $errors->has('description.ar'))
                    <div class="form-text"><span class="badge text-bg-warning">{{ __('menu.empty_description') }}</span></div>
                @endif
            </div>

            <div class="col-md-4">
                <div class="form-check form-switch mt-2">
                    <input id="is_active" type="checkbox"
                           class="form-check-input @error('is_active') is-invalid @enderror"
                           name="is_active" value="1"
                           @checked((bool) old('is_active', $category->is_active ?? true))>
                    <label class="form-check-label" for="is_active">{{ __('common.active') }}</label>
                    @error('is_active')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-4 d-flex justify-content-end gap-2">
    <a href="{{ route('menu.categories.index') }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>{{ $submitLabel }}
    </button>
</div>
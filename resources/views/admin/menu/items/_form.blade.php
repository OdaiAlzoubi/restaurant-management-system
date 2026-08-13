@php
    $item ??= new \App\Domains\Menu\Models\MenuItem();
    $descriptionEn = old('description.en', $item->getTranslation('description', 'en') ?? '');
    $descriptionAr = old('description.ar', $item->getTranslation('description', 'ar') ?? '');
@endphp

<div class="card shadow-sm" style="max-width: 820px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="menu_category_id" class="form-label">{{ __('menu.category') }} <span class="text-danger">*</span></label>
                <select id="menu_category_id" name="menu_category_id"
                        class="form-select @error('menu_category_id') is-invalid @enderror" required>
                    <option value="">{{ __('menu.select_category') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('menu_category_id', $item->menu_category_id ?? 0) === $category->id)>
                            {{ $category->getTranslation('name', app()->getLocale()) }}
                        </option>
                    @endforeach
                </select>
                @error('menu_category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="price" class="form-label">{{ __('menu.price') }} <span class="text-danger">*</span></label>
                <input id="price" type="number" step="0.01" min="0" max="99999999.99" name="price"
                       class="form-control @error('price') is-invalid @enderror"
                       value="{{ old('price', $item->price ?? '') }}" required>
                @error('price')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="name_en" class="form-label">{{ __('menu.name_en') }} <span class="text-danger">*</span></label>
                <input id="name_en" type="text"
                       class="form-control @error('name.en') is-invalid @enderror"
                       name="name[en]"
                       value="{{ old('name.en', $item->getTranslation('name', 'en') ?? '') }}"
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
                       value="{{ old('name.ar', $item->getTranslation('name', 'ar') ?? '') }}"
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
                           @checked((bool) old('is_active', $item->is_active ?? true))>
                    <label class="form-check-label" for="is_active">{{ __('common.active') }}</label>
                    @error('is_active')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-check form-switch mt-2">
                    <input id="is_available" type="checkbox"
                           class="form-check-input @error('is_available') is-invalid @enderror"
                           name="is_available" value="1"
                           @checked((bool) old('is_available', $item->is_available ?? true))>
                    <label class="form-check-label" for="is_available">{{ __('common.available') }}</label>
                    @error('is_available')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="col-md-4">
                <label for="image" class="form-label">{{ __('menu.image') }}</label>
                <input id="image" type="file" name="image"
                       accept="image/jpeg,image/png,image/webp"
                       class="form-control js-image-input @error('image') is-invalid @enderror"
                       data-preview="image-preview">
                @error('image')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <img id="image-preview" class="d-none mt-2 rounded border" style="max-width: 100%; height: 96px; object-fit: cover"
                     alt="{{ __('menu.image_preview') }}">
            </div>
        </div>

        @if ($item->exists && $item->image_path)
            <div class="mt-3 p-3 border rounded bg-light">
                <div class="d-flex align-items-center gap-3">
                    <img src="{{ Storage::url($item->image_path) }}" class="rounded" style="width: 96px; height: 96px; object-fit: cover"
                         alt="{{ $item->getTranslation('name', app()->getLocale()) }}">
                    <div>
                        <div class="text-muted small">{{ __('menu.current_image') }} {{ basename($item->image_path) }}</div>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="remove_image" id="remove_image" value="1">
                            <label class="form-check-label text-danger" for="remove_image">{{ __('menu.remove_image') }}</label>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($item->exists && $branches->isNotEmpty())
            <div class="mt-4">
                <h2 class="h6 mb-2">{{ __('menu.branch_overrides') }}</h2>

                @foreach ($branches as $branch)
                    @php
                        $override = $item->branchOverrides->firstWhere('branch_id', $branch->id);
                        $key = 'branch_overrides.'.$branch->id;
                        $checked = (bool) old($key.'.enabled', $override !== null);
                        $availOld = old($key.'.is_available_override');
                        $availValue = $availOld !== null
                            ? (string) $availOld
                            : ($override === null ? '' : ($override->is_available_override ? '1' : '0'));
                    @endphp
                    <div class="border rounded p-2 mb-2">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input branch-override-toggle"
                                           id="override-{{ $branch->id }}"
                                           name="{{ $key }}[enabled]" value="1"
                                           data-target="#override-row-{{ $branch->id }}"
                                           @checked($checked)>
                                    <label class="form-check-label" for="override-{{ $branch->id }}">
                                        {{ __('menu.override_branch') }}
                                    </label>
                                    <div class="text-muted small">{{ $branch->getTranslation('name', app()->getLocale()) }}</div>
                                </div>
                            </div>
                            <div class="col-md-9" id="override-row-{{ $branch->id }}">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-6">
                                        <input type="number" step="0.01" min="0" max="99999999.99"
                                               name="{{ $key }}[price_override]"
                                               class="form-control form-control-sm js-branch-input"
                                               placeholder="{{ __('menu.override_price') }}"
                                               value="{{ old($key.'.price_override', $override?->price_override ?? '') }}"
                                               @disabled(! $checked)>
                                    </div>
                                    <div class="col-md-4">
                                        <select name="{{ $key }}[is_available_override]"
                                                class="form-select form-select-sm js-branch-input"
                                                @disabled(! $checked)>
                                            <option value="">{{ __('menu.inherit') }}</option>
                                            <option value="1" @selected($availValue === '1')>{{ __('status.available') }}</option>
                                            <option value="0" @selected($availValue === '0')>{{ __('status.unavailable') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="hidden" name="{{ $key }}[branch_id]" value="{{ $branch->id }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<div class="mt-4 d-flex justify-content-end gap-2">
    <a href="{{ route('menu.items.index') }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>{{ $submitLabel }}
    </button>
</div>
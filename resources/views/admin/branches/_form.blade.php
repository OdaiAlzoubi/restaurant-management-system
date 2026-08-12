<form method="POST" action="{{ $action }}">
    @csrf
    @method($method)

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name_en" class="form-label">{{ __('branches.name_en') }} <span class="text-danger">*</span></label>
                    <input id="name_en" type="text"
                           class="form-control @error('name.en') is-invalid @enderror"
                           name="name[en]"
                           value="{{ old('name.en', $branch->getTranslation('name', 'en') ?? '') }}"
                           required>
                    @error('name.en')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="name_ar" class="form-label">{{ __('branches.name_ar') }}</label>
                    <input id="name_ar" type="text"
                           class="form-control @error('name.ar') is-invalid @enderror"
                           name="name[ar]"
                           value="{{ old('name.ar', $branch->getTranslation('name', 'ar') ?? '') }}"
                           dir="rtl">
                    @error('name.ar')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="code" class="form-label">{{ __('branches.code') }} <span class="text-danger">*</span></label>
                    <input id="code" type="text"
                           class="form-control text-uppercase @error('code') is-invalid @enderror"
                           name="code"
                           value="{{ old('code', $branch->code ?? '') }}"
                           required>
                    <div class="form-text">{{ __('branches.code_hint') }}</div>
                    @error('code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="address" class="form-label">{{ __('common.address') }}</label>
                    <input id="address" type="text"
                           class="form-control @error('address') is-invalid @enderror"
                           name="address"
                           value="{{ old('address', $branch->address ?? '') }}">
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="phone" class="form-label">{{ __('common.phone') }}</label>
                    <input id="phone" type="text"
                           class="form-control @error('phone') is-invalid @enderror"
                           name="phone"
                           value="{{ old('phone', $branch->phone ?? '') }}">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="timezone" class="form-label">{{ __('branches.timezone') }}</label>
                    <input id="timezone" type="text"
                           class="form-control @error('timezone') is-invalid @enderror"
                           name="timezone"
                           value="{{ old('timezone', $branch->timezone ?? 'UTC') }}">
                    @error('timezone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mt-2">
                        <input id="is_active" type="checkbox"
                               class="form-check-input @error('is_active') is-invalid @enderror"
                               name="is_active" value="1"
                               @checked($branch->is_active ?? true)>
                        <label class="form-check-label" for="is_active">{{ __('common.active') }}</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="{{ route('admin.branches.index') }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ $submitLabel }}
                </button>
            </div>
        </div>
    </div>
</form>
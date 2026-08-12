@extends('layouts.app')

@section('title', __('restaurant.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-shop me-2"></i>{{ __('restaurant.title') }}</h1>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.restaurant.update') }}" class="card shadow-sm">
        @csrf
        @method('PATCH')

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name_en" class="form-label">{{ __('restaurant.name_en') }} <span class="text-danger">*</span></label>
                    <input id="name_en" type="text"
                           class="form-control @error('name.en') is-invalid @enderror"
                           name="name[en]"
                           value="{{ old('name.en', $restaurant->getTranslation('name', 'en') ?? '') }}"
                           required>
                    @error('name.en')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="name_ar" class="form-label">{{ __('restaurant.name_ar') }}</label>
                    <input id="name_ar" type="text"
                           class="form-control @error('name.ar') is-invalid @enderror"
                           name="name[ar]"
                           value="{{ old('name.ar', $restaurant->getTranslation('name', 'ar') ?? '') }}"
                           dir="rtl">
                    @error('name.ar')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="slug" class="form-label">{{ __('restaurant.slug') }}</label>
                    <input id="slug" type="text"
                           class="form-control @error('slug') is-invalid @enderror"
                           name="slug"
                           value="{{ old('slug', $restaurant->slug ?? '') }}">
                    @error('slug')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="currency_code" class="form-label">{{ __('restaurant.currency_code') }} <span class="text-danger">*</span></label>
                    <input id="currency_code" type="text" maxlength="3"
                           class="form-control text-uppercase @error('currency_code') is-invalid @enderror"
                           name="currency_code"
                           value="{{ old('currency_code', $restaurant->currency_code) }}"
                           required>
                    @error('currency_code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="timezone" class="form-label">{{ __('restaurant.timezone') }}</label>
                    <input id="timezone" type="text"
                           class="form-control @error('timezone') is-invalid @enderror"
                           name="timezone"
                           value="{{ old('timezone', $restaurant->timezone ?? 'UTC') }}">
                    <div class="form-text">{{ __('restaurant.timezone_hint') }}</div>
                    @error('timezone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="tax_rate" class="form-label">{{ __('restaurant.tax_rate') }} <span class="text-danger">*</span></label>
                    <input id="tax_rate" type="number" step="0.01" min="0" max="100"
                           class="form-control @error('tax_rate') is-invalid @enderror"
                           name="tax_rate"
                           value="{{ old('tax_rate', number_format((float) $restaurant->tax_rate, 2)) }}"
                           required>
                    @error('tax_rate')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="service_charge_rate" class="form-label">{{ __('restaurant.service_charge_rate') }} <span class="text-danger">*</span></label>
                    <input id="service_charge_rate" type="number" step="0.01" min="0" max="100"
                           class="form-control @error('service_charge_rate') is-invalid @enderror"
                           name="service_charge_rate"
                           value="{{ old('service_charge_rate', number_format((float) $restaurant->service_charge_rate, 2)) }}"
                           required>
                    @error('service_charge_rate')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="default_locale" class="form-label">{{ __('restaurant.default_locale') }} <span class="text-danger">*</span></label>
                    <select id="default_locale" name="default_locale"
                            class="form-select @error('default_locale') is-invalid @enderror" required>
                        <option value="en" @selected(old('default_locale', (string) $restaurant->default_locale) === 'en')>English</option>
                        <option value="ar" @selected(old('default_locale', (string) $restaurant->default_locale) === 'ar')>العربية</option>
                    </select>
                    @error('default_locale')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">{{ __('restaurant.supported_locales') }}</label>
                    @php($supportedLocales = old('supported_locales', $restaurant->supported_locales ?? []))
                    <div class="form-check form-check-inline">
                        <input class="form-check-input @error('supported_locales') is-invalid @enderror" type="checkbox" name="supported_locales[]" value="en"
                               id="localeEn" @checked(in_array('en', $supportedLocales))>
                        <label class="form-check-label" for="localeEn">English</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input @error('supported_locales') is-invalid @enderror" type="checkbox" name="supported_locales[]" value="ar"
                               id="localeAr" @checked(in_array('ar', $supportedLocales))>
                        <label class="form-check-label" for="localeAr">العربية</label>
                    </div>
                    @error('supported_locales')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mt-2">
                        <input id="is_active" type="checkbox"
                               class="form-check-input @error('is_active') is-invalid @enderror"
                               name="is_active" value="1"
                               @checked(old('is_active', $restaurant->is_active ?? true))>
                        <label class="form-check-label" for="is_active">{{ __('restaurant.is_active') }}</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="logo_path" class="form-label">{{ __('restaurant.logo_path') }}</label>
                    <input id="logo_path" type="text"
                           class="form-control @error('logo_path') is-invalid @enderror"
                           name="logo_path"
                           value="{{ old('logo_path', $restaurant->logo_path ?? '') }}">
                    @error('logo_path')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if ($restaurant->logo_path)
                        <div class="mt-2">
                            <span class="form-text">{{ __('restaurant.logo_current') }}</span>
                            <img src="{{ Storage::url($restaurant->logo_path) }}" class="d-block mt-1 border rounded" style="max-height: 80px"
                                 alt="{{ __('restaurant.logo_current') }}">
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>{{ __('restaurant.save') }}
            </button>
        </div>
    </form>
@endsection
@extends('layouts.app')

@section('title', __('settings.title'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-gear me-2"></i>{{ __('settings.title') }}</h1>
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

    <form method="POST" action="{{ route('admin.settings.update') }}" class="card shadow-sm">
        @csrf
        @method('PUT')

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings.tax_rate') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate"
                        value="{{ old('tax_rate', number_format((float) $restaurant->tax_rate, 2)) }}"
                        class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings.service_charge_rate') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="service_charge_rate"
                        value="{{ old('service_charge_rate', number_format((float) $restaurant->service_charge_rate, 2)) }}"
                        class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings.default_locale') }}</label>
                    <select name="default_locale" class="form-select" required>
                        <option value="en" @selected((string) $restaurant->default_locale === 'en')>English</option>
                        <option value="ar" @selected((string) $restaurant->default_locale === 'ar')>العربية</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('settings.currency_code') }}</label>
                    <input type="text" name="currency_code" maxlength="3" class="form-control text-uppercase"
                        value="{{ old('currency_code', $restaurant->currency_code) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('settings.supported_locales') }}</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="supported_locales[]" value="en"
                            id="localeEn" @checked(in_array('en', $restaurant->supported_locales ?? []))>
                        <label class="form-check-label" for="localeEn">English</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="supported_locales[]" value="ar"
                            id="localeAr" @checked(in_array('ar', $restaurant->supported_locales ?? []))>
                        <label class="form-check-label" for="localeAr">العربية</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>{{ __('settings.save') }}
            </button>
        </div>
    </form>
@endsection
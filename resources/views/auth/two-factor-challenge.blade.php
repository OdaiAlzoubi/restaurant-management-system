@extends('layouts.guest')

@section('title', __('auth.two_factor_title'))

@section('content')
    <h2 class="h5 text-center mb-3">{{ __('auth.two_factor_heading') }}</h2>
    <p class="text-muted small mb-3">
        {{ __('auth.two_factor_intro') }}
    </p>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('common.close') }}"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('two-factor.login') }}">
        @csrf

        <div class="mb-3">
            <label for="code" class="form-label">{{ __('auth.authentication_code') }}</label>
            <input id="code" type="text" class="form-control @error('code') is-invalid @enderror"
                   name="code" inputmode="numeric" autofocus autocomplete="one-time-code">
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <p class="small text-muted text-center my-2">{{ __('auth.or') }}</p>

        <div class="mb-3">
            <label for="recovery_code" class="form-label">{{ __('auth.recovery_code') }}</label>
            <input id="recovery_code" type="text" class="form-control @error('recovery_code') is-invalid @enderror"
                   name="recovery_code" autocomplete="one-time-code">
            @error('recovery_code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-3">
            <input id="remember" type="checkbox" class="form-check-input" name="remember">
            <label for="remember" class="form-check-label">{{ __('auth.remember_me') }}</label>
        </div>

        <button type="submit" class="btn btn-primary w-100">{{ __('auth.confirm') }}</button>
    </form>
@endsection

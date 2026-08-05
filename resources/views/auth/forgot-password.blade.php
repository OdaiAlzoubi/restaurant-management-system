@extends('layouts.guest')

@section('title', __('auth.forgot_password_title'))

@section('content')
    <h2 class="h5 text-center mb-3">{{ __('auth.forgot_heading') }}</h2>
    <p class="text-muted small mb-3">
        {{ __('auth.forgot_intro') }}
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

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('common.email') }}</label>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                   name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">{{ __('auth.send_reset_link') }}</button>

        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small">{{ __('auth.back_to_sign_in') }}</a>
        </div>
    </form>
@endsection

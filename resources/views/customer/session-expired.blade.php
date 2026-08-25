@extends('layouts.app')

@section('title', __('customer.expired.title'))

@section('content')
    <div class="text-center py-5">
        <i class="bi bi-clock-history display-3 text-warning"></i>
        <h1 class="h3 mt-3">{{ __('customer.expired.heading') }}</h1>
        <p class="text-muted mx-auto" style="max-width: 520px">
            {{ __('customer.expired.message') }}
        </p>
        <p class="text-muted">{{ __('customer.expired.rescan') }}</p>
        <a href="{{ route('root') }}" class="btn btn-primary mt-2">
            <i class="bi bi-house me-1"></i>{{ __('customer.back_home') }}
        </a>
    </div>
@endsection

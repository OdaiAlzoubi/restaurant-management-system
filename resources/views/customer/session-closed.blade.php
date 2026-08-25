@extends('layouts.app')

@section('title', __('customer.closed.title'))

@section('content')
    <div class="text-center py-5">
        <i class="bi bi-check2-circle display-3 text-secondary"></i>
        <h1 class="h3 mt-3">{{ __('customer.closed.heading') }}</h1>
        <p class="text-muted mx-auto" style="max-width: 520px">
            {{ __('customer.closed.message') }}
        </p>
        <a href="{{ route('root') }}" class="btn btn-primary mt-2">
            <i class="bi bi-house me-1"></i>{{ __('customer.back_home') }}
        </a>
    </div>
@endsection

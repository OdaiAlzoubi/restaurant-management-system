@extends('layouts.app')

@section('title', __('session.title'))

@section('content')
    <div class="text-center py-5">
        <i class="bi bi-clock-history display-3 text-warning"></i>
        <h1 class="h3 mt-3">{{ __('session.heading') }}</h1>
        <p class="text-muted mx-auto" style="max-width: 520px">
            {{ __('session.intro') }}
        </p>
        <p class="text-muted">{{ __('session.rescan') }}</p>
        <a href="{{ route('root') }}" class="btn btn-primary mt-2">
            <i class="bi bi-house me-1"></i>{{ __('session.back_home') }}
        </a>
    </div>
@endsection

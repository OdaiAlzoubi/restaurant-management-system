@extends('layouts.app')

@section('title', __('users.edit_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('users.edit_heading', ['name' => $user->name]) }}</h1>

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

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header">{{ __('users.change_role') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.role.update', $user) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="role" class="form-label">{{ __('users.role') }}</label>
                            <select id="role" name="role" class="form-select" required>
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected($user->hasRole($value))>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        @can('deactivate', $user)
                            <button type="submit" class="btn btn-outline-danger">{{ __('users.deactivate') }}</button>
                        @else
                            <button type="submit" class="btn btn-outline-danger" disabled>{{ __('users.deactivate') }}</button>
                            <div class="form-text text-danger mt-2">{{ __('users.cannot_deactivate') }}</div>
                        @endcan
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm border-danger">
                <div class="card-header text-danger">{{ __('users.danger_zone') }}</div>
                <div class="card-body">
                    <p class="small text-muted">
                        {{ __('users.deactivate_help') }}
                    </p>
                    <form method="POST" action="{{ route('admin.users.deactivate', $user) }}">
                        @csrf
                        @can('deactivate', $user)
                            <button type="submit" class="btn btn-outline-danger">{{ __('users.deactivate') }}</button>
                        @else
                            <button type="submit" class="btn btn-outline-danger" disabled>{{ __('users.deactivate') }}</button>
                            <div class="form-text text-danger mt-2">{{ __('users.cannot_deactivate') }}</div>
                        @endcan
                    </form>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary mt-4">{{ __('users.back_to_list') }}</a>
@endsection
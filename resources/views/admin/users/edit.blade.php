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
                <div class="card-header">{{ __('users.edit_details') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="name" class="form-label">{{ __('users.full_name') }}</label>
                            <input id="name" type="text" class="form-control @error('name') is-invalid @enderror"
                                   name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">{{ __('common.email') }}</label>
                            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                                   name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">{{ __('common.phone') }}</label>
                            <input id="phone" type="text" class="form-control @error('phone') is-invalid @enderror"
                                   name="phone" value="{{ old('phone', $user->phone) }}">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="locale" class="form-label">{{ __('users.locale') }}</label>
                            <select id="locale" name="locale" class="form-select @error('locale') is-invalid @enderror" required>
                                <option value="en" @selected(old('locale', $user->locale) === 'en')>{{ __('users.locale_en') }}</option>
                                <option value="ar" @selected(old('locale', $user->locale) === 'ar')>{{ __('users.locale_ar') }}</option>
                            </select>
                            @error('locale')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">{{ __('common.save_changes') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header">{{ __('users.change_role') }}</div>
                <div class="card-body">
                    @php
                        $assignableRoles = array_filter(
                            \App\Domains\Auth\Support\RoleHierarchy::labels(),
                            fn (string $role) => \App\Domains\Auth\Support\RoleHierarchy::canAssign(auth()->user(), $role),
                            ARRAY_FILTER_USE_KEY,
                        );
                    @endphp
                    @if ($user->id !== auth()->id() && $assignableRoles !== [])
                        <form method="POST" action="{{ route('admin.users.role.update', $user) }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="role" class="form-label">{{ __('users.role') }}</label>
                                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                    @foreach ($assignableRoles as $value => $label)
                                        <option value="{{ $value }}" @selected($user->hasRole($value))>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary">{{ __('users.save_role') }}</button>
                        </form>
                    @else
                        <p class="small text-muted mb-0">{{ __('users.cannot_assign_role') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header">{{ __('common.status') }}</div>
                <div class="card-body">
                    <p class="small text-muted">
                        <span class="badge {{ $user->is_active ? 'bg-success' : 'bg-danger' }}">
                            {{ $user->is_active ? __('common.active') : __('common.inactive') }}
                        </span>
                        <span class="ms-1">{{ __('users.deactivate_help') }}</span>
                    </p>
                    @if ($user->is_active)
                        @can('deactivate', $user)
                            <form method="POST" action="{{ route('admin.users.deactivate', $user) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger">{{ __('users.deactivate') }}</button>
                            </form>
                        @else
                            <button type="button" class="btn btn-outline-danger" disabled>{{ __('users.deactivate') }}</button>
                            <div class="form-text text-danger mt-2">{{ __('users.cannot_deactivate') }}</div>
                        @endcan
                    @else
                        @can('updateStatus', $user)
                            @if (Route::has('admin.users.activate'))
                                <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success">{{ __('users.activate') }}</button>
                                </form>
                            @endif
                        @else
                            <button type="button" class="btn btn-outline-success" disabled>{{ __('users.activate') }}</button>
                            <div class="form-text text-danger mt-2">{{ __('users.cannot_activate') }}</div>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary mt-4">{{ __('users.back_to_list') }}</a>
@endsection
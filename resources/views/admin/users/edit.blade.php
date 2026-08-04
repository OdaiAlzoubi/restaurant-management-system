@extends('layouts.app')

@section('title', 'Edit Staff')

@section('content')
    <h1 class="h3 mb-4">Edit Staff — {{ $user->name }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header">Change role</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.role.update', $user) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select id="role" name="role" class="form-select" required>
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected($user->hasRole($value))>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        @can('deactivate', $user)
                            <button type="submit" class="btn btn-outline-danger">Deactivate account</button>
                        @else
                            <button type="submit" class="btn btn-outline-danger" disabled>Deactivate account</button>
                            <div class="form-text text-danger mt-2">You cannot deactivate this user.</div>
                        @endcan
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm border-danger">
                <div class="card-header text-danger">Danger zone</div>
                <div class="card-body">
                    <p class="small text-muted">
                        Deactivating this account prevents the user from signing in. Their data is kept.
                    </p>
                    <form method="POST" action="{{ route('admin.users.deactivate', $user) }}">
                        @csrf
                        @can('deactivate', $user)
                            <button type="submit" class="btn btn-outline-danger">Deactivate account</button>
                        @else
                            <button type="submit" class="btn btn-outline-danger" disabled>Deactivate account</button>
                            <div class="form-text text-danger mt-2">You cannot deactivate this user.</div>
                        @endcan
                    </form>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary mt-4">Back to list</a>
@endsection
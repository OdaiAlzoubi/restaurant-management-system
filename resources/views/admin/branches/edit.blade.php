@extends('layouts.app')

@section('title', 'Edit Branch')

@section('content')
    <h1 class="h3 mb-4">Edit Branch — {{ $branch->name }}</h1>

    @include('admin.branches._form', [
        'branch' => $branch,
        'action' => route('admin.branches.update', $branch),
        'method' => 'PUT',
        'submitLabel' => 'Save Changes',
    ])
@endsection
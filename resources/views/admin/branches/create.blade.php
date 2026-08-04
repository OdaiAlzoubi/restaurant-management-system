@extends('layouts.app')

@section('title', 'New Branch')

@section('content')
    <h1 class="h3 mb-4">Create Branch</h1>

    @include('admin.branches._form', [
        'branch' => new \App\Domains\Restaurant\Models\Branch(),
        'action' => route('admin.branches.store'),
        'method' => 'POST',
        'submitLabel' => 'Create Branch',
    ])
@endsection
@extends('layouts.app')

@section('title', __('branches.new_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('branches.create_heading') }}</h1>

    @include('admin.branches._form', [
        'branch' => new \App\Domains\Restaurant\Models\Branch(),
        'action' => route('admin.branches.store'),
        'method' => 'POST',
        'submitLabel' => __('branches.create_branch'),
    ])
@endsection

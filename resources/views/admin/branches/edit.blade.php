@extends('layouts.app')

@section('title', __('branches.edit_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('branches.edit_heading', ['name' => $branch->getTranslation('name', app()->getLocale())]) }}</h1>

    @include('admin.branches._form', [
        'branch' => $branch,
        'action' => route('admin.branches.update', $branch),
        'method' => 'PUT',
        'submitLabel' => __('common.save_changes'),
    ])
@endsection

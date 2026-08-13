@extends('layouts.app')

@section('title', __('menu.category_new_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('menu.category_new_title') }}</h1>

    <form method="POST" action="{{ route('menu.categories.store') }}">
        @csrf
        @include('admin.menu.categories._form', ['submitLabel' => __('menu.create_category')])
    </form>
@endsection
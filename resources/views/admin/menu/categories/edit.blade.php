@extends('layouts.app')

@section('title', __('menu.category_edit_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('menu.category_edit_title') }}</h1>

    <form method="POST" action="{{ route('menu.categories.update', $category) }}">
        @csrf
        @method('PATCH')
        @include('admin.menu.categories._form', ['submitLabel' => __('menu.update_category')])
    </form>
@endsection
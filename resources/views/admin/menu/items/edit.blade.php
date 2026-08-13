@extends('layouts.app')

@section('title', __('menu.item_edit_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('menu.item_edit_title') }}</h1>

    <form method="POST" action="{{ route('menu.items.update', $item) }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        @include('admin.menu.items._form', ['submitLabel' => __('menu.update_item')])
    </form>
@endsection
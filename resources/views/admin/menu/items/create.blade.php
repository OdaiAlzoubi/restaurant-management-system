@extends('layouts.app')

@section('title', __('menu.item_new_title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('menu.item_new_title') }}</h1>

    <form method="POST" action="{{ route('menu.items.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.menu.items._form', [
            'item' => new \App\Domains\Menu\Models\MenuItem(),
            'submitLabel' => __('menu.create_item'),
        ])
    </form>
@endsection
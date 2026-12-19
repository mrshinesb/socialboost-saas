@extends('customer.panel')
@section('title', $page->cafe() ? 'My Shop' : 'Portfolio')
@section('panel')
    @include('customer.hero')
    <div class="bar section-title">
        <h2>{{ $page->cafe() ? 'Menu' : 'Projects' }}</h2>
        @if($page->published)
            <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener">View public page ↗</a>
        @else
            <a href="{{ route('profile') }}">Private · Set up and publish →</a>
        @endif
    </div>
    <div class="columns">
        @include('customer.gallery', ['manage' => true])
        <section class="card" id="editor">
            <h2>{{ $editing ? 'Edit' : 'Add' }} {{ $page->cafe() ? 'menu item' : 'project' }}</h2>
            <form method="post" enctype="multipart/form-data" action="{{ $editing ? route('items.update', $editing) : route('items.store') }}">
                @csrf
                @if($editing) @method('PUT') @endif
                <label>{{ $page->cafe() ? 'Item name' : 'Project title' }}
                    <input name="title" value="{{ old('title', $editing?->title) }}" required maxlength="100">
                </label>
                @if($page->cafe())
                    <label>Price (€)<input type="number" step=".01" name="price" value="{{ old('price', $editing?->price) }}" min="0" max="999999.99" required></label>
                @else
                    <label>Project link<input type="url" name="url" value="{{ old('url', $editing?->url) }}" placeholder="https://"></label>
                @endif
                <label>Description<textarea name="description" rows="3" maxlength="600">{{ old('description', $editing?->description) }}</textarea></label>
                <label>{{ $editing?->image ? 'Replace photo' : 'Photo' }} · up to 2 MB<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                <button>{{ $editing ? 'Save changes' : ($page->cafe() ? 'Add menu item' : 'Add project') }}</button>
                @if($editing)<a href="{{ route('dashboard') }}">Cancel</a>@endif
            </form>
        </section>
    </div>
@endsection

@extends('customer.panel')
@section('title', $page->cafe() ? __('My Shop') : __('Portfolio'))
@section('panel')
    @include('customer.hero')
    <div class="bar section-title">
        <h2>{{ $page->cafe() ? __('Menu') : __('Projects') }}</h2>
        @if($page->published)
            <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener">{{ __('View public page ↗') }}</a>
        @else
            <a href="{{ route('profile') }}">{{ __('Private · Set up and publish →') }}</a>
        @endif
    </div>
    <div class="columns">
        @include('customer.gallery', ['manage' => true])
        <section class="card" id="editor">
            <h2>{{ $editing ? __('Edit') : __('Add') }} {{ $page->cafe() ? __('menu item') : __('project') }}</h2>
            <form method="post" enctype="multipart/form-data" action="{{ $editing ? route('items.update', $editing) : route('items.store') }}">
                @csrf
                @if($editing) @method('PUT') @endif
                <label>{{ $page->cafe() ? __('Item name') : __('Project title') }}
                    <input name="title" value="{{ old('title', $editing?->title) }}" required maxlength="100">
                </label>
                @if($page->cafe())
                    @inject('region', 'App\Services\Region')
                    <label>{{ __('Currency') }}<select name="currency">
                        @foreach($region::SYMBOLS as $key => $symbol)
                            <option value="{{ $key }}" @selected(old('currency', $editing?->currency ?? $region->currency) === $key)>{{ $key }} · {{ $symbol }}</option>
                        @endforeach
                    </select></label>
                    <label>{{ __('Price') }}<input type="number" step=".01" name="price" value="{{ old('price', $editing?->price) }}" min="0" max="999999.99" required></label>
                @else
                    <label>{{ __('Project link') }}<input type="url" name="url" value="{{ old('url', $editing?->url) }}" placeholder="https://"></label>
                @endif
                <label>{{ __('Description') }}<textarea name="description" rows="3" maxlength="600">{{ old('description', $editing?->description) }}</textarea></label>
                <label>{{ $editing?->image ? __('Replace photo') : __('Photo') }} · {{ __('up to 2 MB') }}<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                <button>{{ $editing ? __('Save changes') : ($page->cafe() ? __('Add menu item') : __('Add project')) }}</button>
                @if($editing)<a href="{{ route('dashboard') }}">{{ __('Cancel') }}</a>@endif
            </form>
        </section>
    </div>
@endsection

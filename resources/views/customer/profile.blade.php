@extends('customer.panel')
@section('title', $page->cafe() ? 'Profile' : 'Profile Settings')
@section('panel')
    <div class="columns">
        <form class="card" method="post" action="{{ route('profile.update') }}">
            @csrf @method('PUT')
            <h2>{{ $page->cafe() ? 'Café profile' : 'Profile settings' }}</h2>
            <label>{{ $page->cafe() ? 'Shop name' : 'Display name' }}<input required name="display_name" maxlength="120" value="{{ old('display_name', $page->display_name) }}"></label>
            <label>{{ $page->cafe() ? 'Opening hours' : 'Professional headline' }}<input name="headline" maxlength="120" value="{{ old('headline', $page->headline) }}"></label>
            <label>About<textarea name="bio" maxlength="700" rows="4">{{ old('bio', $page->bio) }}</textarea></label>
            <label>{{ $page->cafe() ? 'Shop address' : 'Location' }}<input name="location" value="{{ old('location', $page->location) }}" maxlength="150"></label>
            <label>Website<input name="website" type="url" value="{{ old('website', $page->website) }}" placeholder="https://"></label>
            <input type="hidden" name="published" value="0">
            <label class="remember"><input type="checkbox" name="published" value="1" @checked(old('published', $page->published))>Publish my profile and {{ $page->cafe() ? 'menu' : 'projects' }} on the web</label>
            <button>Save profile</button>
        </form>
        <form class="card" method="post" action="{{ route('category') }}">
            @csrf @method('PUT')
            <h2>Account category</h2>
            <p>Switching hides your current page. Your content stays saved in this category.</p>
            <label>Category<select name="category">
                <option value="personal" @selected(!$page->cafe())>Personal · Portfolio</option>
                <option value="cafe" @selected($page->cafe())>Café · My Shop</option>
            </select></label>
            <button>Switch category</button>
        </form>
    </div>
@endsection

@extends('customer.panel')
@section('title', $page->cafe() ? __('Profile') : __('Profile Settings'))
@section('panel')
    <div class="columns">
        <form class="card" method="post" action="{{ route('profile.update') }}">
            @csrf @method('PUT')
            <h2>{{ $page->cafe() ? __('Café profile') : __('Profile settings') }}</h2>
            <label>{{ $page->cafe() ? __('Shop name') : __('Display name') }}<input required name="display_name" maxlength="120" value="{{ old('display_name', $page->display_name) }}"></label>
            <label>{{ $page->cafe() ? __('Opening hours') : __('Professional headline') }}<input required name="headline" maxlength="120" value="{{ old('headline', $page->headline) }}"></label>
            <label>{{ __('About') }}<textarea required name="bio" maxlength="700" rows="4">{{ old('bio', $page->bio) }}</textarea></label>
            <label>{{ $page->cafe() ? __('Shop address') : __('Location') }}<input required name="location" value="{{ old('location', $page->location) }}" maxlength="150"></label>
            <label>{{ __('Address') }}<input required name="address" maxlength="255" value="{{ old('address', $page->address) }}"></label>
            <label>{{ __('Mobile number') }}<input required name="phone" type="tel" maxlength="40" value="{{ old('phone', $page->phone) }}"></label>
            <label>{{ __('Brand line') }}<input name="brand_line" maxlength="255" value="{{ old('brand_line', $page->brand_line ?: 'SB GLOBAL • Quantix ERP • CloudFolio') }}"></label>
            <label>{{ __('Card tagline') }}<input name="tagline" maxlength="255" value="{{ old('tagline', $page->tagline ?: 'Learn together. Grow together.') }}"></label>
            <label>{{ __('Website') }}<input name="website" type="url" value="{{ old('website', $page->website) }}" placeholder="https://"></label>
            <label>{{ __('Public profile language') }}
                <select name="public_language" aria-describedby="public-language-help">
                    <option value="">{{ __('Same as dashboard') }} · {{ \App\Services\Region::LANGUAGES[app()->getLocale()] }}</option>
                    @foreach(\App\Services\Region::LANGUAGES as $code => $name)
                        <option value="{{ $code }}" @selected(old('public_language', $page->public_language) === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <small id="public-language-help">{{ __('Visitors see page labels in this language. Your own text stays as written.') }}</small>
            <input type="hidden" name="published" value="0">
            <label class="remember"><input type="checkbox" name="published" value="1" @checked(old('published', $page->published))>{{ $page->cafe() ? __('Publish my profile and menu on the web') : __('Publish my profile and projects on the web') }}</label>
            <button>{{ __('Save profile') }}</button>
        </form>
        <aside style="display:grid;gap:18px;min-width:0">
        @include('customer.preferences')
        <section class="card"><h2>{{ __('Sign-in details') }}</h2><p>{{ __('Username') }} <strong>{{ auth()->user()->username }}</strong></p><p>{{ auth()->user()->email }}</p></section>
        <section class="card">
            <h2>{{ __('Profile video') }}</h2>
            <p>{{ __('Shown on your published page when Kinetic is applied. Preview it in') }} <a href="{{ route('templates.index') }}">{{ __('Templates') }}</a>.</p>
            @if($page->profile_video)
                <video controls playsinline muted style="width:100%;margin-top:16px;border-radius:12px" src="{{ route('page.video',$page->public_id) }}?v={{ $page->updated_at->timestamp }}"></video>
                <form method="post" action="{{ route('profile.video.delete') }}">
                    @csrf @method('DELETE')
                    <button class="remove">{{ __('Remove video') }}</button>
                </form>
            @endif
            <form method="post" enctype="multipart/form-data" action="{{ route('profile.video') }}">
                @csrf
                <small>{{ strtoupper(implode(', ', \App\Services\ProfileVideo::extensions())) }}</small>
                <label>{{ __('Up to 5 seconds and 5 MB') }}
                    <input type="file" name="video" accept="video/*,image/gif,.{{ implode(',.', \App\Services\ProfileVideo::extensions()) }}" required>
                </label>
                <button>{{ $page->profile_video ? __('Replace video') : __('Upload video') }}</button>
            </form>
        </section>
        <form class="card" method="post" action="{{ route('category') }}">
            @csrf @method('PUT')
            <h2>{{ __('Account category') }}</h2>
            <p>{{ __('Switching hides your current page. Your content stays saved in this category.') }}</p>
            <label>{{ __('Category') }}<select name="category">
                <option value="personal" @selected(!$page->cafe())>{{ __('Personal · Portfolio') }}</option>
                <option value="cafe" @selected($page->cafe())>{{ __('Café · My Shop') }}</option>
            </select></label>
            <button>{{ __('Switch category') }}</button>
        </form>
        </aside>
    </div>
@endsection

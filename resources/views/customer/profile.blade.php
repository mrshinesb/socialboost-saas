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
        <aside style="display:grid;gap:18px;min-width:0">
        <section class="card"><h2>Sign-in details</h2><p>Username <strong>{{ auth()->user()->username }}</strong></p><p>{{ auth()->user()->email }}</p></section>
        @unless($page->cafe())
            <section class="card">
                <h2>Profile video</h2>
                <p>Shown on your published page when Kinetic is applied. Preview it in <a href="{{ route('templates.index') }}">Templates</a>.</p>
                @if($page->profile_video)
                    <video controls playsinline muted style="width:100%;margin-top:16px;border-radius:12px" src="{{ route('page.video',$page->public_id) }}?v={{ $page->updated_at->timestamp }}"></video>
                    <form method="post" action="{{ route('profile.video.delete') }}">
                        @csrf @method('DELETE')
                        <button class="remove">Remove video</button>
                    </form>
                @endif
                <form method="post" enctype="multipart/form-data" action="{{ route('profile.video') }}">
                    @csrf
                    <label>MP4 (H.264) · up to 5 seconds and 5 MB
                        <input type="file" name="video" accept="video/mp4" required>
                    </label>
                    <button>{{ $page->profile_video ? 'Replace video' : 'Upload video' }}</button>
                </form>
            </section>
        @endunless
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
        </aside>
    </div>
@endsection

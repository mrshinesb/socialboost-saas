@extends('admin.layout')
@section('title','Settings')
@section('heading','Settings')
@section('content')
    <h1>Favicon and email logo</h1>
    @if(session('status'))<p role="status" class="badge good">{{ session('status') }}</p>@endif
    <div class="details">
        <section class="card editor">
            <div class="controls">
                <img src="{{ $branding->url() }}" width="64" height="64" alt="Current favicon">
                <h2>{{ $branding->customized() ? 'Custom logo' : 'SocialBoost default' }}</h2>
            </div>
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}">
                @csrf
                @method('PUT')
                <label>Choose a square image<input type="file" name="favicon" required accept="image/png,image/jpeg"></label>
                <p class="muted">PNG or JPEG up to 2 MB. Use 32–2048 pixels per side. We recommend 512 × 512.</p>
                @error('favicon')<p class="badge warn" role="alert">{{ $message }}</p>@enderror
                <button class="btn">Save logo</button>
            </form>
            @if($branding->customized())
                <form class="block" method="post" action="{{ route('admin.settings.reset') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn danger">Restore SocialBoost logo</button>
                </form>
            @endif
        </section>
        <section class="card">
            <h2>Where it appears</h2>
            <p>This icon appears in browser tabs and inside verification, password reset and username reminder emails.</p>
            <p class="muted">To update the sender photo beside your name in inboxes, upload the same image in your email provider’s profile settings.</p>
            <a href="{{ $branding->url() }}" download="socialboost-logo.png">Download current logo</a>
        </section>
    </div>
    @include('admin.region')
@endsection

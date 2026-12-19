<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · SocialBoost</title>
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
</head>
<body>
<header>
    <div class="wrap bar">
        <a class="brand" href="{{ route('dashboard') }}">
            <svg width="35" height="35" viewBox="0 0 36 36" aria-hidden="true">
                <rect width="36" height="36" rx="11" fill="#5843db"/>
                <path d="M7 23l8-8 5 5 9-10m-8 0h8v8" stroke="#dcff94" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
            </svg>SocialBoost
        </a>
        @auth
            <form class="identity" method="post" action="{{ route('logout') }}">
                @csrf
                @unless(auth()->user()->needsVerification())<a href="{{ route('plans') }}">{{ __('Plans') }}</a>@endunless
                <span>{{ auth()->user()->name }}</span>
                <button class="secondary">{{ __('Sign out') }}</button>
            </form>
        @else
            <a href="{{ route('admin.login') }}">{{ __('Admin sign in ↗') }}</a>
        @endauth
    </div>
</header>
@yield('content')
</body>
</html>

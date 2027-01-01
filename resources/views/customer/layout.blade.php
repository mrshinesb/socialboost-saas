<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · CloudFolio</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
    @stack('styles')
</head>
<body class="cf-shell">
<header class="site-header">
    <div class="wrap bar">
        <a class="brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('cloudfolio-wordmark.webp') }}" width="156" height="52" alt="CloudFolio">
        </a>
        @auth
            <form class="identity" method="post" action="{{ route('logout') }}">
                @csrf
                @unless(auth()->user()->needsVerification())<a href="{{ route('plans') }}">{{ __('Plans') }}</a>@endunless
                <span>{{ auth()->user()->name }}</span>
                <button class="secondary">{{ __('Sign out') }}</button>
            </form>
        @endauth
    </div>
</header>
@yield('content')
</body>
</html>

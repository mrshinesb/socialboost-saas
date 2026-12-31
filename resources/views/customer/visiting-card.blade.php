<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->display_name }} · {{ __('Visiting Card') }}</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('customer.css') }}?v=ram-black-gold-1">
</head>
<body class="visiting-page">
<main class="wrap cf-enter visiting-card visiting-card--{{ $page->personalTemplate('visiting-card') }}">
    @include('customer.visiting-card-content')
    @if(auth()->id() === $page->user_id && ! auth()->user()->needsVerification())
        <p><a href="{{ route('profile') }}">{{ __('Edit profile details') }}</a></p>
        @if(session('saved'))<p role="status">{{ __(session('saved')) }}</p>@endif
        @error('template')<p role="alert">{{ $message }}</p>@enderror
        @include('customer.personal-template-picker', ['kind' => 'visiting-card'])
    @endif
</main>
</body>
</html>

<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->display_name }} · {{ __('Visiting Card') }}</title>
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
    <link rel="stylesheet" href="{{ asset('visiting-card.css') }}">
    <script defer src="{{ asset('visiting-card.js') }}"></script>
</head>
<body class="cf-card-page">
<main class="wrap cf-card-public">
    <div class="cf-card-controls">
        @if(auth()->id() === $page->user_id && ! auth()->user()->needsVerification())
            <a href="{{ route('visiting-card.manage') }}">{{ __('Edit card details') }}</a>
        @endif
        <button type="button" class="secondary" data-card-share>{{ __('Share link') }}</button>
        <button type="button" class="secondary" data-card-print>{{ __('Print / Save PDF') }}</button>
    </div>
    @include('customer.visiting-card-sheet')
</main>
</body>
</html>

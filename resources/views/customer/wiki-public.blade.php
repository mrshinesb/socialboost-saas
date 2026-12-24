<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->wikiTitle() }} · CloudFolio</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
</head>
<body>
<main class="wrap dashboard cf-enter">
    <section class="wiki-template wiki-template--{{ $page->personalTemplate('wiki') }}">
        <header class="wiki-heading">
            <h1>{{ $page->wikiTitle() }}</h1>
            <p>{{ $page->display_name }}</p>
        </header>
        @include('customer.wiki-entries')
    </section>
</main>
</body>
</html>

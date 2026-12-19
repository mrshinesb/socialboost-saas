<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->display_name }} · SocialBoost</title>
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
    <link rel="stylesheet" href="{{ asset('templates.css') }}">
</head>
@php($design = $preview ?? $page->template ?? \App\Models\PageTemplate::where('category',$page->category)->where('is_default',true)->first())
<body class="design theme-{{ $design?->layout ?? 'classic' }} palette-{{ $design?->palette ?? 'iris' }}">
@if(isset($preview))
    <div class="preview-strip">
        <a href="{{ $back }}">← Templates</a>
        <strong>Preview · {{ $design->name }} · {{ $design->price() }}</strong>
    </div>
@endif
<main class="wrap dashboard {{ $page->cafe() ? 'cafe' : 'personal' }}">
    @include('customer.hero')
    <section class="collection">
        <h2 class="section-title">{{ $page->cafe() ? 'Menu' : 'Projects' }}</h2>
        @include('customer.gallery', ['manage' => false])
    </section>
</main>
</body>
</html>

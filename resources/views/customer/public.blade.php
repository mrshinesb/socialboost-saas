<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->display_name }} · SocialBoost</title>
    @php($design = $preview ?? $page->template ?? \App\Models\PageTemplate::where('category',$page->category)->where('is_default',true)->first())
    @if($design?->layout === 'kinetic')
        <link rel="stylesheet" href="{{ asset('kinetic/style.css') }}">
        <script src="{{ asset('kinetic/motion.js') }}" defer></script>
    @else
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
    <link rel="stylesheet" href="{{ asset('templates.css') }}">
    @endif
</head>
<body class="design theme-{{ $design?->layout ?? 'classic' }} palette-{{ $design?->palette ?? 'iris' }}">
@if(isset($preview))
    <div class="preview-strip">
        <a href="{{ $back }}">{{ auth()->check() ? "← Templates" : "Create account →" }}</a>
        <strong>Preview · {{ $design->name }} · {{ $design->price() }}</strong>
    </div>
@endif
@if($design?->package_id)
    <iframe title="{{ $design->name }}" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer"
        style="display:block;width:100%;height:100dvh;border:0" srcdoc="{{ app(\App\Services\TemplatePackage::class)->render($design,$page) }}"></iframe>
@elseif($design?->layout === 'kinetic')
    @include('customer.kinetic')
@else
<main class="wrap dashboard {{ $page->cafe() ? 'cafe' : 'personal' }}">
    @include('customer.hero')
    <section class="collection">
        <h2 class="section-title">{{ $page->cafe() ? __('Menu') : __('Projects') }}</h2>
        @include('customer.gallery', ['manage' => false])
    </section>
</main>
@endif
</body>
</html>

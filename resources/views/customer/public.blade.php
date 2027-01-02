<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($preview) && !$page->exists ? $preview->name : $page->display_name }} · CloudFolio</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    @php($design = $preview ?? $page->template ?? \App\Models\PageTemplate::where('category',$page->category)->where('is_default',true)->first())
    @if($design?->layout === 'paper')
        <link rel="stylesheet" href="{{ asset('folio/paper.css') }}">
    @elseif($design?->layout === 'kinetic')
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
        @if($back)
        <a href="{{ $back }}">{{ isset($draft) ? __('Back to editor') : (auth()->check() ? __('← Templates') : __('Create account →')) }}</a>
        @endif
        @if($canEditPaper ?? false)
            <div class="paper-tabs"><a href="{{ route('templates.paper.edit', [$preview,'visual'=>1]) }}">{{ __('Edit') }}</a><b aria-current="page">{{ __('Preview') }}</b></div>
        @endif
        <strong>{{ __('Preview') }} · {{ $design->name }} · {{ $design->price() }}</strong>
    </div>
@endif
@if($design?->layout === 'paper')
    @include('paper.show')
@elseif($design?->package_id)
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
@if(!isset($preview) && $page->published)
    <footer class="public-profile-footer">
        <span>© {{ now()->year }} CloudFolio</span>
        <nav class="public-profile-links" aria-label="{{ __('Footer') }}">
            <a href="{{ $page->visitingCardUrl() }}">{{ __('Visiting Card') }}</a>
            <a href="{{ route('customer.privacy') }}">{{ __('Privacy policy') }}</a>
            <a href="{{ route('customer.support') }}">{{ __('Support') }}</a>
        </nav>
    </footer>
@endif
</body>
</html>

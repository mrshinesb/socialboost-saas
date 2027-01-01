<article class="visiting-ram visiting-ram--back">
    <div class="visiting-ram__contact">
        <p class="visiting-ram__back-label">{{ __('CONTACT') }}</p>
        <p class="visiting-ram__brands">{{ $page->brand_line ?: 'SB GLOBAL  •  Quantix ERP  •  CloudFolio' }}</p>
        @if($page->phone)<p class="visiting-ram__back-line">{{ $page->phone }}</p>@endif
        @if($page->address)<p class="visiting-ram__back-line">{{ $page->address }}</p>@endif
        @if($page->location)<p class="visiting-ram__back-line">{{ $page->location }}</p>@endif
        @if($page->website)<p class="visiting-ram__back-line">{{ $page->website }}</p>@endif
        <p class="visiting-ram__tagline">{{ $page->tagline ?: 'Learn together. Grow together.' }}</p>
    </div>
    @include('customer.visiting-card-portrait', ['side' => 'back'])
</article>

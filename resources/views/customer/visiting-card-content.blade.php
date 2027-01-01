<article class="cf-card-face cf-card-front">
    @include('customer.visiting-card-portrait', ['side' => 'front'])
    <h3>{{ $page->display_name }}</h3>
    @if($page->headline)<p class="cf-card-role">{{ $page->headline }}</p>@endif
    @if($page->bio)<p class="cf-card-bio">{{ $page->bio }}</p>@endif
    <hr>
    <p class="cf-card-brands">{{ $page->brand_line ?: 'SB GLOBAL  •  Quantix ERP  •  CloudFolio' }}</p>
    @if($page->address || $page->location)
        <p>{{ implode(' • ', array_filter([$page->address, $page->location])) }}</p>
    @endif
    @if($page->phone)<p>{{ $page->phone }}</p>@endif
    @if($page->website)<p>{{ $page->website }}</p>@endif
    <p class="cf-card-tagline">{{ $page->tagline ?: 'Learn together. Grow together.' }}</p>
</article>

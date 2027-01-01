<article class="cf-card-face cf-card-back">
    <div class="cf-card-contact">
        <p class="cf-card-contact-label">{{ __('Contact') }}</p>
        <div>
            <p class="cf-card-brands">{{ $page->brand_line ?: 'SB GLOBAL  •  Quantix ERP  •  CloudFolio' }}</p>
            @foreach([$page->phone, $page->address, $page->location, $page->website] as $detail)
                @if($detail)<p>{{ $detail }}</p>@endif
            @endforeach
        </div>
        <p class="cf-card-tagline">{{ $page->tagline ?: 'Learn together. Grow together.' }}</p>
    </div>
    @include('customer.visiting-card-portrait', ['side' => 'back'])
</article>

@if($page->personalTemplate('visiting-card') === 'midnight')
    <article class="visiting-ram">
        <div class="visiting-ram__arc" aria-hidden="true"></div>
        <div class="visiting-ram__logo" aria-label="RS">
            <span>R</span><b>s</b>
        </div>
        <h1>{{ strtoupper($page->display_name) }}</h1>
        @if($page->headline)<p class="visiting-ram__headline">{{ $page->headline }}</p>@endif
        @if($page->bio)<p class="visiting-ram__bio">{{ $page->bio }}</p>@endif
        <div class="visiting-ram__rule" aria-hidden="true"></div>
        <p class="visiting-ram__brands">SB GLOBAL <span>•</span> Quantix ERP <span>•</span> CloudFolio</p>
        @if($page->location)<p class="visiting-ram__location">{{ $page->location }}</p>@endif
        @if($page->website)
            <a class="visiting-ram__website" href="{{ $page->website }}" rel="noopener noreferrer">{{ $page->website }}</a>
        @endif
        <p class="visiting-ram__tagline">Learn together. Grow together.</p>
    </article>
@else
    <article>
        <div class="visiting-intro">
            <img src="{{ asset('cloudfolio-mark.webp') }}" width="48" height="48" alt="CloudFolio">
            <h1>{{ $page->display_name }}</h1>
            @if($page->headline)<p class="visiting-headline">{{ $page->headline }}</p>@endif
            @if($page->location)<p class="visiting-location">{{ $page->location }}</p>@endif
        </div>
        <div class="visiting-detail">
            @if($page->bio)<p>{{ $page->bio }}</p>@endif
            <div class="visiting-links">
                @if($page->published)<a class="visiting-primary" href="{{ $page->publicUrl() }}">{{ __('View portfolio') }}</a>@endif
                @if($page->website)<a href="{{ $page->website }}" rel="noopener noreferrer">{{ __('Website') }}</a>@endif
            </div>
        </div>
    </article>
@endif

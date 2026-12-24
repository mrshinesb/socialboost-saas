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

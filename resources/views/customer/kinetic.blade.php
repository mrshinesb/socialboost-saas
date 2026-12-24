@php($count = $page->items->count())
<div class="frame" id="top">
    <header>
        <a class="brand" href="#top" aria-label="{{ __('Back to top') }}">
            <svg width="48" height="32" viewBox="0 0 48 32" fill="currentColor" aria-hidden="true">
                <path d="M0 32 12 0h9L9 32zm13 0L25 0h9L22 32zm13 0L38 0h9L35 32z"/>
            </svg>
            {{ $page->display_name }}
        </a>
        <nav>
            @if($count)<a href="#work">{{ $page->cafe() ? __('Menu') : __('Work') }} <sup>{{ str_pad($count,2,'0',STR_PAD_LEFT) }}</sup></a>@endif
            @if($page->website)<a class="out" href="{{ $page->website }}" rel="noopener noreferrer" target="_blank">{{ __('Website ↗') }}</a>@endif
        </nav>
    </header>
    <main>
        <section class="intro">
            <div class="copy">
                <div class="meta"><span class="dot"></span> {{ $page->cafe() ? __('My Shop') : __('Portfolio') }} @if($page->location)<span class="slash">/</span>{{ $page->location }}@endif</div>
                <h1>{{ $page->display_name }}<span>.</span></h1>
                @if($page->headline)<h2>{{ $page->headline }}</h2>@endif
                @if($page->bio)<p>{{ $page->bio }}</p>@endif
                @if($count)<a class="jump" href="#work"><span>↓</span> {{ $page->cafe() ? __('Menu') : __('Explore work') }}</a>@endif
            </div>
            <figure class="reel">
                <video id="intro-film" muted loop playsinline preload="metadata"
                    @unless($page->profile_video) poster="{{ asset('kinetic/study-0.jpg') }}" @endunless
                    src="{{ $page->profile_video ? (request()->routeIs('api.v1.*') ? route('api.v1.page.video.show') : route('page.video',$page->public_id)) : asset('kinetic/reel.mp4') }}" aria-label="{{ __('Profile video') }}" controls></video>
                <figcaption>
                    <span class="meta">{{ __('Showreel') }}</span>
                    <button class="toggle" data-play="{{ __('Play') }}" data-pause="{{ __('Pause') }}"  type="button" aria-controls="intro-film" hidden>{{ __('Play') }}</button>
                </figcaption>
            </figure>
        </section>
        @if($count)
            <section id="work">
                <div class="heading">
                    <h2>{{ $page->cafe() ? __('Menu') : __('Selected work') }}<sup>({{ str_pad($count,2,'0',STR_PAD_LEFT) }})</sup></h2>
                    <div class="switcher" hidden>
                        <button aria-pressed="true" data-mode="grid">{{ __('Grid') }}</button>
                        <button aria-pressed="false" data-mode="list">{{ __('List') }}</button>
                    </div>
                </div>
                <div class="projects">
                    @foreach($page->items as $item)
                        <article style="--delay:{{ ($loop->index % 2)*85 }}ms">
                            <button type="button" class="open" aria-label="{{ __('View :title', ['title' => $item->title]) }}" aria-haspopup="dialog">
                                <span class="photo">
                                    <img loading="lazy" src="{{ $item->image ? route(request()->routeIs('api.v1.*') ? 'api.v1.page.items.photo' : 'items.photo',$item) : asset('kinetic/study-'.(($loop->index%3)+1).'.jpg') }}" alt="">
                                </span>
                                <span class="caption"><span class="num">{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span>
                                    <span class="title">{{ $item->title }}@if($page->cafe()) · {{ $item->formattedPrice() }}@endif</span><span class="arrow">↗</span>
                                </span>
                            </button>
                            @if($item->description)<p>{{ $item->description }}</p>@endif
                            @if($item->url)<a class="out" target="_blank" rel="noopener noreferrer" href="{{ $item->url }}">{{ __('Visit project ↗') }}</a>@endif
                        </article>
                    @endforeach
                </div>
            </section>
            <dialog aria-labelledby="detail-title">
                <button class="close" type="button" aria-label="{{ $page->cafe() ? __('Close item') : __('Close project') }}">×</button>
                <img alt="">
                <div class="detail">
                    <h2 id="detail-title"></h2>
                    <p></p>
                    <a class="out" target="_blank" rel="noopener noreferrer" hidden>{{ __('Visit project ↗') }}</a>
                </div>
            </dialog>
        @endif
    </main>
    <footer><span>© {{ now()->year }} {{ $page->display_name }}</span><a href="#top">{{ __('Back to top ↑') }}</a></footer>
</div>

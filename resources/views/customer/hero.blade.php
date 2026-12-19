<section class="hero">
    <div>
        <div class="eyebrow">{{ $page->cafe() ? 'CAFÉ' : 'PERSONAL' }} &nbsp; / &nbsp; {{ $page->cafe() ? __('MY SHOP') : __('PORTFOLIO') }}</div>
        <h1>{{ $page->display_name }}</h1>
        @if($page->headline)<h2>{{ $page->headline }}</h2>@endif
        @if($page->bio)<p class="caption">{{ $page->bio }}</p>@endif
        @if($page->location)<p>{{ $page->location }}</p>@endif
        @if($page->website)<a class="pill" href="{{ $page->website }}" rel="noopener noreferrer" target="_blank">{{ __('Visit website ↗') }}</a>@endif
    </div>
    <svg viewBox="0 0 270 190" aria-hidden="true">
        @if($page->cafe())
            <ellipse cx="135" cy="155" rx="103" ry="15" fill="#152e27"/>
            <path d="M183 78C255 48 247 133 178 122" fill="none" stroke="#ffb687" stroke-width="14"/>
            <path d="M55 68H206Q203 154 131 154T55 68" fill="#ffb687"/>
            <ellipse cx="130" cy="68" rx="76" ry="20" fill="#ffe0bd"/>
            <ellipse cx="130" cy="71" rx="63" ry="14" fill="#834529"/>
            <path d="M130 80Q82 59 130 67Q178 59 130 80" fill="#ffe0bd"/>
            <path d="M113 38q-17-10 0-27m29 27q-17-10 0-27" fill="none" stroke="#fff1d2" stroke-width="5" stroke-linecap="round"/>
        @else
            <g transform="rotate(-16 140 95)">
                <rect x="44" y="21" width="161" height="140" rx="14" fill="#aca2ff"/>
                <rect x="62" y="40" width="125" height="101" rx="6" fill="#392f91"/>
            </g>
            <g transform="rotate(10 140 95)">
                <rect x="71" y="38" width="154" height="126" rx="11" fill="#fffbed"/>
                <rect x="83" y="50" width="130" height="87" rx="5" fill="#fed2bd"/>
                <circle cx="170" cy="77" r="17" fill="#ff785f"/>
                <path d="M83 108l42-31 50 39 38-25v46H83Z" fill="#7260d8"/>
                <path d="M83 120l62-20 68 25v12H83Z" fill="#352580"/>
            </g>
        @endif
        <path d="M226 2q0 26 26 26-26 0-26 26 0-26-26-26 26 0 26-26M31 94q0 17 17 17-17 0-17 17 0-17-17-17 17 0 17-17" fill="#ddff91"/>
    </svg>
</section>

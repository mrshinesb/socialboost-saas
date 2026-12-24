<div class="gallery">
    @forelse($page->items as $item)
        <article class="card">
            @if($item->image)
                <img class="cover" src="{{ route(request()->routeIs('api.v1.*') ? 'api.v1.page.items.photo' : 'items.photo', $item) }}" alt="{{ $item->title }}" loading="lazy" decoding="async">
            @endif
            <div class="bar">
                <h3>{{ $item->title }}</h3>
                @if($page->cafe())<strong>{{ $item->formattedPrice() }}</strong>@endif
            </div>
            <p class="caption">{{ $item->description }}</p>
            @if($item->url)<a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer">{{ __('View project ↗') }}</a>@endif
            @if($manage)
                <div class="actions">
                    <a href="{{ route('dashboard', ['edit' => $item->id]) }}#editor">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="{{ __('Remove this item?') }}" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf @method('DELETE')
                        <button class="remove">{{ __('Remove') }}</button>
                    </form>
                </div>
            @endif
        </article>
    @empty
        <p>{{ $page->cafe() ? __('No menu items yet.') : __('No projects yet.') }}</p>
    @endforelse
</div>

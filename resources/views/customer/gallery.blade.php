<div class="gallery">
    @forelse($page->items as $item)
        <article class="card">
            @if($item->image)
                <img class="cover" src="{{ route('items.photo', $item) }}" alt="{{ $item->title }}" loading="lazy">
            @endif
            <div class="bar">
                <h3>{{ $item->title }}</h3>
                @if($page->cafe())<strong>€{{ number_format($item->price, 2) }}</strong>@endif
            </div>
            <p class="caption">{{ $item->description }}</p>
            @if($item->url)<a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer">View project ↗</a>@endif
            @if($manage)
                <div class="actions">
                    <a href="{{ route('dashboard', ['edit' => $item->id]) }}#editor">Edit</a>
                    <form method="post" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Remove this item?')">
                        @csrf @method('DELETE')
                        <button class="remove">Remove</button>
                    </form>
                </div>
            @endif
        </article>
    @empty
        <p>{{ $page->cafe() ? 'No menu items yet.' : 'No projects yet.' }}</p>
    @endforelse
</div>

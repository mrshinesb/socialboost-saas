<div class="wiki-entries">
    @forelse($entries as $entry)
        <div class="wiki-entry">
            <details>
                <summary><strong>{{ $entry->title }}</strong></summary>
                <p class="wiki-content">{{ $entry->content }}</p>
            </details>
            @if($editable)
                <a class="wiki-entry-edit" href="{{ route('wiki.edit', $entry) }}">{{ __('Edit entry') }}</a>
            @endif
        </div>
    @empty
        <p>{{ __('You have no wiki entries yet.') }}</p>
    @endforelse
</div>
<div class="wiki-pagination">{{ $entries->links() }}</div>

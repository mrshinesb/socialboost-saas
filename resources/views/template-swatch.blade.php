<a class="swatch theme-{{ $template->layout }} palette-{{ $template->palette }}" href="{{ $previewUrl }}" aria-label="Preview {{ $template->name }}">
    <div class="mini-hero"><b>{{ $template->category === 'cafe' ? 'Café Sol' : 'Luna Studio' }}</b><i></i></div>
    <div class="mini-items">
        @foreach($template->category === 'cafe' ? ['Flat white','Lemon cake','Iced tea'] : ['Forma','North','Field Notes'] as $label)
            <div>{{ $label }}<i></i></div>
        @endforeach
    </div>
</a>

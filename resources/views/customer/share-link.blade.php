<div class="share-link">
    <label for="{{ $id }}">{{ $label }}</label>
    <div>
        <input id="{{ $id }}" type="url" readonly value="{{ $url }}">
        <button type="button" class="secondary" data-copy-link="{{ $id }}"
            data-copy-ok="{{ __('Link copied.') }}" data-copy-fallback="{{ __('Select and copy the link.') }}" hidden>{{ __('Copy link') }}</button>
    </div>
    <small role="status"></small>
</div>
@once
    <script src="{{ asset('copy-link.js') }}" defer></script>
@endonce

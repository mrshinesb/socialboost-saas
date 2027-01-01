@php($photo = $page->visitingCardPhoto($side))
<div class="cf-card-photo cf-card-photo--{{ $side }}{{ $photo ? '' : ' is-qr' }}" data-card-photo="{{ $side }}">
    <img src="{{ $photo ?: $cardQrUrl }}" alt="{{ $photo ? __('Visiting card photo') : __('Visiting card QR code') }}">
</div>

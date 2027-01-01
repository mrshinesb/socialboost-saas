@php($photo = $page->visitingCardPhoto($side))
<div class="visiting-ram__portrait visiting-ram__portrait--{{ $side }}{{ $photo ? '' : ' is-qr' }}">
    <img src="{{ $photo ?: $cardQrUrl }}" alt="{{ $photo ? __('Visiting card photo') : __('Visiting card QR code') }}">
</div>

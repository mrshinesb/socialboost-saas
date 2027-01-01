<section class="cf-card-sheet" aria-label="{{ __('Visiting card preview') }}" data-card-sheet data-card-qr="{{ $cardQrUrl }}">
    <div class="cf-card-side">
        <h2 class="cf-card-side-label">{{ __('Front') }}</h2>
        @include('customer.visiting-card-content')
    </div>
    <div class="cf-card-side">
        <h2 class="cf-card-side-label">{{ __('Back') }}</h2>
        @include('customer.visiting-card-back')
    </div>
    <img class="cf-card-sheet-qr" src="{{ $cardQrUrl }}" width="108" height="108" alt="{{ __('Visiting card QR code') }}">
</section>

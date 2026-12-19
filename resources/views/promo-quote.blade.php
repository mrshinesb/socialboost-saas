@if($subscription?->promo_code_id)
    <p><b>{{ $subscription->promoCode->code }}</b> · {{ \App\Services\Region::money($subscription->discount_minor) }} {{ __('off') }} ·
        {{ __('First period') }} <b>{{ \App\Services\Region::money($subscription->original_price_minor - $subscription->discount_minor) }}</b></p>
@endif

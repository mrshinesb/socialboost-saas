@if($subscription?->promo_code_id)
    <p><b>{{ $subscription->promoCode->code }}</b> · €{{ number_format($subscription->discount_minor/100,2) }} off ·
        First period <b>€{{ number_format(($subscription->original_price_minor-$subscription->discount_minor)/100,2) }}</b></p>
@endif

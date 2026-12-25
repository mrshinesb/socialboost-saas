@extends('customer.panel')
@section('title', __('Subscription plans'))
@section('panel')
    @php($current = $workspace->currentSubscription?->plan)
    @php($pending = $workspace->pendingSubscription)
    <h1>{{ __('Subscription plans') }}</h1>
    <p>{{ __('Current plan') }} <strong>{{ $current?->name ?? __('None') }}</strong> · {{ $page->items()->count() }} {{ $page->cafe() ? __('menu items') : __('projects') }} {{ __('saved') }}</p>
    @php($gateways = app(\App\Services\Payments\PaymentProcessor::class)->gateways())
    @if(request('payment') === 'success')<p role="status">{{ __('Payment received. Your plan activates as soon as the payment provider confirms it.') }}</p>@endif
    @if(request('payment') === 'cancelled')<p role="alert">{{ __('Payment cancelled. Your current plan is unchanged.') }}</p>@endif
    <p>{{ $gateways['stripe'] || $gateways['paypal'] ? __('Pay online to activate instantly, or request a change for manual approval.') : __('Plan changes require approval. No payment is collected here.') }}</p>
    @include('promo-quote',['subscription'=>$workspace->currentSubscription])
    @if(!$pending)
        <form class="card request promo" action="{{ route('plans.promo') }}" method="post">
            @csrf
            <label for="promo">{{ __('Promo code') }}</label>
            <input id="promo" name="promo_code" maxlength="40" placeholder="{{ __('Enter code') }}" required value="{{ $discounts ? $promo->code : '' }}">
            <button class="secondary">{{ __('Apply code') }}</button>
            @if(session()->has('promo_preview'))
                <a href="{{ route('plans') }}">{{ __('Clear') }}</a>
            @endif
        </form>
        @if($discounts)
            <p role="status">{{ __('Discount shown for the first billing period. Codes are rechecked on approval.') }}
                @if($promo->batch_id) {{ __('Your request will reserve this single-use code until approval, withdrawal or decline.') }} @endif</p>
        @elseif(session()->has('promo_preview'))
            <p role="alert">{{ __('This code is invalid, expired or unavailable for your plan options.') }}</p>
        @endif
    @endif
    @if($pending)
        <form class="card request" method="post" action="{{ route('plans.withdraw', $pending) }}">
            @csrf @method('DELETE')
            <strong>{{ $pending->plan->name }} {{ __('requested · Awaiting approval') }}</strong>
            @include('promo-quote',['subscription'=>$pending])
            <button class="secondary">{{ __('Withdraw request') }}</button>
        </form>
    @endif
    <div class="gallery plans">
        @foreach($plans as $plan)
            <article class="card {{ $current?->is($plan) ? 'selected' : '' }}">
                <h2>{{ $plan->name }}</h2>
                @if(isset($discounts[$plan->id]))
                    <h3>{{ \App\Services\Region::money($plan->price_minor - $discounts[$plan->id]) }} {{ __('first') }} {{ __($plan->billing_interval) }}</h3>
                    <p>{{ __('Save') }} {{ \App\Services\Region::money($discounts[$plan->id]) }} · {{ __('Then') }} {{ $plan->rate() }}</p>
                @else
                    <h3>{{ $plan->rate() }}</h3>
                    @if($discounts && !$current?->is($plan))<p>{{ __('Code does not apply to this plan.') }}</p>@endif
                @endif
                <p>{{ $plan->description }}</p>
                <ul>
                    <li>{{ $plan->itemLimit() ?? __('Unlimited') }} {{ $page->cafe() ? __('menu items') : __('portfolio projects') }}</li>
                    <li>{{ $page->cafe() ? __('Public shop page') : __('Public portfolio page') }}</li>
                    <li>{{ __('Downloadable QR code') }}</li>
                </ul>
                @if($current?->is($plan))
                    <strong>{{ __('Current plan') }}</strong>
                @elseif(!$pending)
                    @if($plan->price_minor > 0 && ($gateways['stripe'] || $gateways['paypal']))
                        @foreach(['stripe' => 'Stripe', 'paypal' => 'PayPal'] as $provider => $label)
                            @if($gateways[$provider])
                                <form method="post" action="{{ route('plans.checkout', $plan) }}">
                                    @csrf
                                    <input type="hidden" name="provider" value="{{ $provider }}">
                                    @if(isset($discounts[$plan->id]))
                                        <input type="hidden" name="promo_code" value="{{ $promo->code }}">
                                    @endif
                                    <button>{{ __('Pay with') }} {{ $label }}</button>
                                </form>
                            @endif
                        @endforeach
                    @endif
                    <form method="post" action="{{ route('plans.request', $plan) }}">
                        @csrf
                        @if(isset($discounts[$plan->id]))
                            <input type="hidden" name="promo_code" value="{{ $promo->code }}">
                            <input type="hidden" name="quoted_minor" value="{{ $plan->price_minor-$discounts[$plan->id] }}">
                        @endif
                        <button>{{ __('Request') }} {{ $plan->name }}</button>
                    </form>
                @endif
            </article>
        @endforeach
    </div>
@endsection

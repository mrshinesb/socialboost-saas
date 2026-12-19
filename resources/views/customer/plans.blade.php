@extends('customer.panel')
@section('title', 'Subscription plans')
@section('panel')
    @php($current = $workspace->currentSubscription?->plan)
    @php($pending = $workspace->pendingSubscription)
    <h1>Subscription plans</h1>
    <p>Current plan <strong>{{ $current?->name ?? 'None' }}</strong> · {{ $page->items()->count() }} {{ $page->cafe() ? 'menu items' : 'projects' }} saved</p>
    <p>Plan changes require approval. No payment is collected here.</p>
    @include('promo-quote',['subscription'=>$workspace->currentSubscription])
    @if(!$pending)
        <form class="card request promo" action="{{ route('plans.promo') }}" method="post">
            @csrf
            <label for="promo">Promo code</label>
            <input id="promo" name="promo_code" maxlength="40" placeholder="Enter code" required value="{{ $discounts ? $promo->code : '' }}">
            <button class="secondary">Apply code</button>
            @if(session()->has('promo_preview'))
                <a href="{{ route('plans') }}">Clear</a>
            @endif
        </form>
        @if($discounts)
            <p role="status">Discount shown for the first billing period. Codes are rechecked on approval.
                @if($promo->batch_id) Your request will reserve this single-use code until approval, withdrawal or decline. @endif</p>
        @elseif(session()->has('promo_preview'))
            <p role="alert">This code is invalid, expired or unavailable for your plan options.</p>
        @endif
    @endif
    @if($pending)
        <form class="card request" method="post" action="{{ route('plans.withdraw', $pending) }}">
            @csrf @method('DELETE')
            <strong>{{ $pending->plan->name }} requested · Awaiting approval</strong>
            @include('promo-quote',['subscription'=>$pending])
            <button class="secondary">Withdraw request</button>
        </form>
    @endif
    <div class="gallery plans">
        @foreach($plans as $plan)
            <article class="card {{ $current?->is($plan) ? 'selected' : '' }}">
                <h2>{{ $plan->name }}</h2>
                @if(isset($discounts[$plan->id]))
                    <h3>€{{ number_format(($plan->price_minor-$discounts[$plan->id])/100,2) }} first {{ $plan->billing_interval }}</h3>
                    <p>Save €{{ number_format($discounts[$plan->id]/100,2) }} · Then {{ $plan->rate() }}</p>
                @else
                    <h3>{{ $plan->rate() }}</h3>
                    @if($discounts && !$current?->is($plan))<p>Code does not apply to this plan.</p>@endif
                @endif
                <p>{{ $plan->description }}</p>
                <ul>
                    <li>{{ $plan->itemLimit() ?? 'Unlimited' }} {{ $page->cafe() ? 'menu items' : 'portfolio projects' }}</li>
                    <li>Public {{ $page->cafe() ? 'shop' : 'portfolio' }} page</li>
                    <li>Downloadable QR code</li>
                </ul>
                @if($current?->is($plan))
                    <strong>Current plan</strong>
                @elseif(!$pending)
                    <form method="post" action="{{ route('plans.request', $plan) }}">
                        @csrf
                        @if(isset($discounts[$plan->id]))
                            <input type="hidden" name="promo_code" value="{{ $promo->code }}">
                            <input type="hidden" name="quoted_minor" value="{{ $plan->price_minor-$discounts[$plan->id] }}">
                        @endif
                        <button>Request {{ $plan->name }}</button>
                    </form>
                @endif
            </article>
        @endforeach
    </div>
@endsection

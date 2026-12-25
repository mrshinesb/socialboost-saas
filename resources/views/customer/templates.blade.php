@extends('customer.panel')
@section('title',__('Templates'))
@section('panel')
    <link rel="stylesheet" href="{{ asset('templates.css') }}">
    <div class="bar">
        <h1>{{ __('All templates') }}</h1>
        @if($page->published)<a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener">{{ __('View page ↗') }}</a>@endif
    </div>
    @php($gateways = app(\App\Services\Payments\PaymentProcessor::class)->gateways())
    @if(request('payment') === 'success')<p role="status">{{ __('Payment received. Your template unlocks as soon as the payment provider confirms it.') }}</p>@endif
    @if(request('payment') === 'cancelled')<p role="alert">{{ __('Payment cancelled.') }}</p>@endif
    <p>{{ $gateways['stripe'] || $gateways['paypal'] ? __('Preview your content before applying a design. Paid designs are a one-time payment and unlock instantly after payment.') : __('Preview your content before applying a design. Paid designs have a one-time price and require approval. No payment is taken here.') }}</p>
    <div class="catalog">
        @foreach($templates as $template)
            @php($current = $page->page_template_id ? $page->page_template_id === $template->id : ($template->is_default && $template->category === $page->category))
            @php($order = $template->orders->first())
            @php($owned = $order?->status === 'approved')
            <section class="card design-card {{ $current ? 'chosen' : '' }}">
                @include('template-swatch', ['previewUrl'=>route('templates.preview',$template)])
                <div class="bar"><h2>{{ $template->name }}</h2><strong>{{ $template->price() }}</strong></div>
                <p>{{ __($template->layoutLabel()) }} @if($owned) · {{ __('Unlocked') }} @endif</p>
                @if($template->layout === 'paper')
                    @if($template->available)<p><a href="{{ route('paper.sample', ['design'=>$template->id]) }}" target="_blank" rel="noopener">{{ __('View sample') }} ↗</a></p>@endif
                    @if($owned || !$template->price_minor)
                        <p><a href="{{ route('templates.paper.edit', [$template,'visual'=>1]) }}">{{ __('Edit') }}</a> · <a href="{{ route('templates.paper.edit', $template) }}">{{ $page->cafe() ? __('Customize menu') : __('Customize portfolio') }} →</a></p>
                    @endif
                @endif
                @if($template->layout === 'kinetic')
                    <p>{{ $page->cafe() ? __('Animated menu and a 5-second profile video.') : __('Animated project gallery and a 5-second profile video.') }} <a href="{{ route('profile') }}">{{ __('Upload your intro →') }}</a></p>
                @endif
                <a class="preview-link"  href="{{ route('templates.preview',$template) }}">{{ __('Preview with my content →') }}</a>
                @if($current)
                    <div class="current-design">{{ __('Current template') }}</div>
                @elseif($order?->status === 'pending')
                    @include('customer.pay-buttons', ['template' => $template, 'gateways' => $gateways])
                    <form method="post" action="{{ route('templates.withdraw',$order) }}">
                        @csrf @method('DELETE')
                        <button>{{ __('Pending · Withdraw request') }}</button>
                    </form>
                @else
                    @php($apply = !$template->price_minor || $owned)
                    @if($order?->status === 'declined')<p>{{ __('Last request declined.') }}</p>@endif
                    @if(!$apply)
                        @include('customer.pay-buttons', ['template' => $template, 'gateways' => $gateways])
                    @endif
                    <form method="post" action="{{ route('templates.select',$template) }}">
                        @csrf
                        <input type="hidden" name="price_minor" value="{{ $template->price_minor }}">
                        <button name="action" value="{{ $apply ? 'apply' : 'request' }}">{{ $apply ? __('Apply template') : __('Request for :price', ['price' => $template->price()]) }}</button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>
@endsection

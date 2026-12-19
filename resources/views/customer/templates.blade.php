@extends('customer.panel')
@section('title','Templates')
@section('panel')
    <link rel="stylesheet" href="{{ asset('templates.css') }}">
    <div class="bar">
        <h1>{{ $page->cafe() ? 'Shop templates' : 'Portfolio templates' }}</h1>
        @if($page->published)<a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener">View page ↗</a>@endif
    </div>
    <p>Preview your content before applying a design. Paid designs have a one-time price and require approval. No payment is taken here.</p>
    <div class="catalog">
        @foreach($templates as $template)
            @php($current = $page->page_template_id ? $page->page_template_id === $template->id : $template->is_default)
            @php($order = $template->orders->first())
            @php($owned = $order?->status === 'approved')
            <section class="card design-card {{ $current ? 'chosen' : '' }}">
                @include('template-swatch', ['previewUrl'=>route('templates.preview',$template)])
                <div class="bar"><h2>{{ $template->name }}</h2><strong>{{ $template->price() }}</strong></div>
                <p>{{ $template->layoutLabel() }} @if($owned) · Unlocked @endif</p>
                @if($template->layout === 'kinetic')
                    <p>Animated project gallery and a 5-second profile video. <a href="{{ route('profile') }}">Upload your intro →</a></p>
                @endif
                <a class="preview-link"  href="{{ route('templates.preview',$template) }}">Preview with my content →</a>
                @if($current)
                    <div class="current-design">Current template</div>
                @elseif($order?->status === 'pending')
                    <form method="post" action="{{ route('templates.withdraw',$order) }}">
                        @csrf @method('DELETE')
                        <button>Pending · Withdraw request</button>
                    </form>
                @else
                    @php($apply = !$template->price_minor || $owned)
                    @if($order?->status === 'declined')<p>Last request declined.</p>@endif
                    <form method="post" action="{{ route('templates.select',$template) }}">
                        @csrf
                        <input type="hidden" name="price_minor" value="{{ $template->price_minor }}">
                        <button name="action" value="{{ $apply ? 'apply' : 'request' }}">{{ $apply ? 'Apply template' : 'Request for '.$template->price() }}</button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>
@endsection

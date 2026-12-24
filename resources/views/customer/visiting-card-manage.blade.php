@extends('customer.panel')
@section('title', __('Visiting Card'))
@section('panel')
    <h1>{{ __('Visiting Card') }}</h1>
    <div class="columns">
        <section class="visiting-card visiting-card-preview visiting-card--{{ $page->personalTemplate('visiting-card') }}" aria-label="{{ __('Visiting Card') }}">
            @include('customer.visiting-card-content')
        </section>
        <aside class="card">
            <h2>{{ __('Share your card') }}</h2>
            <p><a href="{{ route('profile') }}">{{ __('Edit profile details') }}</a></p>
            @include('customer.personal-template-picker', ['kind' => 'visiting-card'])
            @if($page->published)
                <img class="visiting-share-qr" src="{{ route('visiting-card.qr') }}" width="208" height="208" alt="{{ __('Visiting card QR code') }}">
                @include('customer.share-link', ['id' => 'visiting-share-link', 'label' => __('Visiting card link'), 'url' => $page->visitingCardUrl()])
                <p><a href="{{ $page->visitingCardUrl() }}">{{ __('View visiting card') }}</a> · <a href="{{ route('visiting-card.qr') }}" download="cloudfolio-visiting-card.png">{{ __('Download QR · PNG') }}</a></p>
            @else
                <p>{{ __('Publish your portfolio to share your visiting card.') }}</p>
            @endif
        </aside>
    </div>
@endsection

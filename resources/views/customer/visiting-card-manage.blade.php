@extends('customer.panel')
@section('title', __('Visiting Card'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('visiting-card.css') }}">
    <script defer src="{{ asset('visiting-card.js') }}"></script>
@endpush
@section('panel')
    <div class="bar visiting-manage-heading">
        <h1>{{ __('Visiting Card') }}</h1>
        <button type="button" class="secondary" data-card-print>{{ __('Print / Save PDF') }}</button>
    </div>
    <div class="cf-card-workspace">
        @include('customer.visiting-card-sheet')
        <aside class="card cf-card-editor">
            <h2>{{ __('Edit card details') }}</h2>
            <p><a href="{{ route('profile') }}">{{ __('Edit profile text and contact details') }}</a></p>
            <form method="post" action="{{ route('visiting-card.artwork.update') }}" data-card-editor>
                @csrf
                @method('PUT')
                <p id="card-photo-help">{{ __('Photos are cropped to squares and compressed to under 5 MB before upload.') }}</p>
                @foreach(['logo' => [__('Shared logo'), 256], 'front' => [__('Front logo'), 128], 'back' => [__('Back photo'), 320]] as $slot => [$label, $size])
                    <label for="card-photo-{{ $slot }}">{{ $label }}</label>
                    <input id="card-photo-{{ $slot }}" type="file" accept="image/*" aria-describedby="card-photo-help"
                        data-photo-slot="{{ $slot }}" data-photo-size="{{ $size }}" data-photo-original="{{ $page->visiting_card_artwork[$slot] ?? '' }}">
                    <button class="secondary" type="button" data-reset-photo="{{ $slot }}">{{ __('Use default') }}</button>
                @endforeach
                <p data-card-status role="status" aria-live="polite"></p>
                <button type="submit" disabled>{{ __('Save photos') }}</button>
            </form>
            @if($page->published)
                @include('customer.share-link', ['id' => 'visiting-share-link', 'label' => __('Visiting card link'), 'url' => $page->visitingCardUrl()])
                <p><a href="{{ $page->visitingCardUrl() }}">{{ __('View public card') }}</a> ·
                    <a href="{{ route('visiting-card.qr') }}" download="cloudfolio-visiting-card.png">{{ __('Save QR') }}</a></p>
            @endif
        </aside>
    </div>
@endsection

@extends('customer.panel')
@section('title', __('Visiting Card'))
@section('panel')
    <div class="bar visiting-manage-heading">
        <h1>{{ __('Visiting Card') }}</h1>
        <div class="visiting-actions">
            <label class="visiting-print-size">
                <span class="sr-only">{{ __('Paper size') }}</span>
                <select id="visiting-print-paper" aria-label="{{ __('Paper size') }}">
                    <option value="a4">{{ __('A4 landscape') }}</option>
                    <option value="a5">{{ __('A5 landscape') }}</option>
                    <option value="letter">{{ __('Letter landscape') }}</option>
                </select>
            </label>
            <button type="button" class="secondary" onclick="printVisitingCardSheet()">{{ __('Print front + back') }}</button>
            @if($page->published)
                <button type="button" class="secondary" onclick="shareVisitingCard()">{{ __('Share') }}</button>
            @endif
        </div>
    </div>
    <div class="columns visiting-card-editor">
        <section class="visiting-card visiting-card-preview visiting-card--{{ $page->personalTemplate('visiting-card') }}" aria-label="{{ __('Visiting Card preview') }}">
            <div class="visiting-card-sides">
                <div class="visiting-card-side is-active" data-card-side="front">
                    @include('customer.visiting-card-content')
                </div>
                <div class="visiting-card-side" data-card-side="back">
                    <article class="visiting-ram visiting-ram--back">
                        <p class="visiting-ram__back-label">{{ __('CONTACT') }}</p>
                        <p class="visiting-ram__brands">{{ $page->brand_line ?: 'SB GLOBAL  •  Quantix ERP  •  CloudFolio' }}</p>
                        @if($page->phone)<p class="visiting-ram__back-line">{{ $page->phone }}</p>@endif
                        @if($page->address)<p class="visiting-ram__back-line">{{ $page->address }}</p>@endif
                        @if($page->location)<p class="visiting-ram__back-line">{{ $page->location }}</p>@endif
                        @if($page->website)<p class="visiting-ram__back-line">{{ $page->website }}</p>@endif
                        <p class="visiting-ram__tagline">{{ $page->tagline ?: 'Learn together. Grow together.' }}</p>
                    </article>
                </div>
            </div>
            <div class="visiting-side-toggle" role="group" aria-label="{{ __('Card side') }}">
                <button type="button" class="secondary is-selected" data-side-button="front">{{ __('Front') }}</button>
                <button type="button" class="secondary" data-side-button="back">{{ __('Back') }}</button>
            </div>
        </section>
        <aside class="card visiting-card-tools">
            <h2>{{ __('Edit your card') }}</h2>
            <p>{{ __('The preview uses the same layout as your public visiting card. Required fields are marked in the profile editor.') }}</p>
            <p><a class="button secondary" href="{{ route('profile') }}">{{ __('Edit card details') }}</a></p>
            @include('customer.personal-template-picker', ['kind' => 'visiting-card'])
            @if($page->published)
                <img class="visiting-share-qr" src="{{ route('visiting-card.qr') }}" width="208" height="208" alt="{{ __('Visiting card QR code') }}">
                @include('customer.share-link', ['id' => 'visiting-share-link', 'label' => __('Visiting card link'), 'url' => $page->visitingCardUrl()])
                <p>
                    <a href="{{ $page->visitingCardUrl() }}">{{ __('View public card') }}</a> ·
                    <a href="{{ route('visiting-card.qr') }}" download="cloudfolio-visiting-card.png">{{ __('Save QR') }}</a>
                </p>
            @else
                <p>{{ __('Publish your portfolio to share your visiting card.') }}</p>
            @endif
        </aside>
    </div>
    <script>
        function printVisitingCardSheet() {
            const paper = document.getElementById('visiting-print-paper')?.value || 'a4';
            document.body.classList.add('print-' + paper);
            window.print();
            window.setTimeout(() => document.body.classList.remove('print-' + paper), 1000);
        }
        function shareVisitingCard() {
            const url = @json($page->published ? $page->visitingCardUrl() : url()->current());
            if (navigator.share) {
                navigator.share({title: @json($page->display_name . ' · Visiting Card'), url});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => alert(@json(__('Card link copied.'))));
            }
        }
        document.querySelectorAll('[data-side-button]').forEach((button) => {
            button.addEventListener('click', () => {
                const side = button.dataset.sideButton;
                document.querySelectorAll('[data-card-side]').forEach((card) => {
                    card.classList.toggle('is-active', card.dataset.cardSide === side);
                });
                document.querySelectorAll('[data-side-button]').forEach((item) => {
                    item.classList.toggle('is-selected', item === button);
                });
            });
        });
    </script>
@endsection

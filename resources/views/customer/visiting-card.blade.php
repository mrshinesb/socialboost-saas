<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->display_name }} · {{ __('Visiting Card') }}</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('customer.css') }}?v=visiting-card-artwork-1">
</head>
<body class="visiting-page">
<main class="wrap cf-enter visiting-card visiting-card--{{ $page->personalTemplate('visiting-card') }}">
    <div class="visiting-page-actions">
        <label class="visiting-print-size">
                <span class="sr-only">{{ __('Paper size') }}</span>
                <select id="visiting-print-paper" aria-label="{{ __('Paper size') }}">
                    <option value="a4">{{ __('A4 landscape') }}</option>
                    <option value="a5">{{ __('A5 landscape') }}</option>
                    <option value="letter">{{ __('Letter landscape') }}</option>
                </select>
            </label>
            <button type="button" class="secondary" onclick="printVisitingCardSheet()">{{ __('Print front + back') }}</button>
        <button type="button" class="secondary" onclick="shareVisitingCard()">{{ __('Share') }}</button>
    </div>
    <div class="visiting-card-sides">
        <div class="visiting-card-side is-active" data-card-side="front">
            @include('customer.visiting-card-content')
        </div>
        <div class="visiting-card-side" data-card-side="back">
            @include('customer.visiting-card-back')
        </div>
    </div>
    <div class="visiting-side-toggle" role="group" aria-label="{{ __('Card side') }}">
        <button type="button" class="secondary is-selected" data-side-button="front">{{ __('Front') }}</button>
        <button type="button" class="secondary" data-side-button="back">{{ __('Back') }}</button>
    </div>
    @if(auth()->id() === $page->user_id && ! auth()->user()->needsVerification())
        <p><a href="{{ route('profile') }}">{{ __('Edit card details') }}</a></p>
        @if(session('saved'))<p role="status">{{ __(session('saved')) }}</p>@endif
        @error('template')<p role="alert">{{ $message }}</p>@enderror
        @include('customer.personal-template-picker', ['kind' => 'visiting-card'])
    @endif
</main>
<script>
    function shareVisitingCard() {
        const url = window.location.href;
        if (navigator.share) {
            navigator.share({title: document.title, url});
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
</body>
</html>

@foreach(['stripe' => 'Stripe', 'paypal' => 'PayPal'] as $provider => $label)
    @if($gateways[$provider])
        <form method="post" action="{{ route('templates.checkout', $template) }}">
            @csrf
            <input type="hidden" name="provider" value="{{ $provider }}">
            <button>{{ __('Buy with') }} {{ $label }} · {{ $template->price() }}</button>
        </form>
    @endif
@endforeach

@inject('region', 'App\Services\Region')
<form class="card" method="post" action="{{ route('preferences') }}">
    @csrf @method('PUT')
    <h2>{{ __('Language and currency') }}</h2>
    <label>{{ __('Dashboard language') }}<select name="language">
        <option value="">{{ __('Use site default') }} · {{ $region::LANGUAGES[$region->defaults->language] }}</option>
        @foreach($region::LANGUAGES as $key => $label)
            <option value="{{ $key }}" @selected(old('language', auth()->user()->language) === $key)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>{{ __('Currency') }}<select name="currency">
        <option value="">{{ __('Use site default') }} · {{ $region->defaults->currency }}</option>
        @foreach($region::SYMBOLS as $key => $symbol)
            <option value="{{ $key }}" @selected(old('currency', auth()->user()->shop_currency) === $key)>{{ $key }} · {{ $symbol }}</option>
        @endforeach
    </select></label>
    <p>{{ __('New shop items use this currency. Existing prices keep their currency. Subscriptions and templates stay in EUR.') }}</p>
    <button>{{ __('Save preferences') }}</button>
</form>

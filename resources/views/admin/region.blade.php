@inject('region', 'App\Services\Region')
<form class="card editor block" method="post" action="{{ route('admin.settings.region') }}">
    @csrf @method('PUT')
    <h2>Language and currency</h2>
    <p class="muted">Defaults for registration, customer dashboards and public pages. Customers can override these in their profile.</p>
    @foreach($errors->region->all() as $error)<p role="alert" class="badge warn">{{ $error }}</p>@endforeach
    <div class="details">
        <label>Default language<select name="language">
            @foreach($region::LANGUAGES as $key => $label)
                <option value="{{ $key }}" @selected(old('language', $region->defaults->language) === $key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <label>Default shop currency<select name="currency">
            @foreach($region::SYMBOLS as $key => $symbol)
                <option value="{{ $key }}" @selected(old('currency', $region->defaults->currency) === $key)>{{ $key }} · {{ $symbol }}</option>
            @endforeach
        </select></label>
    </div>
    <p class="muted">The currency applies to new shop items. Existing prices keep their currency. Subscriptions and templates are priced in EUR.</p>
    <button class="btn">Save defaults</button>
</form>

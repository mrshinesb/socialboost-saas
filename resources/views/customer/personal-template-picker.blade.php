<form class="personal-template-picker" method="post" action="{{ route('personal-templates.update', ['kind' => $kind]) }}">
    @csrf @method('PUT')
    <label for="personal-template">{{ __('Template') }}</label>
    <div>
        <select id="personal-template" name="template">
            @foreach(\App\Support\PersonalPageTemplates::OPTIONS[$kind] as $id => $option)
                <option value="{{ $id }}" @selected($page->personalTemplate($kind) === $id)>{{ __($option['name']) }}</option>
            @endforeach
        </select>
        <button class="secondary">{{ __('Save template') }}</button>
    </div>
</form>

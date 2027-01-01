@php($useOld = (string) old('editing') === (string) $profile?->id)
<label>{{ __('Username') }}
    <input required name="account_handle" maxlength="100" value="{{ $useOld ? old('account_handle', $profile?->account_handle) : $profile?->account_handle }}">
</label>
<label>{{ __('Profile link') }}
    <input required name="profile_url" type="url" maxlength="500" placeholder="https://" value="{{ $useOld ? old('profile_url', $profile?->profile_url) : $profile?->profile_url }}">
</label>
<button type="submit">{{ __('Save account') }}</button>

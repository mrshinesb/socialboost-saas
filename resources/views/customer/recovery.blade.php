@extends('customer.layout')
@section('title',__('Account recovery'))
@section('content')
<main class="card access cf-enter">
    <h1>{{ match($mode) {'reset'=>__('Set a new password'),'username'=>__('Forgot username?'),default=>__('Forgot password?')} }}</h1>
    <p>{{ match($mode) {'reset'=>__('Use at least 10 characters.'),'username'=>__('Enter your account email to receive your username.'),default=>__('Enter your account email to receive a password reset link.')} }}</p>
    @if(session('status'))<p role="status">{{ __(session('status')) }}</p>@endif
    @if(session('status') && app()->isLocal() && config('mail.default') === 'log')
        <p>{{ __('Local development mail is saved in the Laravel log.') }}</p>
    @endif
    @if($errors->any())<small role="alert">{{ $errors->first() }}</small>@endif
    <form method="post" action="{{ route($mode === 'reset' ? 'password.update' : $mode.'.email') }}">
        @csrf
        <label>{{ __('Email address') }}<input name="email" type="email" autocomplete="email" required value="{{ old('email',$email ?? '') }}"></label>
        @if($mode === 'reset')
            <input type="hidden" name="token" value="{{ $token }}">
            <label>{{ __('New password') }}<input name="password" type="password" autocomplete="new-password" minlength="10" required></label>
            <label>{{ __('Confirm password') }}<input name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required></label>
        @endif
        <button>{{ match($mode) {'reset'=>__('Update password'),'username'=>__('Email my username'),default=>__('Send reset link')} }}</button>
    </form>
    @if($mode === 'reset')<p><a href="{{ route('password.request') }}">{{ __('Request another link') }}</a></p>@endif
    <p class="switch"><a href="{{ route('login') }}">{{ __('← Back to sign in') }}</a></p>
</main>
@endsection

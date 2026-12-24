@extends('customer.layout')
@section('title',__('Verify your email'))
@section('content')
<main class="card access cf-enter">
    <h1>{{ __('Check your email') }}</h1>
    <p>{{ __('Enter the six-digit code sent to') }} <strong>{{ auth()->user()->email }}</strong> {{ __('to verify') }} <strong>{{ auth()->user()->username }}</strong>.</p>
    <p>{{ __('Codes expire after :count minutes.', ['count' => \App\Services\EmailVerificationCodes::MINUTES]) }}</p>
    @if(session('saved'))<p>{{ __(session('saved')) }}</p>@endif
    @if(session('status'))<p role="status">{{ __(session('status')) }}</p>@endif
    @if(app()->isLocal() && config('mail.default') === 'log')
        <p>{{ __('Local development mail is saved in the Laravel log.') }}</p>
    @endif
    <form method="post" action="{{ route('verification.verify') }}">
        @csrf
        <label>{{ __('Verification code') }}
            <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
        </label>
        @error('code')<small role="alert">{{ __($message) }}</small>@enderror
        <button>{{ __('Verify email') }}</button>
    </form>
    <form method="post" action="{{ route('verification.send') }}">@csrf<button class="secondary">{{ __('Send a new code') }}</button></form>
</main>
@endsection

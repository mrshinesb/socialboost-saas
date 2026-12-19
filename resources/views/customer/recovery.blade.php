@extends('customer.layout')
@section('title','Account recovery')
@section('content')
<main class="card access">
    <h1>{{ match($mode) {'reset'=>'Set a new password','username'=>'Forgot username?',default=>'Forgot password?'} }}</h1>
    <p>{{ match($mode) {'reset'=>'Use at least 10 characters.','username'=>'Enter your account email to receive your username.',default=>'Enter your account email to receive a password reset link.'} }}</p>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if(session('status') && app()->isLocal() && config('mail.default') === 'log')
        <p>Local development mail is saved in the Laravel log.</p>
    @endif
    @if($errors->any())<small role="alert">{{ $errors->first() }}</small>@endif
    <form method="post" action="{{ route($mode === 'reset' ? 'password.update' : $mode.'.email') }}">
        @csrf
        <label>Email address<input name="email" type="email" autocomplete="email" required value="{{ old('email',$email ?? '') }}"></label>
        @if($mode === 'reset')
            <input type="hidden" name="token" value="{{ $token }}">
            <label>New password<input name="password" type="password" autocomplete="new-password" minlength="10" required></label>
            <label>Confirm password<input name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required></label>
        @endif
        <button>{{ match($mode) {'reset'=>'Update password','username'=>'Email my username',default=>'Send reset link'} }}</button>
    </form>
    @if($mode === 'reset')<p><a href="{{ route('password.request') }}">Request another link</a></p>@endif
    <p class="switch"><a href="{{ route('login') }}">← Back to sign in</a></p>
</main>
@endsection

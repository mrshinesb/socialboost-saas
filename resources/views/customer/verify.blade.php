@extends('customer.layout')
@section('title','Verify your email')
@section('content')
<main class="card access">
    <h1>Check your email</h1>
    <p>Enter the six-digit code sent to <strong>{{ auth()->user()->email }}</strong> to verify <strong>{{ auth()->user()->username }}</strong>.</p>
    <p>Codes expire after {{ \App\Services\EmailVerificationCodes::MINUTES }} minutes.</p>
    @if(session('saved'))<p>{{ session('saved') }}</p>@endif
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if(app()->isLocal() && config('mail.default') === 'log')
        <p>Local development mail is saved in the Laravel log.</p>
    @endif
    <form method="post" action="{{ route('verification.verify') }}">
        @csrf
        <label>Verification code
            <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
        </label>
        @error('code')<small role="alert">{{ $message }}</small>@enderror
        <button>Verify email</button>
    </form>
    <form method="post" action="{{ route('verification.send') }}">@csrf<button class="secondary">Send a new code</button></form>
</main>
@endsection

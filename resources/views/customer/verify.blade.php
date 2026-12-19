@extends('customer.layout')
@section('title','Verify your email')
@section('content')
<main class="card access">
    <h1>Check your email</h1>
    <p>Open the verification link we sent to <strong>{{ auth()->user()->email }}</strong> to finish setting up your account.</p>
    <p>Sign in with <strong>{{ auth()->user()->username }}</strong> or your email if prompted. The link expires in 60 minutes.</p>
    @if(session('saved'))<p>{{ session('saved') }}</p>@endif
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if(app()->isLocal() && config('mail.default') === 'log')
        <p>Local development mail is saved in the Laravel log.</p>
    @endif
    <form method="post" action="{{ route('verification.send') }}">@csrf<button>Resend verification email</button></form>
</main>
@endsection

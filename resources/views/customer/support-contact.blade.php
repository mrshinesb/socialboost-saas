@extends('customer.layout')
@section('title', 'Contact support')
@section('content')
<main class="card access">
    <h1>Contact CloudFolio support</h1>
    <p>Use this form for account help, deletion assistance, or privacy requests. Don’t include passwords, verification codes, or payment card details.</p>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('customer.support.send') }}">
        @csrf
        <label>Your email <input name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
        <label>How can we help? <textarea name="message" rows="6" maxlength="3000" required>{{ old('message') }}</textarea></label>
        <div hidden><label>Leave blank <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <button type="submit">Send message</button>
    </form>
</main>
@endsection

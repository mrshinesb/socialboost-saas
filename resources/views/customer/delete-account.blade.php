@extends('customer.layout')
@section('title', 'Delete your account')
@section('content')
<main class="card access">
    <h1>Delete your CloudFolio account</h1>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif

    @isset($confirmUrl)
        <p>Deleting your account permanently removes its pages, wiki, eligible workspaces, and uploaded files. Public links will stop working, and your active sessions will end.</p>
        <form method="post" action="{{ $confirmUrl }}">
            @csrf
            <label class="remember"><input type="checkbox" name="confirm" value="1" required> I understand that account deletion is permanent.</label>
            <button type="submit">Permanently delete my account</button>
        </form>
    @else
        <p>Enter your account email and we’ll send you a link to review and confirm deletion. You can do this without the mobile app.</p>
        <form method="post" action="{{ route('customer.deletion.request') }}">
            @csrf
            <label>Email address <input name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required></label>
            <button type="submit">Email a confirmation link</button>
        </form>
    @endisset

    <p>For an account with shared workspace content or billing records, or if you can’t access your email, <a href="{{ route('customer.support') }}">contact CloudFolio support</a>.</p>
</main>
@endsection

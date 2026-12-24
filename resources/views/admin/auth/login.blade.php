<!doctype html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login · CloudFolio</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body class="cf-admin-login">
<main class="box cf-enter">
    <h1><img src="{{ asset('cloudfolio-wordmark.webp') }}" width="186" height="62" alt="CloudFolio"></h1><p>Administrator sign in</p>
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <label for="admin-identity">Email or username</label><input id="admin-identity" type="text" name="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
        <label for="admin-password">Password</label><input id="admin-password" type="password" name="password" autocomplete="current-password" required>
        <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <button class="btn" type="submit">Sign in</button>
    </form>
    <nav class="login-links" aria-label="Account help">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        <a href="{{ route('username.request') }}">Forgot username?</a>
        <a href="{{ route('login') }}">Customer sign in</a>
    </nav>
</main>
</body>
</html>

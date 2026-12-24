<!doctype html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login · CloudFolio</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f5fa;font-family:system-ui,sans-serif;color:#172033}
        .box{width:min(420px,calc(100% - 32px));background:white;padding:34px;border:1px solid #e5e9f0;border-radius:18px;box-shadow:0 12px 40px #0f172a10}
        h1{margin:0 0 6px;font-size:25px}p{color:#64748b;margin:0 0 26px}label{display:block;font-size:13px;font-weight:650;margin:16px 0 7px}
        input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}button{width:100%;padding:12px;background:#2563eb;color:white;border:0;border-radius:8px;font-weight:700;margin-top:22px}
        .error{color:#b91c1c;font-size:13px;margin-top:6px}
    </style>
</head>
<body>
<div class="box">
    <h1><img src="{{ asset('cloudfolio-logo.png') }}" width="186" height="62" alt="CloudFolio" style="display:block;max-width:100%;height:auto"></h1><p>Administrator sign in</p>
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <label>Email or username</label><input type="text" name="email" value="{{ old('email') }}" required autofocus>
        <label>Password</label><input type="password" name="password" required>
        <label style="font-weight:400"><input type="checkbox" name="remember" value="1" style="width:auto"> Remember me</label>
        <button type="submit">Sign in</button>
    </form>
    <p style="margin-top:20px"><a href="{{ route('password.request') }}">Forgot password?</a> · <a href="{{ route('username.request') }}">Forgot username?</a></p>
    <div style="margin-top:20px;text-align:center"><a href="{{ route('login') }}">Customer sign in</a></div>
</div>
</body>
</html>

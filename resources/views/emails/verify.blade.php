<!doctype html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;background:#f4f3fc;color:#211d3c;font:16px/1.5 Arial,sans-serif;padding:32px 12px">
    <div style="max-width:440px;margin:auto;background:white;border-radius:20px;padding:32px;text-align:center">
        <img src="cid:socialboost-logo" width="56" height="56" alt="SocialBoost">
        <div style="font-size:20px;font-weight:bold">SocialBoost</div>
        <h1 style="font-size:24px">{{ __('Verify your email') }}</h1>
        <p>{{ __('Enter this code on the registration screen to finish setting up your account.') }}</p>
        <div style="background:#f4f3fc;border-radius:12px;padding:16px;font:bold 32px monospace;letter-spacing:5px;color:#5843db">{{ $code }}</div>
        <p>{{ __('This code expires in :minutes minutes. Never share it with anyone.', ['minutes' => $minutes]) }}</p>
        <p style="font-size:14px;color:#635f79">{{ __('If you didn’t request this code, you can ignore this email.') }}</p>
    </div>
</body>
</html>

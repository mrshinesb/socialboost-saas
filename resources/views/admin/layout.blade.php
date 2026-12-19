<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · SocialBoost</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,sans-serif;color:#172033;background:#f4f6fb}
        *{box-sizing:border-box}body{margin:0}.shell{display:flex;min-height:100vh}
        aside{width:245px;background:#111827;color:#fff;padding:26px 18px}
        .brand{font-size:21px;font-weight:800;margin:0 10px 32px}.nav-label{font-size:11px;color:#94a3b8;margin:22px 10px 8px;letter-spacing:.1em}
        aside a{display:block;color:#cbd5e1;text-decoration:none;padding:10px;border-radius:8px;margin:3px 0}
        aside a:hover,aside a.active{background:#263449;color:#fff}
        main{flex:1;min-width:0}.top{height:70px;background:#fff;border-bottom:1px solid #e7eaf0;display:flex;align-items:center;justify-content:space-between;padding:0 30px}
        .content{padding:30px;max-width:1400px;margin:auto}.muted{color:#64748b}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
        .card{background:#fff;border:1px solid #e7eaf0;border-radius:14px;padding:20px;box-shadow:0 2px 8px #0f172a08}
        .metric{font-size:28px;font-weight:750;margin-top:8px}.table{width:100%;border-collapse:collapse}.table th,.table td{text-align:left;padding:13px;border-bottom:1px solid #edf0f4;font-size:14px}
        .btn{border:0;border-radius:8px;padding:9px 14px;background:#2563eb;color:#fff;font-weight:600;cursor:pointer}
        @media(max-width:850px){aside{width:190px}.grid{grid-template-columns:repeat(2,1fr)}.content{padding:18px}}
        @media(max-width:580px){.shell{display:block}aside{width:100%}.grid{grid-template-columns:1fr 1fr}.top{padding:0 16px}}
    </style>
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand">✦ SocialBoost</div>
        <div class="nav-label">OVERVIEW</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <div class="nav-label">MANAGEMENT</div>
        <a href="#">Users</a>
        <a href="#">Workspaces</a>
        <a href="#">Social accounts</a>
        <div class="nav-label">BILLING</div>
        <a href="#">Subscription plans</a>
        <a href="#">Subscriptions</a>
        <a href="#">Promo codes</a>
        <a href="#">Transactions</a>
        <div class="nav-label">SYSTEM</div>
        <a href="#">Audit logs</a>
        <a href="#">Settings</a>
    </aside>
    <main>
        <header class="top">
            <strong>@yield('heading', 'Dashboard')</strong>
            <div style="display:flex;align-items:center;gap:14px">
                <span class="muted">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn">Log out</button></form>
            </div>
        </header>
        <section class="content">@yield('content')</section>
    </main>
</div>
</body>
</html>

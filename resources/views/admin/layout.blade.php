<!doctype html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · CloudFolio</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,sans-serif;color:#172033;background:#f4f6fb}
        *{box-sizing:border-box}body{margin:0}.shell{display:flex;min-height:100vh}
        aside{width:245px;background:#111827;color:#fff;padding:26px 18px}
        .brand{display:flex;align-items:center;gap:8px;font-size:21px;font-weight:800;margin:0 10px 32px}.brand img{display:block;background:white;border-radius:8px}.nav-label{font-size:11px;color:#94a3b8;margin:22px 10px 8px;letter-spacing:.1em}
        aside a{display:block;color:#cbd5e1;text-decoration:none;padding:10px;border-radius:8px;margin:3px 0}
        aside a:hover,aside a.active{background:#263449;color:#fff}
        main{flex:1;min-width:0}.top{height:70px;background:#fff;border-bottom:1px solid #e7eaf0;display:flex;align-items:center;justify-content:space-between;padding:0 30px}
        .content{padding:30px;max-width:1400px;margin:auto}.muted{color:#64748b}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
        .card{background:#fff;border:1px solid #e7eaf0;border-radius:14px;padding:20px;box-shadow:0 2px 8px #0f172a08}
        .metric{font-size:28px;font-weight:750;margin-top:8px}.table{width:100%;border-collapse:collapse}.table th,.table td{text-align:left;padding:13px;border-bottom:1px solid #edf0f4;font-size:14px}
        .btn{border:0;border-radius:8px;padding:9px 14px;background:#2563eb;color:#fff;font-weight:600;cursor:pointer}
        @media(max-width:850px){aside{width:190px}.grid{grid-template-columns:repeat(2,1fr)}.content{padding:18px}}
        @media(max-width:580px){.shell{display:block}aside{width:100%}.grid{grid-template-columns:1fr 1fr}.top{padding:0 16px}}
        h1{font-size:28px;letter-spacing:-.8px;margin:0 0 18px}h2{font-size:19px;margin:0}
        a{color:#5039ba;text-decoration:none;font-weight:600}a:hover{text-decoration:underline}
        .btn{background:#5843db;font-size:14px;display:inline-block}.btn:hover{background:#422cae;text-decoration:none}
        .row,.controls{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.row{justify-content:space-between}
        .block{margin-top:20px}.card{min-width:0;overflow:auto}.grid{grid-template-columns:repeat(auto-fit,minmax(150px,1fr))}
        input,select{font:inherit;font-size:14px;border:1px solid #d5daeb;border-radius:8px;padding:10px;background:white;max-width:100%}
        .controls input{flex:1;min-width:min(150px,100%)}.controls select{min-width:0}.table{margin-top:12px;text-align:left}.table th{font-size:12px;color:#64748b}
        .table td{line-height:1.55}.badge{display:inline-block;padding:4px 10px;background:#eeebff;color:#5039ba;border-radius:20px;font-size:13px;font-weight:600}
        .good{background:#dcf6e8;color:#175d44}.warn{background:#ffede7;color:#9e3f24}
        .details{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:18px;align-items:start;overflow-wrap:anywhere}
        .details p{line-height:1.55}.qr{text-align:center}.qr img{display:block;width:min(240px,100%);margin:8px auto}
        .danger{background:#a23536}.danger:hover{background:#852626}.content{overflow-wrap:anywhere}
        @media(max-width:850px){.details{grid-template-columns:minmax(0,1fr)}.top .muted{display:none}}
        @media(max-width:580px){aside{padding:14px}.brand{margin:0 0 8px}.nav-label{display:none}aside a{display:inline-block;font-size:13px;padding:7px}.grid{grid-template-columns:1fr 1fr}.card{padding:14px}}
        .editor{max-width:640px}.editor label{display:block;font-weight:600;margin:12px 0}.editor input,.editor select,.editor textarea{display:block;margin-top:6px;width:100%;border:1px solid #d5daeb;border-radius:8px;padding:10px;font:inherit;font-weight:400}
    </style>
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand"><img src="{{ asset('cloudfolio-icon.png') }}" width="33" height="33" alt="">CloudFolio</div>
        <div class="nav-label">OVERVIEW</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        @can('users.view')
            <div class="nav-label">CUSTOMERS</div>
            @foreach(['' => 'All customers', 'personal' => 'Personal portfolios', 'cafe' => 'Café shops', 'live' => 'Live pages & QR'] as $filter => $label)
                @php($params = $filter === 'live' ? ['status' => 'live'] : ($filter ? ['category' => $filter] : []))
                <a href="{{ route('admin.customers.index', $params) }}" @class(['active' => request()->routeIs('admin.customers.*') && (request('status') === 'live' ? 'live' : (request('category') ?: '')) === $filter])>{{ $label }}</a>
            @endforeach
        @endcan
        @can('settings.manage')
            <div class="nav-label">DESIGN</div>
            <a href="{{ route('admin.templates.index') }}" @class(['active' => request()->routeIs('admin.templates.*')])>Templates</a>
            <a href="{{ route('admin.settings.edit') }}" @class(['active' => request()->routeIs('admin.settings.*')])>Settings</a>
        @endcan
        @can('subscriptions.view')
            <div class="nav-label">BILLING</div>
            <a href="{{ route('admin.plans.index') }}" @class(['active' => request()->routeIs('admin.plans.*')])>Subscription plans</a>
            @can('subscriptions.manage')
                <a href="{{ route('admin.promos.index') }}" @class(['active'=>request()->routeIs('admin.promos.*')])>Promo codes</a>
            @endcan
        @endcan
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

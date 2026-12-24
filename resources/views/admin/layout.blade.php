<!doctype html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="{{ app(\App\Services\Branding::class)->url() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · CloudFolio</title>
    <link rel="stylesheet" href="{{ asset('cloudfolio-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body class="cf-admin">
<div class="shell">
    <aside>
        <div class="brand"><img src="{{ asset('cloudfolio-mark.webp') }}" width="33" height="33" alt="">CloudFolio</div>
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
        <section class="content cf-enter">@yield('content')</section>
    </main>
</div>
</body>
</html>

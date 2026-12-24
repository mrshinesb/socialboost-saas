@extends('customer.layout')
@section('content')
<main class="wrap dashboard cf-enter {{ $page->cafe() ? 'cafe' : 'personal' }}">
    @php
        $tabs = ['dashboard' => $page->cafe() ? 'My Shop' : 'Portfolio'];
        if ($page->category === 'personal') {
            $tabs += ['visiting-card.manage' => 'Visiting Card', 'wiki.manage' => $page->wikiTitle()];
        }
        $tabs += [
            'profile' => $page->cafe() ? 'Profile' : 'Profile Settings',
            'qr' => 'My QR',
            'profile.views' => 'Profile views',
            'templates.index' => 'Templates',
        ];
    @endphp
    <nav class="dashboard-tabs" aria-label="Dashboard">
        @foreach($tabs as $route => $label)
            <a href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'wiki.manage' && request()->routeIs('wiki.*', 'page.wiki'))) aria-current="page" @endif>{{ __($label) }}</a>
        @endforeach
    </nav>
    @if(session('saved'))<p role="status">{{ __(session('saved')) }}</p>@endif
    @if($errors->any())
        <div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    @yield('panel')
</main>
@endsection

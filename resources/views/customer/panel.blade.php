@extends('customer.layout')
@section('content')
<main class="wrap dashboard {{ $page->cafe() ? 'cafe' : 'personal' }}">
    <nav aria-label="Dashboard">
        @foreach(['dashboard' => $page->cafe() ? 'My Shop' : 'Portfolio', 'profile' => $page->cafe() ? 'Profile' : 'Profile Settings', 'qr' => 'My QR', 'profile.views' => 'Profile views', 'templates.index' => 'Templates'] as $route => $label)
            <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ __($label) }}</a>
        @endforeach
    </nav>
    @if(session('saved'))<p role="status">{{ __(session('saved')) }}</p>@endif
    @if($errors->any())
        <div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    @yield('panel')
</main>
@endsection

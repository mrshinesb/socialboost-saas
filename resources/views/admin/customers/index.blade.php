@extends('admin.layout')
@section('title', 'Customers')
@section('heading', 'Customers')
@section('content')
    <h1>{{ request('status') === 'live' ? 'Live pages & QR' : (['personal' => 'Personal portfolios', 'cafe' => 'Café shops'][request('category')] ?? 'All customers') }}</h1>
    <section class="card">
        <form class="controls" action="{{ route('admin.customers.index') }}" method="get">
            <input name="q" aria-label="Search customers" value="{{ request('q') }}" placeholder="Name, email or published page" maxlength="120">
            <select name="category" aria-label="Category">
                <option value="">All categories</option>
                <option value="personal" @selected(request('category') === 'personal')>Personal</option>
                <option value="cafe" @selected(request('category') === 'cafe')>Café</option>
            </select>
            <select name="status" aria-label="Status">
                <option value="">All statuses</option>
                @foreach(['active' => 'Active', 'suspended' => 'Suspended', 'live' => 'Live pages', 'pending' => 'Awaiting email verification'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn">Search</button>
            <a href="{{ route('admin.customers.index') }}">Reset</a>
        </form>
        @include('admin.customers.table')
        <div class="row block">
            <span class="muted">{{ $customers->total() }} {{ Str::plural('customer', $customers->total()) }}</span>
            @if($customers->previousPageUrl())<a href="{{ $customers->previousPageUrl() }}">← Previous</a>@endif
            @if($customers->nextPageUrl())<a href="{{ $customers->nextPageUrl() }}">Next →</a>@endif
        </div>
    </section>
@endsection

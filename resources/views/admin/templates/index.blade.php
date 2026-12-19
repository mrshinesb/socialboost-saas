@extends('admin.layout')
@section('title','Templates')
@section('heading','Design')
@section('content')
    <link rel="stylesheet" href="{{ asset('templates.css') }}">
    <div class="row"><h1>Templates</h1><a href="{{ route('admin.templates.import') }}">Import template ZIP</a><a class="btn" href="{{ route('admin.templates.create') }}">+ New template</a></div>
    @if(session('saved'))<p role="status" class="badge good">{{ session('saved') }}</p>@endif
    <section class="card block">
        <h2>Unlock requests ({{ $orders->total() }})</h2>
        @forelse($orders as $order)
            <div class="row block">
                <div>
                    <strong>{{ $order->template->name }} · €{{ number_format($order->price_minor/100,2) }}</strong>
                    <p>{{ $order->user->email }} · {{ $order->created_at->format('M j, Y') }}</p>
                </div>
                <form method="post" class="controls" action="{{ route('admin.templates.review',$order) }}">
                    @csrf @method('PATCH')
                    <button class="btn" name="decision" value="approved">Approve unlock</button>
                    <button class="btn danger" name="decision" value="declined">Decline</button>
                </form>
            </div>
        @empty
            <p class="muted">No pending requests.</p>
        @endforelse
        <p class="muted">Confirm payment separately before approval. Approval unlocks the design without changing the customer's page.</p>
        @if($orders->previousPageUrl())<a href="{{ $orders->previousPageUrl() }}">← Previous</a>@endif
        @if($orders->nextPageUrl())<a href="{{ $orders->nextPageUrl() }}">Next →</a>@endif
    </section>
    @foreach(['personal'=>'Personal portfolios','cafe'=>'Café shops'] as $category=>$label)
        <h2 class="block">{{ $label }}</h2>
        <div class="catalog">
            @foreach($templates->where('category',$category) as $template)
                <section class="card design-card">
                    @include('template-swatch',['previewUrl'=>route('admin.templates.preview',$template)])
                    <div class="row"><strong>{{ $template->name }}</strong><span class="badge">{{ $template->price() }}</span></div>
                    <p class="muted">{{ $template->layoutLabel() }} · {{ $template->is_default ? 'Default' : ($template->available ? 'Available' : 'Hidden') }}</p>
                    <div class="row">
                        <a href="{{ route('admin.templates.preview',$template) }}">Preview</a>
                        <a href="{{ route('admin.templates.edit',$template) }}">Edit template →</a>
                    </div>
                </section>
            @endforeach
        </div>
    @endforeach
@endsection

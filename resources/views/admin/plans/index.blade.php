@extends('admin.layout')
@section('heading', 'Billing')
@section('title', 'Subscription plans')
@section('content')
    <div class="row">
        <h1>Subscription plans</h1>
        @can('subscriptions.manage')<a href="{{ route('admin.promos.index') }}">Promo codes</a><a class="btn" href="{{ route('admin.plans.create') }}">+ New plan</a>@endcan
    </div>
    @if(session('saved'))<p role="status" class="badge good">{{ session('saved') }}</p>@endif
    @if($errors->any())<p role="alert" class="badge warn">{{ $errors->first() }}</p>@endif
    <div class="card block">
        <table class="table">
            <thead><tr><th>Plan</th><th>Rate</th><th>Items per page</th><th>Subscribers</th><th>Availability</th><th></th></tr></thead>
            <tbody>
            @foreach($plans as $plan)
                <tr>
                    <td><strong>{{ $plan->name }}</strong></td>
                    <td>{{ $plan->rate() }}</td>
                    <td>{{ $plan->itemLimit() ?? 'Unlimited' }}</td>
                    <td>{{ $plan->subscriptions_count }}</td>
                    <td><span class="badge {{ $plan->is_active ? 'good' : 'warn' }}">{{ $plan->is_active ? 'Available' : 'Hidden' }}</span></td>
                    <td>@can('subscriptions.manage')<a href="{{ route('admin.plans.edit', $plan) }}">Edit</a>@endcan</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <section class="card block">
        <h2>Plan requests ({{ $pending->total() }})</h2>
        <p class="muted">Approval changes access immediately. Collect payment separately if required.</p>
        @forelse($pending as $change)
            <div class="row block">
                <div>
                    @can('users.view')
                        <a href="{{ route('admin.customers.show', $change->workspace->owner_id) }}">{{ $change->workspace->owner->email }}</a>
                    @else
                        Workspace #{{ $change->workspace_id }}
                    @endcan
                    <p>{{ $change->workspace->currentSubscription?->plan->name ?? 'None' }} → <strong>{{ $change->plan->name }}</strong> · {{ $change->plan->rate() }}</p>
                    @include('promo-quote',['subscription'=>$change])
                </div>
                @can('subscriptions.manage')
                    <form class="controls" method="post" action="{{ route('admin.plans.review', $change) }}">
                        @csrf @method('PATCH')
                        <button class="btn" name="decision" value="approve">Approve</button>
                        <button class="btn danger" name="decision" value="decline">Decline</button>
                    </form>
                @endcan
            </div>
        @empty
            <p>No pending requests.</p>
        @endforelse
        <div class="row">
            @if($pending->previousPageUrl())<a href="{{ $pending->previousPageUrl() }}">← Previous</a>@endif
            @if($pending->nextPageUrl())<a href="{{ $pending->nextPageUrl() }}">Next →</a>@endif
        </div>
    </section>
@endsection

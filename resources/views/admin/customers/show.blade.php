@extends('admin.layout')
@section('title', $customer->name)
@section('heading', 'Customer details')
@section('content')
    <a href="{{ route('admin.customers.index') }}">← All customers</a>
    <h1 class="block">{{ $customer->name }}</h1>
    @if(session('saved'))<p role="status" class="badge good">{{ session('saved') }}</p>@endif
    @if($errors->any())<p role="alert" class="badge warn">{{ $errors->first() }}</p>@endif
    @php($cafe = $customer->category === 'cafe')
    <div class="details">
        <div>
            <section class="card">
                <div class="row">
                    <h2>{{ $cafe ? 'Café' : 'Personal' }} account</h2>
                    <span class="badge {{ $customer->isActive() ? 'good' : 'warn' }}">{{ ucfirst($customer->status) }}</span>
                </div>
                <p>{{ $customer->email }} @include('admin.customers.verification')</p>
                @can('users.manage')
                    @if($customer->needsVerification() && $customer->isActive())
                        <form method="post" action="{{ route('admin.customers.verify-email', $customer) }}"
                              onsubmit="return confirm('Mark ' + this.elements.email.value + ' as verified without an OTP?')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="email" value="{{ $customer->email }}">
                            <p class="muted">Confirm the customer owns this email address before granting dashboard access without an OTP.</p>
                            <button class="btn">Verify email manually</button>
                        </form>
                    @endif
                @endcan
                <div class="muted">Joined {{ $customer->created_at?->format('M j, Y') }}</div>
            </section>
            @if($workspace)
                <section class="card block">
                    <div class="row"><h2>Subscription</h2><a href="{{ route('admin.plans.index') }}">Plans →</a></div>
                    <p>{{ $workspace->currentSubscription?->plan->name ?? 'No active plan' }}</p>
                    @include('promo-quote',['subscription'=>$workspace->currentSubscription])
                    @if($workspace->pendingSubscription)
                        <a href="{{ route('admin.plans.index') }}">Review request for {{ $workspace->pendingSubscription->plan->name }} →</a>
                    @else
                        @can('subscriptions.manage')
                            <form method="post" class="controls" action="{{ route('admin.plans.assign', $customer) }}">
                                @csrf @method('PUT')
                                <select name="plan_id" aria-label="Assign plan" required>
                                    <option value="">Select a new plan</option>
                                    @foreach($plans as $plan)
                                        @if($plan->id !== $workspace->currentSubscription?->subscription_plan_id)
                                            <option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->rate() }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <input name="promo_code" placeholder="Promo code (optional)" aria-label="Promo code" maxlength="40">
                                <button class="btn">Assign plan</button>
                            </form>
                            <p class="muted">Takes effect immediately. No payment is collected.</p>
                        @endcan
                    @endif
                </section>
            @endif
            @can('users.manage')
                <section class="card block">
                    <h2>Change category</h2>
                    <p class="muted">Switching hides the current page and saves its content. The customer can publish the new page from their profile.</p>
                    <form action="{{ route('admin.customers.update', $customer) }}" method="post" onsubmit="return confirm('Switch category and hide the current page?')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="action" value="category">
                        <button class="btn" name="category" value="{{ $cafe ? 'personal' : 'cafe' }}">Switch to {{ $cafe ? 'Personal' : 'Café' }}</button>
                    </form>
                </section>
                <section class="card block">
                    <h2>Account access</h2>
                    <p class="muted">{{ $customer->isActive() ? 'Suspending blocks access and hides published content.' : 'Reactivating restores access and makes any published page visible again.' }}</p>
                    <form action="{{ route('admin.customers.update', $customer) }}" method="post" onsubmit="return confirm('Change account access?')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="action" value="status">
                        <button class="btn {{ $customer->isActive() ? 'danger' : '' }}" name="status" value="{{ $customer->isActive() ? 'suspended' : 'active' }}">{{ $customer->isActive() ? 'Suspend account' : 'Reactivate account' }}</button>
                    </form>
                </section>
            @endcan
        </div>
        <section class="card qr">
            <h2>{{ $cafe ? 'My Shop' : 'Portfolio' }}</h2>
            @if($page?->published && $customer->isActive())
                <p><a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener">{{ $page->display_name }} ↗</a></p>
                <span class="badge good">{{ $page->items_count }} {{ $cafe ? 'menu items' : 'projects' }}</span>
                <img src="{{ route('admin.customers.qr', $customer) }}" alt="Public page QR code">
                <a class="btn" href="{{ route('admin.customers.qr', $customer) }}" download="page-{{ $customer->id }}.png">Download QR</a>
                @if(in_array(request()->getHost(), ['127.0.0.1','localhost','[::1]']))<p class="muted">This QR only works on this computer.</p>@endif
            @else
                <p class="muted">{{ !$customer->isActive() ? 'Offline while suspended' : ($page ? 'Private page' : 'Page not set up') }}</p>
            @endif
            @if($page?->published)
                @can('users.manage')
                    <form class="block" method="post" action="{{ route('admin.customers.update', $customer) }}" onsubmit="return confirm('Take this page offline?')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="page_id" value="{{ $page->id }}">
                        <button class="btn danger" name="action" value="unpublish">Unpublish page</button>
                        <p class="muted">The owner can publish it again.</p>
                    </form>
                @endcan
            @endif
        </section>
    </div>
    @if($history !== null)
        <section class="card block">
            <h2>Recent admin changes</h2>
            @forelse($history as $event)
                <p>{{ $event->user?->name ?? 'Former admin' }} ·
                    {{ match($event->action) {
                        'customer.verify_email' => 'Manually verified '.$event->metadata['email'],
                        'customer.category' => 'Changed category to '.($event->metadata['after']['category'] === 'cafe' ? 'Café' : 'Personal'),
                        'customer.status' => $event->metadata['after']['status'] === 'active' ? 'Reactivated account' : 'Suspended account',
                        default => 'Unpublished page'
                    } }}
                    <span class="muted"> · {{ $event->created_at->format('M j, Y H:i') }}</span>
                </p>
            @empty
                <p class="muted">No admin changes yet.</p>
            @endforelse
        </section>
    @endif
@endsection

@extends('admin.layout')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
    <h1 style="margin:0 0 6px">Platform overview</h1>
    <p class="muted" style="margin:0 0 24px">Monitor SocialBoost customers, subscriptions and payments.</p>
    <div class="grid">
        <div class="card"><div class="muted">Total users</div><div class="metric">{{ number_format($stats['users']) }}</div></div>
        <div class="card"><div class="muted">Active users</div><div class="metric">{{ number_format($stats['active_users']) }}</div></div>
        <div class="card"><div class="muted">Active subscriptions</div><div class="metric">{{ number_format($stats['subscriptions']) }}</div></div>
        <div class="card"><div class="muted">Connected social accounts</div><div class="metric">{{ number_format($stats['social_accounts']) }}</div></div>
    </div>
    <div class="card" style="margin-top:18px">
        <div class="muted">Successful payments</div>
        <div class="metric">{{ number_format($stats['successful_payments']) }}</div>
        <p class="muted">Recorded gross payment volume: minor units across currencies. Add currency-specific aggregation before displaying this as revenue.</p>
    </div>
    <div class="card" style="margin-top:18px">
        <h3 style="margin-top:0">Recent transactions</h3>
        <table class="table">
            <thead><tr><th>Workspace</th><th>Provider</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($recentPayments as $payment)
                <tr>
                    <td>{{ $payment->workspace?->name ?? '—' }}</td>
                    <td>{{ ucfirst($payment->provider) }}</td>
                    <td>{{ number_format($payment->amount_minor / 100, 2) }} {{ $payment->currency }}</td>
                    <td>{{ ucfirst($payment->status) }}</td>
                    <td>{{ $payment->created_at?->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No transactions recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

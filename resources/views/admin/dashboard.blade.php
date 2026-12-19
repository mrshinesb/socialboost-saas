@extends('admin.layout')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
    <h1>Platform overview</h1>
    <div class="grid">
        @foreach($stats as $label => $count)
            <div class="card"><div class="muted">{{ $label }}</div><div class="metric">{{ number_format($count) }}</div></div>
        @endforeach
    </div>
    @if($customers !== null)
        <section class="card block">
            <div class="row"><h2>Latest customers</h2><a href="{{ route('admin.customers.index') }}">All customers →</a></div>
            @include('admin.customers.table')
        </section>
    @endif
    @if($recentPayments !== null)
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
    @endif
@endsection

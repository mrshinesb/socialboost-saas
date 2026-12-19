@extends('admin.layout')
@section('title','Promo codes')
@section('heading','Billing')
@section('content')
    <div class="row">
        <h1>Promo codes</h1>
        <div class="controls">
            <a href="{{ route('admin.promos.create') }}">+ New promo code</a>
            <a class="btn" href="{{ route('admin.promos.bulk') }}">Generate in bulk</a>
        </div>
    </div>
    @if($batch)
        <div class="row block">
            <a href="{{ route('admin.promos.index') }}">← All codes</a>
            <strong>Batch {{ substr($batch,0,8) }} · {{ $promos->total() }} codes</strong>
            @if($promos->total())<a class="btn" href="{{ route('admin.promos.download',$batch) }}">Download batch CSV</a>@endif
        </div>
    @endif
    @if(session('saved'))<p role="status" class="badge good">{{ session('saved') }}</p>@endif
    <p class="muted">Discounts apply to the first billing period. A pending request reserves a bulk-generated code until approval, withdrawal or decline.</p>
    <div class="card">
        <table class="table">
            <thead><tr><th>Code</th><th>Discount</th><th>Plans</th><th>Uses</th><th>Status</th>@if($showUsers)<th>Used by</th>@endif<th>Expiry ({{ config('app.timezone') }})</th><th></th></tr></thead>
            <tbody>
            @forelse($promos as $promo)
                <tr>
                    <td><strong>{{ $promo->code }}</strong>
                        @if($promo->batch_id && !$batch)
                            <br><a href="{{ route('admin.promos.index',['batch'=>$promo->batch_id]) }}">Batch {{ substr($promo->batch_id,0,8) }}</a>
                        @endif
                    </td>
                    <td>{{ $promo->discountLabel() }}</td>
                    <td>{{ $promo->plan_slugs ? $names->only($promo->plan_slugs)->implode(', ') : 'All paid plans' }}</td>
                    <td>{{ $promo->redeemed_count }} / {{ $promo->max_redemptions ?? '∞' }}</td>
                    <td><span class="badge">{{ $promo->statusLabel() }}</span></td>
                    @if($showUsers)
                        <td>
                            @forelse($promo->redemptions as $redemption)
                                <div style="white-space:nowrap">
                                    <a href="{{ route('admin.customers.show', $redemption->user_id) }}">User #{{ $redemption->user_id }}</a>
                                    <br><small class="muted">{{ $redemption->redeemed_at->format('M j, Y H:i T') }}</small>
                                </div>
                            @empty
                                <span class="muted">{{ $promo->redeemed_count ? 'Unavailable' : '—' }}</span>
                            @endforelse
                        </td>
                    @endif
                    <td>{{ $promo->expires_at?->format('M j, Y H:i') ?? 'None' }}</td>
                    <td><a href="{{ route('admin.promos.edit',$promo) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $showUsers ? 8 : 7 }}">No codes yet. Create a promo code to offer a plan discount.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="row block">
            @if($promos->previousPageUrl())<a href="{{ $promos->previousPageUrl() }}">← Previous</a>@endif
            @if($promos->nextPageUrl())<a href="{{ $promos->nextPageUrl() }}">Next →</a>@endif
        </div>
    </div>
@endsection

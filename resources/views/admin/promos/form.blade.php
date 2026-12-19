@extends('admin.layout')
@section('title','Promo code')
@section('heading','Billing')
@section('content')
    <a href="{{ route('admin.promos.index') }}">← Promo codes</a>
    <h1 class="block">{{ $bulk ? 'Generate single-use codes' : ($promo->exists ? 'Edit promo code' : 'New promo code') }}</h1>
    <form class="card editor" method="post" action="{{ $bulk ? route('admin.promos.generate') : ($promo->exists ? route('admin.promos.update',$promo) : route('admin.promos.store')) }}">
        @csrf
        @if($promo->exists) @method('PUT') @endif
        @foreach($errors->all() as $error)<p role="alert" class="badge warn">{{ $error }}</p>@endforeach
        @if($bulk)
            <label>Number of codes (1–1,000)<input type="number" name="quantity" min="1" max="1000" required value="{{ old('quantity',10) }}"></label>
            <label>Prefix (optional)<input name="prefix" placeholder="SB" maxlength="16" value="{{ old('prefix') }}"></label>
            <p class="muted">Start with a letter. Use letters, numbers or underscores. Each code gets a unique random suffix.</p>
        @else
        <label>Promo code<input name="code" value="{{ old('code',$promo->code) }}" required pattern="[A-Za-z0-9_\-]{3,40}" placeholder="WELCOME20" @readonly($promo->exists)></label>
        @endif
        <label>Discount type<select name="discount_type">
            <option value="percentage">Percentage (%)</option>
            <option value="fixed" @selected(old('discount_type',$promo->discount_type)==='fixed')>Fixed amount (€)</option>
        </select></label>
        <label>Discount value<input type="number" step=".01" min=".01" name="value" required value="{{ old('value',$promo->discount_type === 'fixed' ? $promo->discount_value/100 : $promo->discount_value) }}"></label>
        <p class="muted">Enter a whole percentage from 1 to 100 or a euro amount.</p>
        <fieldset>
            <legend>Eligible plans</legend>
            <p class="muted">Leave all unchecked to include every paid plan.</p>
            @foreach($plans as $plan)
                @if($plan->price_minor || in_array($plan->slug,$promo->plan_slugs ?? []))
                    <label><input style="display:inline;width:auto" type="checkbox" name="plan_slugs[]" value="{{ $plan->slug }}" @checked(in_array($plan->slug,(array)old('plan_slugs',$promo->plan_slugs ?? [])))> {{ $plan->name }} · {{ $plan->rate() }}</label>
                @endif
            @endforeach
        </fieldset>
        @if($bulk || $promo->batch_id)
            <p class="badge">One redemption per code across all customers</p>
            <p class="muted">A pending request reserves the code. Declining or withdrawing releases it. Approval uses it permanently.</p>
        @else
        <label>Total uses<input name="max_redemptions" type="number" min="1" placeholder="Unlimited" value="{{ old('max_redemptions',$promo->max_redemptions) }}"></label>
        <label>Uses per customer<input name="per_user_limit" type="number" required min="1" value="{{ old('per_user_limit',$promo->per_user_limit) }}"></label>
        @endif
        @foreach(['starts_at'=>'Starts','expires_at'=>'Expires'] as $field=>$label)
            <label>{{ $label }} ({{ config('app.timezone') }}, optional)<input type="datetime-local" name="{{ $field }}" value="{{ old($field,$promo->$field?->format('Y-m-d\TH:i')) }}"></label>
        @endforeach
        <label>Status<select name="is_active"><option value="1">Enabled</option><option value="0" @selected(!old('is_active',$promo->is_active))>Disabled</option></select></label>
        <p class="muted">Changes can invalidate pending quotes. Approved discounts stay unchanged.</p>
        <button class="btn">{{ $bulk ? 'Generate codes' : 'Save promo code' }}</button>
    </form>
@endsection

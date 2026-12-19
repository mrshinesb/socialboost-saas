@extends('admin.layout')
@section('heading','Subscription plans')
@section('title','Plan details')
@section('content')
    <a href="{{ route('admin.plans.index') }}">← Subscription plans</a>
    <h1 class="block">{{ $plan->exists ? 'Edit plan' : 'New plan' }}</h1>
    <form class="card editor" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" method="post">
        @csrf
        @if($plan->exists) @method('PUT') @endif
        @foreach($errors->all() as $error)<p role="alert" class="badge warn">{{ $error }}</p>@endforeach
        <label>Plan name<input name="name" maxlength="80" required value="{{ old('name',$plan->name) }}"></label>
        <label>Description<textarea name="description" rows="3" maxlength="400">{{ old('description',$plan->description) }}</textarea></label>
        <label>Price (€)<input name="price" type="number" min="0" max="999999.99" step=".01" required value="{{ old('price', $plan->price_minor / 100) }}" @readonly($plan->slug === 'free')></label>
        <label>Billing interval<select name="billing_interval">
            <option value="month" @selected(old('billing_interval',$plan->billing_interval)==='month')>Monthly</option>
            <option value="year" @selected(old('billing_interval',$plan->billing_interval)==='year')>Yearly</option>
        </select></label>
        <label>Projects or menu items per page<input name="items" type="number" min="1" max="100000" placeholder="Unlimited" value="{{ old('items',$plan->itemLimit()) }}"></label>
        <label>Availability<select name="is_active">
            <option value="1">Available</option>
            @if($plan->slug !== 'free')<option value="0" @selected(!old('is_active',$plan->is_active))>Hidden from new subscribers</option>@endif
        </select></label>
        <p class="muted">Changes apply to current subscribers. Lower limits keep existing items. Hiding a plan preserves current subscriptions.</p>
        <button class="btn">Save plan</button>
    </form>
@endsection

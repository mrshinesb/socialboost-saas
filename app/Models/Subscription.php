<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Subscription extends Model
{
    protected $fillable = ['workspace_id', 'subscription_plan_id', 'provider', 'provider_subscription_id', 'status', 'trial_ends_at', 'starts_at', 'ends_at', 'cancelled_at'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function scopeCurrent($query)
    {
        return $query->whereIn('status', ['active', 'trialing'])
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($q) => $q->where('status', 'active')->orWhereNull('trial_ends_at')->orWhere('trial_ends_at', '>', now()));
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function quotePromo(string $code, SubscriptionPlan $plan, int $userId): void
    {
        $promo = PromoCode::where('code', strtoupper(trim($code)))->lockForUpdate()->first();
        if (! $promo?->availableFor($userId) || ! ($discount = $promo->discount($plan))) {
            throw ValidationException::withMessages(['promo_code' => 'This code is unavailable for this account or plan.']);
        }
        $this->promoCode()->associate($promo);
        $this->original_price_minor = $plan->price_minor;
        $this->discount_minor = $discount;
    }

    public function redeemPromo(SubscriptionPlan $plan, Workspace $workspace): void
    {
        $promo = PromoCode::lockForUpdate()->findOrFail($this->promo_code_id);
        if (! $promo->availableFor($workspace->owner_id, $this->id) || $promo->discount($plan) !== $this->discount_minor
            || $plan->price_minor !== $this->original_price_minor) {
            throw ValidationException::withMessages(['promo_code' => 'Promo expired, changed or reached its limit. Decline this request and ask the customer to request a new quote.']);
        }
        $claimed = PromoCode::whereKey($promo->id)->where(fn ($q) => $q->whereNull('max_redemptions')
            ->orWhereColumn('redeemed_count', '<', 'max_redemptions'))->increment('redeemed_count');
        if (! $claimed) {
            throw ValidationException::withMessages(['promo_code' => 'This code has already reached its limit.']);
        }
        $promo->redemptions()->create([
            'user_id' => $workspace->owner_id, 'workspace_id' => $workspace->id, 'subscription_id' => $this->id,
            'discount_amount_minor' => $this->discount_minor, 'redeemed_at' => now(),
        ]);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}

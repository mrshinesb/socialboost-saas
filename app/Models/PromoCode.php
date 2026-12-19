<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = ['code', 'discount_type', 'discount_value', 'currency', 'max_redemptions', 'per_user_limit', 'redeemed_count', 'starts_at', 'expires_at', 'is_active', 'plan_slugs'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean', 'plan_slugs' => 'array'];
    }

    public function pendingRequests()
    {
        return $this->hasMany(Subscription::class)->where('status', 'pending');
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percentage' ? $this->discount_value.'%' : '€'.number_format($this->discount_value / 100, 2);
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->max_redemptions && $this->redeemed_count >= $this->max_redemptions => 'Used up',
            ! $this->is_active => 'Disabled',
            $this->expires_at?->isPast() => 'Expired',
            $this->starts_at?->isFuture() => 'Scheduled',
            $this->batch_id && $this->pending_requests_exists => 'Reserved',
            default => 'Active',
        };
    }

    public function availableFor(?int $userId, ?int $requestId = null): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->expires_at || $this->expires_at->isFuture())
            && ($this->max_redemptions === null || $this->redeemed_count < $this->max_redemptions)
            && (! $this->batch_id || ! $this->pendingRequests()->when($requestId, fn ($q) => $q->whereKeyNot($requestId))->when($this->getConnection()->transactionLevel(), fn ($q) => $q->lockForUpdate())->first(['id']))
            && ($userId === null || $this->redemptions()->where('user_id', $userId)->count() < $this->per_user_limit);
    }

    public function discount(SubscriptionPlan $plan): int
    {
        if (! $plan->is_active || $plan->currency !== $this->currency
            || ($this->plan_slugs && ! in_array($plan->slug, $this->plan_slugs, true))) {
            return 0;
        }

        $amount = $this->discount_type === 'percentage'
            ? intdiv($plan->price_minor * $this->discount_value + 50, 100)
            : $this->discount_value;

        return min($amount, $plan->price_minor);
    }

    public function redemptions()
    {
        return $this->hasMany(PromoRedemption::class);
    }
}

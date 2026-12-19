<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_minor', 'currency', 'billing_interval', 'trial_days', 'features', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_active' => 'boolean'];
    }

    public function itemLimit(): ?int
    {
        if (array_key_exists('items', $this->features ?? [])) {
            return $this->features['items'];
        }

        return match ($this->slug) {
            'free' => 5,
            'pro' => 50,
            default => null,
        };
    }

    public function rate(): string
    {
        return '€'.number_format($this->price_minor / 100, 2).' / '.$this->billing_interval;
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)->orderBy('price_minor')->orderBy('id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}

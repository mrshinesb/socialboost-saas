<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['name','slug','description','price_minor','currency','billing_interval','trial_days','features','is_active','sort_order'];
    protected function casts(): array { return ['features'=>'array','is_active'=>'boolean']; }
    public function subscriptions() { return $this->hasMany(Subscription::class); }
}

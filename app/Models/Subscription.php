<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = ['workspace_id','subscription_plan_id','provider','provider_subscription_id','status','trial_ends_at','starts_at','ends_at','cancelled_at'];
    protected function casts(): array { return ['trial_ends_at'=>'datetime','starts_at'=>'datetime','ends_at'=>'datetime','cancelled_at'=>'datetime']; }
    public function workspace() { return $this->belongsTo(Workspace::class); }
    public function plan() { return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id'); }
    public function payments() { return $this->hasMany(Payment::class); }
}

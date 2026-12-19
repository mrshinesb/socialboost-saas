<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workspace extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['owner_id', 'name', 'slug', 'status'];

    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
    public function members() { return $this->belongsToMany(User::class, 'workspace_members')->withPivot(['role','status'])->withTimestamps(); }
    public function socialAccounts() { return $this->hasMany(SocialAccount::class); }
    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function currentSubscription()
    {
        return $this->hasOne(Subscription::class)->current()->latest('id');
    }

    public function pendingSubscription()
    {
        return $this->hasOne(Subscription::class)->where('status','pending')->latest('id');
    }

    public function startFreePlan(): void
    {
        $free = SubscriptionPlan::firstOrCreate(['slug'=>'free'], ['name'=>'Free', 'price_minor'=>0]);
        $this->subscriptions()->create(['subscription_plan_id'=>$free->id, 'status'=>'active', 'starts_at'=>now()]);
    }

    public function posts() { return $this->hasMany(Post::class); }
    public function payments() { return $this->hasMany(Payment::class); }
}

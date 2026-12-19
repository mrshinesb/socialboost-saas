<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoRedemption extends Model
{
    protected $fillable = ['promo_code_id','workspace_id','user_id','subscription_id','discount_amount_minor','redeemed_at'];
    protected function casts(): array { return ['redeemed_at'=>'datetime']; }
    public function promoCode() { return $this->belongsTo(PromoCode::class); }
    public function workspace() { return $this->belongsTo(Workspace::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function subscription() { return $this->belongsTo(Subscription::class); }
}

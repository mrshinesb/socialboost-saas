<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = ['code','discount_type','discount_value','currency','max_redemptions','per_user_limit','redeemed_count','starts_at','expires_at','is_active','plan_slugs'];
    protected function casts(): array { return ['starts_at'=>'datetime','expires_at'=>'datetime','is_active'=>'boolean','plan_slugs'=>'array']; }
    public function redemptions() { return $this->hasMany(PromoRedemption::class); }
}

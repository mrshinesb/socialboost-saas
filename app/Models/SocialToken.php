<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialToken extends Model
{
    protected $fillable = ['social_account_id','access_token','refresh_token','expires_at','scopes'];
    protected $hidden = ['access_token','refresh_token'];
    protected function casts(): array { return ['access_token'=>'encrypted','refresh_token'=>'encrypted','expires_at'=>'datetime','scopes'=>'array']; }
    public function socialAccount() { return $this->belongsTo(SocialAccount::class); }
}
